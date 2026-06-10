<?php
/**
 * Helper functions for the admin panel
 */

/**
 * Check if user is logged in, redirect to login if not
 */
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Display a success alert message
 */
function showSuccess($message) {
    return '<div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>' . htmlspecialchars($message) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
}

/**
 * Display an error alert message
 */
function showError($message) {
    return '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>' . htmlspecialchars($message) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
}

/**
 * Sanitize input data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Format price with currency symbol
 */
function formatPrice($price) {
    return '$' . number_format((float)$price, 2);
}

/**
 * Truncate text to specified length
 */
function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

/**
 * Get the base URL of the admin panel
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $scriptDir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $protocol . '://' . $host . $scriptDir;
}

/**
 * Get pagination links
 */
function getPaginationLinks($currentPage, $totalPages, $baseUrl, $queryParams = []) {
    if ($totalPages <= 1) {
        return '';
    }

    $queryString = '';
    if (!empty($queryParams)) {
        $queryString = '&' . http_build_query(array_diff_key($queryParams, ['page' => '']));
    }

    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';

    // Previous button
    $prevDisabled = ($currentPage <= 1) ? 'disabled' : '';
    $prevUrl = ($currentPage > 1) ? $baseUrl . '?page=' . ($currentPage - 1) . $queryString : '#';
    $html .= '<li class="page-item ' . $prevDisabled . '">
                <a class="page-link" href="' . $prevUrl . '" aria-label="Previous">
                    <span aria-hidden="true">&laquo;</span>
                </a>
              </li>';

    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1' . $queryString . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = ($i == $currentPage) ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '">
                    <a class="page-link" href="' . $baseUrl . '?page=' . $i . $queryString . '">' . $i . '</a>
                  </li>';
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . $queryString . '">' . $totalPages . '</a></li>';
    }

    // Next button
    $nextDisabled = ($currentPage >= $totalPages) ? 'disabled' : '';
    $nextUrl = ($currentPage < $totalPages) ? $baseUrl . '?page=' . ($currentPage + 1) . $queryString : '#';
    $html .= '<li class="page-item ' . $nextDisabled . '">
                <a class="page-link" href="' . $nextUrl . '" aria-label="Next">
                    <span aria-hidden="true">&raquo;</span>
                </a>
              </li>';

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Handle file upload, return the filename or false on failure
 */
function uploadImage($file, $targetDir = null) {
    if ($targetDir === null) {
        $targetDir = __DIR__ . '/../uploads/products/';
    }

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error code: ' . $file['error']];
    }

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'Only JPG, PNG, GIF, and WebP images are allowed.'];
    }

    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File size must be less than 5MB.'];
    }

    // Generate unique filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('prod_') . '.' . strtolower($ext);
    $targetPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    // Create directory if it doesn't exist
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $filename];
    }

    return ['success' => false, 'error' => 'Failed to move uploaded file.'];
}

/**
 * Delete a product image file
 */
function deleteImage($filename, $targetDir = null) {
    if ($targetDir === null) {
        $targetDir = __DIR__ . '/../uploads/products/';
    }
    if (empty($filename)) {
        return true;
    }
    $filePath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (file_exists($filePath)) {
        return unlink($filePath);
    }
    return true;
}
