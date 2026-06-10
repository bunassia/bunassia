<?php
/**
 * Admin Dashboard
 * Shows overview with stats cards, charts, and recent products.
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [
    'total_products' => 0,
    'total_categories' => 0,
    'total_orders' => 0,
    'total_users' => 0,
    'low_stock' => 0,
    'total_stock' => 0,
];

$recent_products = [];
$category_counts = [];

if ($db) {
    // Total products
    $stmt = $db->query("SELECT COUNT(*) as count FROM products");
    $stats['total_products'] = (int)$stmt->fetch()['count'];

    // Total categories
    $stmt = $db->query("SELECT COUNT(*) as count FROM categories");
    $stats['total_categories'] = (int)$stmt->fetch()['count'];

    // Total orders
    $stmt = $db->query("SELECT COUNT(*) as count FROM orders");
    $stats['total_orders'] = (int)$stmt->fetch()['count'];

    // Total users
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = (int)$stmt->fetch()['count'];

    // Low stock products (stock <= 5)
    $stmt = $db->query("SELECT COUNT(*) as count FROM products WHERE stock <= 5 AND stock > 0");
    $stats['low_stock'] = (int)$stmt->fetch()['count'];

    // Total stock quantity
    $stmt = $db->query("SELECT COALESCE(SUM(stock), 0) as total FROM products");
    $stats['total_stock'] = (int)$stmt->fetch()['total'];

    // Recent products (last 5)
    $stmt = $db->query(
        "SELECT p.id, p.name, p.price, p.stock, p.image, p.created_at, c.name as category_name
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         ORDER BY p.created_at DESC
         LIMIT 5"
    );
    $recent_products = $stmt->fetchAll();

    // Products per category for chart
    $stmt = $db->query(
        "SELECT c.name, COUNT(p.id) as count
         FROM categories c
         LEFT JOIN products p ON c.id = p.category_id
         GROUP BY c.id, c.name
         ORDER BY count DESC"
    );
    $category_counts = $stmt->fetchAll();
}

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<!-- Stats Cards Row -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1">Total Products</p>
                        <h2 class="fw-bold mb-0"><?php echo $stats['total_products']; ?></h2>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-box-seam text-primary fs-3"></i>
                    </div>
                </div>
                <hr class="my-2">
                <small class="text-muted">
                    <i class="bi bi-boxes me-1"></i><?php echo $stats['total_categories']; ?> categories
                </small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1">Total Stock</p>
                        <h2 class="fw-bold mb-0"><?php echo $stats['total_stock']; ?></h2>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-boxes text-success fs-3"></i>
                    </div>
                </div>
                <hr class="my-2">
                <small class="text-danger">
                    <i class="bi bi-exclamation-triangle me-1"></i><?php echo $stats['low_stock']; ?> items low in stock
                </small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1">Total Orders</p>
                        <h2 class="fw-bold mb-0"><?php echo $stats['total_orders']; ?></h2>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-cart text-warning fs-3"></i>
                    </div>
                </div>
                <hr class="my-2">
                <small class="text-muted">
                    <i class="bi bi-clock-history me-1"></i> Lifetime orders
                </small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted mb-1">Total Users</p>
                        <h2 class="fw-bold mb-0"><?php echo $stats['total_users']; ?></h2>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-people text-info fs-3"></i>
                    </div>
                </div>
                <hr class="my-2">
                <small class="text-muted">
                    <i class="bi bi-person-add me-1"></i> Registered customers
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Charts & Recent Products Row -->
<div class="row g-4">
    <!-- Category Chart -->
    <div class="col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-0 fw-semibold"><i class="bi bi-pie-chart me-2"></i>Products by Category</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="250"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Products -->
    <div class="col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2"></i>Recent Products</h5>
                <a href="products.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Category</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_products)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                        No products yet. <a href="add-product.php">Add your first product</a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_products as $product): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($product['image']): ?>
                                                    <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                                                         alt="" class="rounded me-2" width="40" height="40" style="object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="rounded me-2 bg-light d-flex align-items-center justify-content-center"
                                                         style="width: 40px; height: 40px;">
                                                        <i class="bi bi-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <a href="edit-product.php?id=<?php echo $product['id']; ?>"
                                                       class="text-decoration-none fw-medium">
                                                        <?php echo htmlspecialchars(truncateText($product['name'], 30)); ?>
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="fw-medium"><?php echo formatPrice($product['price']); ?></td>
                                        <td>
                                            <?php if ($product['stock'] <= 5): ?>
                                                <span class="badge bg-danger"><?php echo $product['stock']; ?></span>
                                            <?php elseif ($product['stock'] <= 20): ?>
                                                <span class="badge bg-warning text-dark"><?php echo $product['stock']; ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><?php echo $product['stock']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                        <td><small class="text-muted"><?php echo date('M d, Y', strtotime($product['created_at'])); ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Category Chart
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('categoryChart').getContext('2d');
        const categories = <?php echo json_encode(array_column($category_counts, 'name')); ?>;
        const counts = <?php echo json_encode(array_column($category_counts, 'count')); ?>;
        const colors = ['#4e73df', '#1cc88a', '#f6c23e', '#e74a3b', '#36b9cc', '#858796', '#5a5c69'];

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: categories,
                datasets: [{
                    data: counts,
                    backgroundColor: colors.slice(0, categories.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20
                        }
                    }
                },
                cutout: '65%'
            }
        });
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
