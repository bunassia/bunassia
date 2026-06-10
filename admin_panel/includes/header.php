<?php
/**
 * Admin Panel Header
 * Includes HTML head, sidebar navigation, and top navbar.
 * All admin pages include this file.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo $pageTitle ?? 'Dashboard'; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <!-- Custom Admin CSS -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header d-flex align-items-center justify-content-between px-3 py-3">
                <a href="dashboard.php" class="text-white text-decoration-none d-flex align-items-center gap-2">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;background:linear-gradient(135deg,#2E7D32,#43a047);border-radius:10px;flex-shrink:0">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8h1a4 4 0 0 1 0 8h-1"/>
                            <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/>
                            <line x1="6" x2="6" y1="1" y2="4"/>
                            <line x1="10" x2="10" y1="1" y2="4"/>
                            <line x1="14" x2="14" y1="1" y2="4"/>
                        </svg>
                    </div>
                    <span class="fs-5 fw-bold" style="background:linear-gradient(135deg,#fff,#a5d6a7);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text">Bunassia</span>
                </a>
                <button class="btn btn-sm text-white d-md-none" id="sidebarToggle">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <hr class="text-secondary my-0">
            <div class="sidebar-menu">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage ?? '') === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage ?? '') === 'products' ? 'active' : ''; ?>" href="products.php">
                            <i class="bi bi-box-seam me-2"></i> Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage ?? '') === 'add-product' ? 'active' : ''; ?>" href="add-product.php">
                            <i class="bi bi-plus-circle me-2"></i> Add Product
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage ?? '') === 'orders' ? 'active' : ''; ?>" href="orders.php">
                            <i class="bi bi-cart me-2"></i> Orders
                            <span class="badge bg-warning text-dark rounded-pill float-end">3</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage ?? '') === 'users' ? 'active' : ''; ?>" href="users.php">
                            <i class="bi bi-people me-2"></i> Users
                            <span class="badge bg-info rounded-pill float-end">12</span>
                        </a>
                    </li>
                </ul>
                <hr class="text-secondary my-2">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="logout.php">
                            <i class="bi bi-box-arrow-left me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Page Content -->
        <div id="page-content-wrapper">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-3 py-2">
                <div class="container-fluid">
                    <button class="btn btn-outline-secondary btn-sm d-md-none me-2" id="menuToggle">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <span class="navbar-text ms-2 text-muted">
                        <i class="bi bi-house-door me-1"></i> / <?php echo $pageTitle ?? 'Dashboard'; ?>
                    </span>
                    <div class="ms-auto d-flex align-items-center">
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle fs-5 me-1"></i>
                                <span class="d-none d-sm-inline">
                                    <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Main Content Area -->
            <div class="container-fluid px-4 py-4">
