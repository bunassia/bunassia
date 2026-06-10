<?php
/**
 * Users Page (Placeholder)
 * Shows registered users listing.
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

$users = [];
if ($db) {
    $stmt = $db->query("SELECT * FROM users ORDER BY registered_at DESC");
    $users = $stmt->fetchAll();
}

$pageTitle = 'Users';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-people me-2"></i>Users</h4>
    <span class="badge bg-info fs-6"><?php echo count($users); ?> Total</span>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Registered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted d-block mb-3"></i>
                                <h5 class="text-muted">No registered users yet</h5>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="text-muted">#<?php echo $user['id']; ?></td>
                                <td class="fw-medium"><?php echo htmlspecialchars($user['name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><small class="text-muted"><?php echo date('M d, Y', strtotime($user['registered_at'])); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
