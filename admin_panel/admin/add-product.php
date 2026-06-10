<?php
/**
 * Add Product Page
 * Form to add a new product with image upload.
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get categories for dropdown
$categories = [];
if ($db) {
    $stmt = $db->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
}

$errors = [];
$success = '';
$formData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category_id' => '',
    'stock' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize input
    $formData['name'] = sanitize($_POST['name'] ?? '');
    $formData['description'] = sanitize($_POST['description'] ?? '');
    $formData['price'] = sanitize($_POST['price'] ?? '');
    $formData['category_id'] = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $formData['stock'] = sanitize($_POST['stock'] ?? '');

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
    $imageName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadImage($_FILES['image']);
        if ($uploadResult['success']) {
            $imageName = $uploadResult['filename'];
        } else {
            $errors[] = $uploadResult['error'];
        }
    }

    // Insert product if no errors
    if (empty($errors)) {
        try {
            $stmt = $db->prepare(
                "INSERT INTO products (name, description, price, category_id, stock, image)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $formData['name'],
                $formData['description'],
                (float)$formData['price'],
                $formData['category_id'],
                (int)$formData['stock'],
                $imageName
            ]);

            $success = 'Product "' . htmlspecialchars($formData['name']) . '" has been added successfully!';

            // Reset form
            $formData = [
                'name' => '',
                'description' => '',
                'price' => '',
                'category_id' => '',
                'stock' => '',
            ];
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add Product';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>Add New Product</h4>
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
        <form method="POST" action="add-product.php" enctype="multipart/form-data">
            <div class="row g-4">
                <!-- Left Column -->
                <div class="col-lg-8">
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?php echo in_array('Product name is required.', $errors) ? 'is-invalid' : ''; ?>"
                               id="name" name="name" value="<?php echo htmlspecialchars($formData['name']); ?>"
                               placeholder="Enter product name" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="5"
                                  placeholder="Enter product description"><?php echo htmlspecialchars($formData['description']); ?></textarea>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0"
                                       class="form-control <?php echo (!empty($errors) && empty($formData['price'])) ? 'is-invalid' : ''; ?>"
                                       id="price" name="price"
                                       value="<?php echo htmlspecialchars($formData['price']); ?>"
                                       placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="stock" class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                            <input type="number" min="0"
                                   class="form-control <?php echo (!empty($errors) && $formData['stock'] === '') ? 'is-invalid' : ''; ?>"
                                   id="stock" name="stock"
                                   value="<?php echo htmlspecialchars($formData['stock']); ?>"
                                   placeholder="0" required>
                        </div>

                        <div class="col-md-4">
                            <label for="category_id" class="form-label">Category</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"
                                        <?php echo ($formData['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Image Upload -->
                <div class="col-lg-4">
                    <div class="mb-3">
                        <label for="image" class="form-label">Product Image</label>
                        <div class="upload-area border rounded-3 p-4 text-center" id="uploadArea">
                            <i class="bi bi-cloud-arrow-up fs-1 text-muted d-block mb-2"></i>
                            <p class="text-muted mb-2">Click or drag to upload</p>
                            <p class="text-muted small mb-3">JPG, PNG, GIF, WebP (max 5MB)</p>
                            <input type="file" class="form-control d-none" id="image" name="image"
                                   accept="image/jpeg,image/png,image/gif,image/webp">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="uploadBtn">
                                <i class="bi bi-upload me-1"></i> Choose File
                            </button>
                        </div>
                        <!-- Image Preview -->
                        <div id="imagePreview" class="mt-3 d-none">
                            <div class="position-relative">
                                <img id="previewImg" src="" alt="Preview"
                                     class="img-fluid rounded border" style="max-height: 200px;">
                                <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1"
                                        id="removeImage">
                                    <i class="bi bi-x"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mt-2 small text-muted" id="fileInfo"></div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end gap-2">
                <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i> Save Product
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
    const removeBtn = document.getElementById('removeImage');
    const fileInfo = document.getElementById('fileInfo');

    // Trigger file input click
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
                uploadArea.classList.add('d-none');
                imagePreview.classList.remove('d-none');
                fileInfo.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
            };
            reader.readAsDataURL(file);
        }
    });

    // Remove selected image
    removeBtn.addEventListener('click', function() {
        fileInput.value = '';
        uploadArea.classList.remove('d-none');
        imagePreview.classList.add('d-none');
        fileInfo.textContent = '';
    });

    // Drag and drop support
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
