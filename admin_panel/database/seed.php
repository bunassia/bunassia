<?php
/**
 * Database Seeder
 * Run this once after importing schema.sql to populate initial data.
 * Usage: php seed.php
 */

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die("Database connection failed.\n");
}

echo "Seeding database...\n";

// Seed admin user if not exists
$checkAdmin = $db->prepare("SELECT id FROM admin_users WHERE username = ?");
$checkAdmin->execute(['admin']);
if (!$checkAdmin->fetch()) {
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO admin_users (username, email, password) VALUES (?, ?, ?)");
    $stmt->execute(['admin', 'admin@bunassia.com', $password]);
    echo "  - Admin user created (admin / admin123)\n";
} else {
    echo "  - Admin user already exists\n";
}

// Seed categories (coffee shop)
$categories = ['Single Origin', 'Blends', 'Organic', 'Roasted'];
$catStmt = $db->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
foreach ($categories as $cat) {
    $catStmt->execute([$cat]);
}
echo "  - Categories seeded (" . count($categories) . " added)\n";

// Seed coffee products
$products = [
    ['Yirgacheffe Natural', 'Floral notes with citrus and blueberry', 24.99, 1, 50],
    ['Sidamo Washed', 'Complex with wine and chocolate notes', 22.99, 1, 45],
    ['Harrar Longberry', 'Bold with mocha and spice undertones', 26.99, 1, 60],
    ['Limu Washed', 'Spicy with hints of cardamom', 21.99, 1, 55],
    ['Guji Highland Organic', 'Bright with bergamot and jasmine', 28.99, 3, 40],
    ['Djimmah Grade 1', 'Smooth with berry and cocoa notes', 19.99, 1, 70],
    ['Teppi Anaerobic', 'Complex fruity with wine notes', 34.99, 1, 25],
    ['Kaffa Forest Blend', 'Rich with earthy chocolate tones', 18.99, 2, 80],
    ['Ethiopian Breakfast Blend', 'Smooth medium roast, perfect for morning', 16.99, 2, 100],
    ['Dark Roast Espresso Blend', 'Bold and intense with crema', 20.99, 4, 65],
];

$prodStmt = $db->prepare(
    "INSERT IGNORE INTO products (name, description, price, category_id, stock) VALUES (?, ?, ?, ?, ?)"
);
foreach ($products as $p) {
    $prodStmt->execute($p);
}
echo "  - Sample products seeded (" . count($products) . " added)\n";

echo "\nDatabase seeding completed successfully!\n";
echo "Login with: admin / admin123\n";
