<?php
/**
 * Delete Product Handler
 * Deletes a product and its associated image from the database.
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    header("Location: products.php");
    exit;
}

if ($db) {
    // Fetch product to get image filename
    $stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if ($product) {
        // Delete product from database
        $deleteStmt = $db->prepare("DELETE FROM products WHERE id = ?");
        $deleteStmt->execute([$productId]);

        // Delete associated image file
        if (!empty($product['image'])) {
            deleteImage($product['image']);
        }
    }
}

// Redirect back to products page
header("Location: products.php");
exit;
