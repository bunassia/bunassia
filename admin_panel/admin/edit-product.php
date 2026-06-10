<?php
/**
 * Edit Product Page
 * Form to update an existing product with image upload.
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get product ID from URL
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    header("Location: products.php");
    exit;
}

// Fetch product data
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: products.php");
    exit;
}

// Get categories for dropdown
$catStmt = $db->query("SELECT * FROM categories ORDER BY name");
$categories = $catStmt->fetchAll();

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => sanitize($_POST['name'] ?? ''),
        'description' => sanitize($_POST['description'] ?? ''),
        'price' => sanitize($_POST['price'] ?? ''),
        'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        'stock' => sanitize($_POST['stock'] ?? ''),
    ];

    // Validation
    if (empty($formData['name'])) {
        $errors[] = 'Product name is required.';
    }

    if (empty($formData['price']) || !is_numeric($formData['price']) || (float)$formData['price'] < 0) {
        $errors[] = 'Please enter a valid price.';
    }

    if ($formData['stock'] === '' || !is_numeric($formData['stock']) || (int)$formData['stock'] < 0) {
        $errors[] = 'Please enter a valid stock quantity.';
    }

    // Handle image upload
    $imageName = $product['image']; // Keep existing image by default
    $removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

    if ($removeImage) {
        // Delete the existing image
        deleteImage($product['image']);
        $imageName = null;
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadImage($_FILES['image']);
        if ($uploadResult['success']) {
            // Delete old image if a new one is uploaded
            if ($product['image']) {
                deleteImage($product['image']);
            }
            $imageName = $uploadResult['filename'];
        } else {
            $errors[] = $uploadResult['error'];
        }
    }

    // Update product if no errors
    if (empty($errors)) {
        try {
            $stmt = $db->prepare(
                "UPDATE products
                 SET name = ?, description = ?, price = ?, category_id = ?, stock = ?, image = ?
                 WHERE id = ?"
            );
            $stmt->execute([
                $formData['name'],
                $formData['description'],
                (float)$formData['price'],
                $formData['category_id'],
                (int)$formData['stock'],
                $imageName,
                $productId
            ]);

            $success = 'Product "' . htmlspecialchars($formData['name']) . '" has been updated successfully!';

            // Refresh product data
            $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Edit Product';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Product</h4>
    <a href="products.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Products
    </a>
</div>

<?php if ($success): ?>
    <?php echo showSuccess($success); ?>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <strong>Please fix the following errors:</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="edit-product.php?id=<?php echo $productId; ?>" enctype="multipart/form-data">
            <div class="row g-4">
                <!-- Left Column -->
                <div class="col-lg-8">
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="<?php echo htmlspecialchars($product['name']); ?>"
                               placeholder="Enter product name" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="5"
                                  placeholder="Enter product description"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" class="form-control"
                                       id="price" name="price"
                                       value="<?php echo htmlspecialchars($product['price']); ?>"
                                       placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="stock" class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                            <input type="number" min="0" class="form-control"
                                   id="stock" name="stock"
                                   value="<?php echo htmlspecialchars($product['stock']); ?>"
                                   placeholder="0" required>
                        </div>

                        <div class="col-md-4">
                            <label for="category_id" class="form-label">Category</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"
                                        <?php echo ($product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Image -->
                <div class="col-lg-4">
                    <div class="mb-3">
                        <label class="form-label">Product Image</label>

                        <!-- Current Image -->
                        <?php if ($product['image']): ?>
                            <div id="currentImageContainer" class="mb-3">
                                <div class="position-relative">
                                    <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="img-fluid rounded border" style="max-height: 200px;">
                                    <button type="button" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-1"
                                            id="removeCurrentImage" title="Remove this image">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Current image</small>
                                <input type="hidden" name="remove_image" id="removeImageInput" value="0">
                            </div>
                        <?php endif; ?>

                        <!-- Upload New Image -->
                        <div class="upload-area border rounded-3 p-4 text-center <?php echo $product['image'] ? 'mt-2' : ''; ?>" id="uploadArea">
                            <i class="bi bi-cloud-arrow-up fs-1 text-muted d-block mb-2"></i>
                            <p class="text-muted mb-2">Click to upload new image</p>
                            <p class="text-muted small mb-3">JPG, PNG, GIF, WebP (max 5MB)</p>
                            <input type="file" class="form-control d-none" id="image" name="image"
                                   accept="image/jpeg,image/png,image/gif,image/webp">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="uploadBtn">
                                <i class="bi bi-upload me-1"></i> Choose File
                            </button>
                        </div>

                        <!-- New Image Preview -->
                        <div id="imagePreview" class="mt-3 d-none">
                            <div class="position-relative">
                                <img id="previewImg" src="" alt="New image preview"
                                     class="img-fluid rounded border" style="max-height: 200px;">
                                <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1"
                                        id="removeNewImage">
                                    <i class="bi bi-x"></i>
                                </button>
                            </div>
                            <small class="text-muted">New image</small>
                        </div>
                        <div class="mt-2 small text-muted" id="fileInfo"></div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end gap-2">
                <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i> Update Product
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('image');
    const uploadBtn = document.getElementById('uploadBtn');
    const uploadArea = document.getElementById('uploadArea');
    const imagePreview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    const removeNewBtn = document.getElementById('removeNewImage');
    const fileInfo = document.getElementById('fileInfo');

    // Current image removal
    const removeCurrentBtn = document.getElementById('removeCurrentImage');
    const currentImageContainer = document.getElementById('currentImageContainer');
    const removeImageInput = document.getElementById('removeImageInput');

    if (removeCurrentBtn) {
        removeCurrentBtn.addEventListener('click', function() {
            currentImageContainer.classList.add('d-none');
            removeImageInput.value = '1';
        });
    }

    // Trigger file input
    uploadBtn.addEventListener('click', function() {
        fileInput.click();
    });

    uploadArea.addEventListener('click', function() {
        fileInput.click();
    });

    // Handle file selection
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                previewImg.src = event.target.result;
                imagePreview.classList.remove('d-none');
                if (currentImageContainer) {
                    currentImageContainer.classList.add('d-none');
                }
                fileInfo.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
            };
            reader.readAsDataURL(file);
        }
    });

    // Remove new image selection
    if (removeNewBtn) {
        removeNewBtn.addEventListener('click', function() {
            fileInput.value = '';
            imagePreview.classList.add('d-none');
            fileInfo.textContent = '';
            if (currentImageContainer && !currentImageContainer.classList.contains('d-none')) {
                // Current image still exists, do nothing different
            } else if (!currentImageContainer) {
                // No current image, show upload area
            }
        });
    }

    // Drag and drop
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadArea.classList.add('border-primary');
        uploadArea.style.backgroundColor = '#f0f7ff';
    });

    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('border-primary');
        uploadArea.style.backgroundColor = '';
    });

    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('border-primary');
        uploadArea.style.backgroundColor = '';
        if (e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
