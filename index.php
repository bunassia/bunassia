<?php
/**
 * Bunassia - Ethiopian Coffee Marketplace (Frontend)
 * Now dynamically loads products from the database.
 * Admin panel updates reflect immediately on this page.
 */

// Database connection
$host     = "localhost";
$dbname   = "bunassia_admin";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Fetch all categories
$catStmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $catStmt->fetchAll();

// Fetch all products with their category names
$prodStmt = $pdo->query(
    "SELECT p.*, c.name as category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.created_at DESC"
);
$products = $prodStmt->fetchAll();

// Helper: slugify a category name for CSS/data attributes
function slugify($text) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bunassia - Ethiopian Coffee Marketplace</title>
    <meta property="og:title" content="Bunassia - Ethiopian Coffee Marketplace">
    <meta property="og:description" content="Connecting Ethiopian Exporters to the World">
    <meta property="og:type" content="website">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { DEFAULT: '#0d542b', light: '#1b7e44' },
                        accent: '#59168b',
                        warm: '#faf9f7',
                        coffee: { 50: '#faf5ff', 100: '#f0fdf4', 200: '#dcfce7' },
                        cream: '#f5f0e8'
                    },
                    fontFamily: {
                        serif: ['Playfair Display', 'Georgia', 'serif'],
                        sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }

        /* ===== Cart Drawer ===== */
        .cart-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,0.4);
            z-index: 200; opacity: 0; pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .cart-overlay.open { opacity: 1; pointer-events: auto; }

        .cart-drawer {
            position: fixed; top: 0; right: -420px; width: 100%; max-width: 420px;
            height: 100%; background: #fff; z-index: 201;
            transition: right 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex; flex-direction: column;
            box-shadow: -10px 0 40px rgba(0,0,0,0.1);
        }
        .cart-drawer.open { right: 0; }

        .cart-drawer-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1.5rem 1.5rem 1rem; border-bottom: 1px solid #f1f1f1;
            flex-shrink: 0;
        }
        .cart-drawer-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem; font-weight: 700; color: #1a1a1a;
        }
        .cart-close-btn {
            width: 36px; height: 36px; display: flex; align-items: center;
            justify-content: center; border-radius: 50%; border: none;
            background: #f5f5f5; cursor: pointer; transition: background 0.2s;
        }
        .cart-close-btn:hover { background: #e5e5e5; }

        .cart-drawer-items {
            flex: 1; overflow-y: auto; padding: 1rem 1.5rem;
        }
        .cart-drawer-items::-webkit-scrollbar { width: 4px; }
        .cart-drawer-items::-webkit-scrollbar-thumb { background: #ddd; border-radius: 4px; }

        .cart-empty {
            display: flex; flex-direction: column; align-items: center;
            justify-content: center; height: 100%; text-align: center;
        }

        .cart-item {
            display: flex; gap: 1rem; padding: 1rem 0;
            border-bottom: 1px solid #f5f5f5;
        }
        .cart-item-img {
            width: 80px; height: 80px; border-radius: 12px;
            object-fit: cover; background: #f9f9f9;
            flex-shrink: 0;
        }
        .cart-item-info { flex: 1; min-width: 0; }
        .cart-item-name {
            font-weight: 600; font-size: 0.95rem; color: #1a1a1a;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .cart-item-price { font-size: 0.9rem; color: #0d542b; font-weight: 600; margin-top: 2px; }
        .cart-item-actions {
            display: flex; align-items: center; gap: 0.75rem; margin-top: 0.5rem;
        }
        .qty-btn {
            width: 30px; height: 30px; border-radius: 50%; border: 1px solid #ddd;
            background: #fff; cursor: pointer; display: flex; align-items: center;
            justify-content: center; font-size: 1rem; transition: all 0.2s;
            color: #555;
        }
        .qty-btn:hover { border-color: #0d542b; color: #0d542b; }
        .qty-value { font-size: 0.9rem; font-weight: 500; min-width: 20px; text-align: center; }
        .cart-item-remove {
            font-size: 0.75rem; color: #999; cursor: pointer; margin-left: auto;
            transition: color 0.2s; border: none; background: none; padding: 4px;
        }
        .cart-item-remove:hover { color: #e74c3c; }
        .cart-item-total {
            font-size: 0.9rem; font-weight: 600; color: #1a1a1a;
            display: flex; align-items: center;
        }

        .cart-drawer-footer {
            padding: 1rem 1.5rem 1.5rem; border-top: 1px solid #f1f1f1;
            flex-shrink: 0; background: #fff;
        }
        .cart-subtotal {
            display: flex; justify-content: space-between;
            font-size: 1.05rem; font-weight: 600; margin-bottom: 0.25rem;
        }
        .checkout-btn {
            display: flex; align-items: center; justify-content: center; gap: 0.5rem;
            width: 100%; padding: 0.9rem; background: #0d542b; color: #fff;
            border: none; border-radius: 999px; font-size: 1rem; font-weight: 600;
            cursor: pointer; transition: background 0.2s; text-decoration: none;
        }
        .checkout-btn:hover { background: #1b7e44; }
        .continue-shopping-btn {
            display: block; width: 100%; text-align: center;
            padding: 0.75rem; margin-top: 0.5rem; color: #666;
            background: none; border: none; font-size: 0.9rem; cursor: pointer;
            transition: color 0.2s;
        }
        .continue-shopping-btn:hover { color: #0d542b; }

        /* ===== Checkout Page ===== */
        .checkout-container {
            max-width: 1100px; margin: 0 auto; padding: 2rem 1.5rem;
            display: grid; grid-template-columns: 1fr 380px; gap: 3rem;
        }
        @media (max-width: 768px) {
            .checkout-container { grid-template-columns: 1fr; }
            .cart-drawer { max-width: 100%; }
        }
    </style>
</head>
<body class="bg-warm text-gray-900 antialiased">
    <!-- Cart Drawer Overlay -->
    <div id="cartOverlay" class="cart-overlay" onclick="closeCartDrawer()"></div>

    <!-- Cart Drawer -->
    <div id="cartDrawer" class="cart-drawer">
        <div class="cart-drawer-header">
            <h2>Your Cart <span id="cartDrawerCount" class="text-gray-400 text-base font-normal"></span></h2>
            <button onclick="closeCartDrawer()" class="cart-close-btn">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="cart-drawer-items" id="cartDrawerItems">
            <!-- Empty state -->
            <div id="cartEmpty" class="cart-empty">
                <svg class="w-16 h-16 mx-auto text-gray-200 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
                <p class="text-gray-400 text-lg">Your cart is empty</p>
                <p class="text-gray-300 text-sm mt-1">Add some coffee to get started</p>
            </div>
        </div>

        <div class="cart-drawer-footer" id="cartFooter">
            <div class="cart-subtotal">
                <span>Subtotal</span>
                <span id="cartSubtotal">$0.00</span>
            </div>
            <p class="text-xs text-gray-400 mb-4">Shipping & taxes calculated at checkout</p>
            <a href="checkout.php" class="checkout-btn">
                Checkout
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                </svg>
            </a>
            <button onclick="closeCartDrawer()" class="continue-shopping-btn">
                Continue Shopping
            </button>
        </div>
    </div>

    <!-- Navbar -->
    <nav class="fixed w-full z-50 bg-white/95 backdrop-blur-sm border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 md:h-20">
                <a href="#" class="flex items-center gap-2">
                    <div class="w-10 h-10 bg-gradient-to-br from-primary to-primary-light rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M2 21V19H20V21H2ZM20 8V5H22V8C22 9.1 21.1 10 20 10V9C20.55 9 21 8.55 21 8H20ZM4 14C4 16.21 5.79 18 8 18H14C16.21 18 18 16.21 18 14V12H20V14C20 17.31 17.31 20 14 20H8C4.69 20 2 17.31 2 14V10H4V14ZM17 3H15V1H13V3H5V1H3V3C3 4.1 3.9 5 5 5H17C18.1 5 19 4.1 19 3H17ZM14 7H8V5H14V7Z"/>
                        </svg>
                    </div>
                    <span class="font-serif text-2xl font-bold text-primary">Bunassia</span>
                </a>
                
                <div class="hidden md:flex items-center gap-8">
                    <a href="#products" class="text-gray-600 hover:text-primary transition-colors font-medium">Products</a>
                    <a href="#about" class="text-gray-600 hover:text-primary transition-colors font-medium">About</a>
                    <a href="#process" class="text-gray-600 hover:text-primary transition-colors font-medium">Our Process</a>
                    <a href="#contact" class="text-gray-600 hover:text-primary transition-colors font-medium">Contact</a>
                </div>
                
                <div class="flex items-center gap-4">
                    <button id="cartBtn" class="p-2 text-gray-600 hover:text-primary transition-colors relative">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <span id="cartBadge" class="absolute -top-1 -right-1 w-5 h-5 bg-primary text-white text-xs rounded-full flex items-center justify-center hidden">0</span>
                    </button>
                    <button class="md:hidden p-2 text-gray-600" id="menuBtn">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <a href="#contact" class="hidden md:inline-flex px-6 py-2.5 bg-primary text-white font-semibold rounded-full hover:bg-primary-light transition-colors">
                        Get Started
                    </a>
                </div>
            </div>
        </div>
        
        <div class="hidden md:hidden bg-white border-t border-gray-100" id="mobileMenu">
            <div class="px-4 py-4 space-y-3">
                <a href="#products" class="block py-2 text-gray-600 hover:text-primary transition-colors font-medium">Products</a>
                <a href="#about" class="block py-2 text-gray-600 hover:text-primary transition-colors font-medium">About</a>
                <a href="#process" class="block py-2 text-gray-600 hover:text-primary transition-colors font-medium">Our Process</a>
                <a href="#contact" class="block py-2 text-gray-600 hover:text-primary transition-colors font-medium">Contact</a>
                <a href="#contact" class="block w-full text-center px-6 py-2.5 bg-primary text-white font-semibold rounded-full">Get Started</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="pt-20 md:pt-24 min-h-screen flex items-center bg-gradient-to-br from-warm via-white to-coffee-100 relative overflow-hidden">
        <div class="absolute inset-0 opacity-30">
            <div class="absolute top-20 left-10 w-72 h-72 bg-primary/10 rounded-full blur-3xl"></div>
            <div class="absolute bottom-20 right-10 w-96 h-96 bg-coffee-100 rounded-full blur-3xl"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20 relative">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                <div class="space-y-8">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-primary/10 text-primary rounded-full text-sm font-medium">
                        <span class="w-2 h-2 bg-primary rounded-full animate-pulse"></span>
                        Premium Ethiopian Coffee
                    </div>
                    
                    <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-bold leading-tight">
                        Connecting 
                        <span class="text-primary">Ethiopian</span>
                        <br>
                        Exporters to 
                        <span class="italic text-primary-light">the World</span>
                    </h1>
                    
                    <p class="text-lg md:text-xl text-gray-600 max-w-xl leading-relaxed">
                        Discover the finest single-origin Ethiopian coffee beans, sourced directly from local farmers and exported globally with care and authenticity.
                    </p>
                    
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="#products" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-primary text-white font-semibold rounded-full hover:bg-primary-light transition-all hover:shadow-lg hover:-translate-y-0.5">
                            Explore Products
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                            </svg>
                        </a>
                        <a href="#about" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-white text-primary font-semibold rounded-full border-2 border-primary hover:bg-primary/5 transition-all">
                            Learn More
                        </a>
                    </div>
                    
                    <div class="flex items-center gap-8 pt-4">
                        <div>
                            <div class="text-3xl font-bold text-primary">500+</div>
                            <div class="text-sm text-gray-500">Global Partners</div>
                        </div>
                        <div class="w-px h-12 bg-gray-200"></div>
                        <div>
                            <div class="text-3xl font-bold text-primary">50+</div>
                            <div class="text-sm text-gray-500">Coffee Varieties</div>
                        </div>
                        <div class="w-px h-12 bg-gray-200"></div>
                        <div>
                            <div class="text-3xl font-bold text-primary">15</div>
                            <div class="text-sm text-gray-500">Years Experience</div>
                        </div>
                    </div>
                </div>
                
                <div class="relative">
                    <div class="relative aspect-square max-w-lg mx-auto">
                        <div class="absolute inset-0 bg-gradient-to-br from-primary/20 to-primary-light/20 rounded-full"></div>
                        <div class="absolute inset-4 bg-gradient-to-br from-coffee-200 to-white rounded-full flex items-center justify-center">
                            <div class="text-center">
                                <svg class="w-32 h-32 md:w-48 md:h-48 mx-auto text-primary/80" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M18.5 3H6c-1.1 0-2 .9-2 2v5.71c0 3.83 2.95 7.18 6.78 7.29 3.96.12 7.22-3.06 7.22-7v-1h.5c1.93 0 3.5-1.57 3.5-3.5S20.43 3 18.5 3zM16 5v3h-2V5h2zm-6 0v3H8V5h2zM18.5 8H18V5h.5c.83 0 1.5.67 1.5 1.5S19.33 8 18.5 8zM4 19h16v2H4v-2z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="absolute -top-4 -right-4 w-24 h-24 bg-amber-400 rounded-full flex items-center justify-center shadow-lg">
                            <div class="text-center text-white">
                                <div class="text-2xl font-bold">100%</div>
                                <div class="text-xs">Organic</div>
                            </div>
                        </div>
                        <div class="absolute -bottom-4 -left-4 w-28 h-28 bg-white rounded-full flex items-center justify-center shadow-xl">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-primary">4.9</div>
                                <div class="text-xs text-gray-500 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    Rating
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section (Dynamic from Database) -->
    <section id="products" class="py-20 md:py-32 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="inline-block px-4 py-1.5 bg-primary/10 text-primary rounded-full text-sm font-medium mb-4">Our Collection</span>
                <h2 class="font-serif text-3xl md:text-4xl lg:text-5xl font-bold mb-6">
                    Premium Ethiopian Coffee Beans
                </h2>
                <p class="text-gray-600 text-lg">
                    Handpicked from the highlands of Ethiopia, our beans represent the finest traditions of coffee cultivation.
                </p>
            </div>
            
            <!-- Filter Buttons (Generated from Categories) -->
            <div class="flex flex-wrap justify-center gap-3 mb-12">
                <button class="filter-btn active px-6 py-2.5 bg-primary text-white font-medium rounded-full transition-all" data-filter="all">All Products</button>
                <?php foreach ($categories as $cat): ?>
                    <?php $slug = slugify($cat['name']); ?>
                    <button class="filter-btn px-6 py-2.5 bg-gray-100 text-gray-600 font-medium rounded-full hover:bg-primary/10 hover:text-primary transition-all" data-filter="<?php echo $slug; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <!-- Product Grid (Generated from Database) -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 md:gap-8" id="productGrid">
                <?php if (empty($products)): ?>
                    <div class="col-span-full text-center py-16">
                        <svg class="w-24 h-24 mx-auto text-gray-300 mb-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M18.5 3H6c-1.1 0-2 .9-2 2v5.71c0 3.83 2.95 7.18 6.78 7.29 3.96.12 7.22-3.06 7.22-7v-1h.5c1.93 0 3.5-1.57 3.5-3.5S20.43 3 18.5 3zM16 5v3h-2V5h2zm-6 0v3H8V5h2zM18.5 8H18V5h.5c.83 0 1.5.67 1.5 1.5S19.33 8 18.5 8zM4 19h16v2H4v-2z"/>
                        </svg>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">No products available</h3>
                        <p class="text-gray-400">Check back soon for our latest Ethiopian coffee selections.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <?php
                        $catSlug = slugify($p['category_name'] ?? 'uncategorized');
                        $imagePath = 'admin_panel/uploads/products/' . $p['image'];
                        $hasImage = !empty($p['image']) && file_exists(__DIR__ . '/' . $imagePath);
                        // Pick a gradient color for the placeholder based on product ID
                        $gradients = [
                            'from-amber-100 to-amber-200',
                            'from-green-100 to-green-200',
                            'from-purple-100 to-purple-200',
                            'from-orange-100 to-orange-200',
                            'from-rose-100 to-rose-200',
                            'from-blue-100 to-blue-200',
                            'from-yellow-100 to-yellow-200',
                            'from-teal-100 to-teal-200',
                        ];
                        $gradient = $gradients[$p['id'] % count($gradients)];
                        ?>
                        <div class="product-card group bg-white rounded-2xl border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300 hover:-translate-y-1"
                             data-category="<?php echo $catSlug; ?>"
                             data-id="<?php echo $p['id']; ?>"
                             data-name="<?php echo htmlspecialchars($p['name']); ?>"
                             data-price="<?php echo $p['price']; ?>">
                            
                            <div class="relative aspect-square bg-gradient-to-br from-coffee-100 to-cream p-6">
                                <?php if ($p['stock'] == 0): ?>
                                    <span class="absolute top-4 left-4 px-3 py-1 bg-red-500 text-white text-xs font-medium rounded-full">Out of Stock</span>
                                <?php elseif ($p['stock'] <= 5): ?>
                                    <span class="absolute top-4 left-4 px-3 py-1 bg-orange-500 text-white text-xs font-medium rounded-full">Low Stock</span>
                                <?php endif; ?>
                                
                                <?php if ($hasImage): ?>
                                    <img src="<?php echo htmlspecialchars($imagePath); ?>"
                                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                                         class="w-full h-full object-cover rounded-xl">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br <?php echo $gradient; ?> rounded-xl flex items-center justify-center">
                                        <svg class="w-24 h-24 text-amber-600/50" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M18.5 3H6c-1.1 0-2 .9-2 2v5.71c0 3.83 2.95 7.18 6.78 7.29 3.96.12 7.22-3.06 7.22-7v-1h.5c1.93 0 3.5-1.57 3.5-3.5S20.43 3 18.5 3zM16 5v3h-2V5h2zm-6 0v3H8V5h2zM18.5 8H18V5h.5c.83 0 1.5.67 1.5 1.5S19.33 8 18.5 8zM4 19h16v2H4v-2z"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                
                                <button class="add-to-cart-btn absolute bottom-4 right-4 w-10 h-10 bg-white rounded-full shadow-md flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity hover:bg-primary hover:text-white <?php echo $p['stock'] == 0 ? 'hidden' : ''; ?>">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                    </svg>
                                </button>
                            </div>
                            
                            <div class="p-5">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="px-2 py-0.5 bg-coffee-100 text-primary text-xs font-medium rounded">
                                        <?php echo htmlspecialchars(explode(' ', $p['name'])[0]); ?>
                                    </span>
                                    <?php if ($p['category_name']): ?>
                                        <span class="px-2 py-0.5 bg-amber-100 text-amber-700 text-xs font-medium rounded">
                                            <?php echo htmlspecialchars($p['category_name']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="font-semibold text-lg mb-1"><?php echo htmlspecialchars($p['name']); ?></h3>
                                <p class="text-gray-500 text-sm mb-3"><?php echo htmlspecialchars($p['description']); ?></p>
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="text-2xl font-bold text-primary">$<?php echo number_format($p['price'], 2); ?></span>
                                        <span class="text-gray-400 text-sm">/kg</span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <svg class="w-4 h-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                        <span class="text-sm text-gray-600"><?php echo number_format(4.5 + ($p['id'] % 5) * 0.1, 1); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <?php if (count($products) > 8): ?>
            <div class="text-center mt-12">
                <a href="#" class="inline-flex items-center gap-2 px-8 py-4 border-2 border-primary text-primary font-semibold rounded-full hover:bg-primary hover:text-white transition-all" id="viewAllBtn">
                    View All Products
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                    </svg>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-20 md:py-32 bg-gradient-to-br from-primary via-primary-light to-primary relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-0 left-0 w-96 h-96 bg-white rounded-full -translate-x-1/2 -translate-y-1/2"></div>
            <div class="absolute bottom-0 right-0 w-96 h-96 bg-white rounded-full translate-x-1/2 translate-y-1/2"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                <div class="text-white space-y-8">
                    <span class="inline-flex items-center gap-2 px-4 py-2 bg-white/20 rounded-full text-sm font-medium">
                        Our Story
                    </span>
                    <h2 class="font-serif text-3xl md:text-4xl lg:text-5xl font-bold leading-tight">
                        From Ethiopian 
                        <br>
                        <span class="text-amber-300">Highlands</span> to 
                        <br>
                        Your Cup
                    </h2>
                    <p class="text-lg text-white/80 leading-relaxed">
                        Bunassia was born from a passion to connect the world with Ethiopia's finest coffee heritage. We work directly with over 2,000 small-scale farmers across the country's renowned coffee regions.
                    </p>
                    <p class="text-lg text-white/80 leading-relaxed">
                        Every bean tells a story of tradition, dedication, and the unique terroir of Ethiopian highlands where coffee was first discovered.
                    </p>
                    <div class="grid grid-cols-2 gap-6 pt-4">
                        <div class="space-y-1">
                            <div class="text-4xl font-bold text-amber-300">2,000+</div>
                            <div class="text-white/70">Partner Farmers</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-4xl font-bold text-amber-300">12</div>
                            <div class="text-white/70">Coffee Regions</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-4xl font-bold text-amber-300">50+</div>
                            <div class="text-white/70">Export Countries</div>
                        </div>
                        <div class="space-y-1">
                            <div class="text-4xl font-bold text-amber-300">100%</div>
                            <div class="text-white/70">Arabica Beans</div>
                        </div>
                    </div>
                </div>
                
                <div class="relative">
                    <div class="bg-white/10 backdrop-blur-sm rounded-3xl p-8 border border-white/20">
                        <div class="grid grid-cols-2 gap-6">
                            <div class="bg-white/20 rounded-2xl p-6 text-center">
                                <svg class="w-12 h-12 mx-auto mb-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                <h3 class="text-white font-semibold mb-1">Quality Assured</h3>
                                <p class="text-white/60 text-sm">Hand-selected beans meeting international standards</p>
                            </div>
                            <div class="bg-white/20 rounded-2xl p-6 text-center">
                                <svg class="w-12 h-12 mx-auto mb-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <h3 class="text-white font-semibold mb-1">Sustainably Sourced</h3>
                                <p class="text-white/60 text-sm">Supporting eco-friendly farming practices</p>
                            </div>
                            <div class="bg-white/20 rounded-2xl p-6 text-center">
                                <svg class="w-12 h-12 mx-auto mb-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                <h3 class="text-white font-semibold mb-1">Fair Trade</h3>
                                <p class="text-white/60 text-sm">Ensuring fair wages for all farmers</p>
                            </div>
                            <div class="bg-white/20 rounded-2xl p-6 text-center">
                                <svg class="w-12 h-12 mx-auto mb-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <h3 class="text-white font-semibold mb-1">Fast Shipping</h3>
                                <p class="text-white/60 text-sm">Worldwide delivery within 7-14 days</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Process Section -->
    <section id="process" class="py-20 md:py-32 bg-cream">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="inline-block px-4 py-1.5 bg-primary/10 text-primary rounded-full text-sm font-medium mb-4">How It Works</span>
                <h2 class="font-serif text-3xl md:text-4xl lg:text-5xl font-bold mb-6">
                    From Farm to Export
                </h2>
                <p class="text-gray-600 text-lg">
                    Our streamlined process ensures the highest quality from sourcing to delivery.
                </p>
            </div>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="relative">
                    <div class="bg-white rounded-2xl p-8 shadow-sm hover:shadow-lg transition-shadow">
                        <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mb-6">
                            <span class="text-2xl font-bold text-primary">01</span>
                        </div>
                        <h3 class="font-serif text-xl font-bold mb-3">Sourcing</h3>
                        <p class="text-gray-600">Direct partnerships with farmers in Ethiopia's prime coffee regions</p>
                    </div>
                    <div class="hidden lg:block absolute top-1/2 -right-4 transform -translate-y-1/2">
                        <svg class="w-8 h-8 text-primary/30" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
                        </svg>
                    </div>
                </div>
                
                <div class="relative">
                    <div class="bg-white rounded-2xl p-8 shadow-sm hover:shadow-lg transition-shadow">
                        <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mb-6">
                            <span class="text-2xl font-bold text-primary">02</span>
                        </div>
                        <h3 class="font-serif text-xl font-bold mb-3">Processing</h3>
                        <p class="text-gray-600">Careful washing, drying, and sorting for optimal quality</p>
                    </div>
                    <div class="hidden lg:block absolute top-1/2 -right-4 transform -translate-y-1/2">
                        <svg class="w-8 h-8 text-primary/30" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
                        </svg>
                    </div>
                </div>
                
                <div class="relative">
                    <div class="bg-white rounded-2xl p-8 shadow-sm hover:shadow-lg transition-shadow">
                        <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mb-6">
                            <span class="text-2xl font-bold text-primary">03</span>
                        </div>
                        <h3 class="font-serif text-xl font-bold mb-3">Export</h3>
                        <p class="text-gray-600">Expert documentation and shipping to global partners</p>
                    </div>
                    <div class="hidden lg:block absolute top-1/2 -right-4 transform -translate-y-1/2">
                        <svg class="w-8 h-8 text-primary/30" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
                        </svg>
                    </div>
                </div>
                
                <div class="relative">
                    <div class="bg-white rounded-2xl p-8 shadow-sm hover:shadow-lg transition-shadow">
                        <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mb-6">
                            <span class="text-2xl font-bold text-primary">04</span>
                        </div>
                        <h3 class="font-serif text-xl font-bold mb-3">Delivery</h3>
                        <p class="text-gray-600">Fresh beans delivered to roasters worldwide</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="py-20 md:py-32 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="inline-block px-4 py-1.5 bg-primary/10 text-primary rounded-full text-sm font-medium mb-4">Testimonials</span>
                <h2 class="font-serif text-3xl md:text-4xl lg:text-5xl font-bold mb-6">
                    What Our Partners Say
                </h2>
            </div>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div class="bg-cream rounded-2xl p-8">
                    <div class="flex items-center gap-1 mb-4">
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">"Bunassia's commitment to quality is unmatched. The Yirgacheffe beans we source consistently exceed our expectations in flavor and freshness."</p>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center">
                            <span class="text-lg font-semibold text-gray-600">MK</span>
                        </div>
                        <div>
                            <div class="font-semibold">Maria Kowalski</div>
                            <div class="text-sm text-gray-500">Head Roaster, Nordic Coffee Co.</div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-cream rounded-2xl p-8">
                    <div class="flex items-center gap-1 mb-4">
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">"Working with Bunassia has transformed our supply chain. Their transparency and dedication to fair trade practices make them an ideal partner."</p>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center">
                            <span class="text-lg font-semibold text-gray-600">JT</span>
                        </div>
                        <div>
                            <div class="font-semibold">James Tanaka</div>
                            <div class="text-sm text-gray-500">CEO, Pacific Rim Roasters</div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-cream rounded-2xl p-8">
                    <div class="flex items-center gap-1 mb-4">
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    </div>
                    <p class="text-gray-600 mb-6 leading-relaxed">"The traceability Bunassia provides is exceptional. We know exactly where our coffee comes from and can share that story with customers."</p>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center">
                            <span class="text-lg font-semibold text-gray-600">SB</span>
                        </div>
                        <div>
                            <div class="font-semibold">Sophie Bergmann</div>
                            <div class="text-sm text-gray-500">Sustainability Director, EU Coffee Alliance</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 md:py-32 bg-gradient-to-r from-amber-100 to-coffee-100">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="font-serif text-3xl md:text-4xl lg:text-5xl font-bold mb-6">
                Ready to Experience 
                <br>
                <span class="text-primary">Ethiopian Excellence?</span>
            </h2>
            <p class="text-lg text-gray-600 mb-8 max-w-2xl mx-auto">
                Join hundreds of roasters worldwide who trust Bunassia for their premium Ethiopian coffee needs.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="#contact" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-primary text-white font-semibold rounded-full hover:bg-primary-light transition-all hover:shadow-lg">
                    Contact Us Today
                </a>
                <a href="#products" class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-white text-primary font-semibold rounded-full border-2 border-primary hover:bg-primary/5 transition-all">
                    Browse Catalog
                </a>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-20 md:py-32 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-16">
                <div>
                    <span class="inline-block px-4 py-1.5 bg-primary/10 text-primary rounded-full text-sm font-medium mb-4">Get In Touch</span>
                    <h2 class="font-serif text-3xl md:text-4xl lg:text-5xl font-bold mb-6">
                        Let's Start a 
                        <br>
                        Conversation
                    </h2>
                    <p class="text-lg text-gray-600 mb-8">
                        Whether you're a roaster looking for premium beans or an exporter wanting to partner with us, we'd love to hear from you.
                    </p>
                    
                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                                <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold mb-1">Visit Us</h3>
                                <p class="text-gray-600">Bole Road, Addis Ababa<br>Ethiopia</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                                <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold mb-1">Email Us</h3>
                                <p class="text-gray-600">info@bunassia.com</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                                <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold mb-1">Call Us</h3>
                                <p class="text-gray-600">+251 911 234 567</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-cream rounded-3xl p-8 md:p-10">
                    <form class="space-y-6">
                        <div class="grid sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium mb-2">First Name</label>
                                <input type="text" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" placeholder="John">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2">Last Name</label>
                                <input type="text" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" placeholder="Doe">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Email</label>
                            <input type="email" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" placeholder="john@example.com">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Company</label>
                            <input type="text" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" placeholder="Your Company">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Message</label>
                            <textarea rows="4" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all resize-none" placeholder="Tell us about your needs..."></textarea>
                        </div>
                        <button type="submit" class="w-full px-8 py-4 bg-primary text-white font-semibold rounded-xl hover:bg-primary-light transition-all hover:shadow-lg">
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-primary text-white pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">
                <div class="sm:col-span-2 lg:col-span-1">
                    <div class="flex items-center gap-2 mb-6">
                        <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M2 21V19H20V21H2ZM20 8V5H22V8C22 9.1 21.1 10 20 10V9C20.55 9 21 8.55 21 8H20ZM4 14C4 16.21 5.79 18 8 18H14C16.21 18 18 16.21 18 14V12H20V14C20 17.31 17.31 20 14 20H8C4.69 20 2 17.31 2 14V10H4V14ZM17 3H15V1H13V3H5V1H3V3C3 4.1 3.9 5 5 5H17C18.1 5 19 4.1 19 3H17ZM14 7H8V5H14V7Z"/>
                            </svg>
                        </div>
                        <span class="font-serif text-2xl font-bold">Bunassia</span>
                    </div>
                    <p class="text-white/70 mb-6">
                        Connecting Ethiopian exporters to roasters worldwide with premium single-origin coffee beans.
                    </p>
                    <div class="flex gap-4">
                        <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/></svg>
                        </a>
                        <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                        <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                        </a>
                    </div>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-4">Products</h3>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Single Origin</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Blends</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Organic</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Roasted Beans</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-4">Company</h3>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">About Us</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Our Process</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Sustainability</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Careers</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-4">Support</h3>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Contact</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">FAQs</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Shipping Info</a></li>
                        <li><a href="#" class="text-white/70 hover:text-white transition-colors">Returns</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-white/10 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-white/50 text-sm">
                    &copy; <?php echo date('Y'); ?> Bunassia. All rights reserved.
                </p>
                <div class="flex gap-6">
                    <a href="#" class="text-white/50 hover:text-white text-sm transition-colors">Privacy Policy</a>
                    <a href="#" class="text-white/50 hover:text-white text-sm transition-colors">Terms of Service</a>
                    <a href="#" class="text-white/50 hover:text-white text-sm transition-colors">Cookie Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // ===== Cart State (persisted in localStorage) =====
        let cart = JSON.parse(localStorage.getItem('bunassia_cart')) || [];

        const cartBadge = document.getElementById('cartBadge');
        const cartDrawer = document.getElementById('cartDrawer');
        const cartOverlay = document.getElementById('cartOverlay');
        const cartItemsEl = document.getElementById('cartDrawerItems');
        const cartSubtotalEl = document.getElementById('cartSubtotal');
        const cartDrawerCount = document.getElementById('cartDrawerCount');
        const cartFooter = document.getElementById('cartFooter');
        const cartEmpty = document.getElementById('cartEmpty');

        function saveCart() {
            localStorage.setItem('bunassia_cart', JSON.stringify(cart));
        }

        function updateCartBadge() {
            const count = cart.reduce((sum, item) => sum + item.qty, 0);
            cartBadge.textContent = count;
            if (count > 0) {
                cartBadge.classList.remove('hidden');
            } else {
                cartBadge.classList.add('hidden');
            }
        }

        function getSubtotal() {
            return cart.reduce((sum, item) => sum + (parseFloat(item.price) * item.qty), 0);
        }

        function formatPrice(amount) {
            return '$' + amount.toFixed(2);
        }

        function renderCart() {
            cartItemsEl.innerHTML = '';

            if (cart.length === 0) {
                cartEmpty.style.display = 'flex';
                cartFooter.style.display = 'none';
                cartDrawerCount.textContent = '';
                cartSubtotalEl.textContent = '$0.00';
                return;
            }

            cartEmpty.style.display = 'none';
            cartFooter.style.display = 'block';

            const totalQty = cart.reduce((s, i) => s + i.qty, 0);
            cartDrawerCount.textContent = '(' + totalQty + (totalQty === 1 ? ' item)' : ' items)');

            cart.forEach((item, index) => {
                const itemTotal = parseFloat(item.price) * item.qty;
                const div = document.createElement('div');
                div.className = 'cart-item';
                div.innerHTML = `
                    <div class="cart-item-img d-flex align-items-center justify-content-center text-gray-300">
                        <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M18.5 3H6c-1.1 0-2 .9-2 2v5.71c0 3.83 2.95 7.18 6.78 7.29 3.96.12 7.22-3.06 7.22-7v-1h.5c1.93 0 3.5-1.57 3.5-3.5S20.43 3 18.5 3zM16 5v3h-2V5h2zm-6 0v3H8V5h2zM18.5 8H18V5h.5c.83 0 1.5.67 1.5 1.5S19.33 8 18.5 8zM4 19h16v2H4v-2z"/>
                        </svg>
                    </div>
                    <div class="cart-item-info">
                        <div class="cart-item-name">${item.name}</div>
                        <div class="cart-item-price">${formatPrice(parseFloat(item.price))}</div>
                        <div class="cart-item-actions">
                            <button class="qty-btn" onclick="changeQty(${index}, -1)">−</button>
                            <span class="qty-value">${item.qty}</span>
                            <button class="qty-btn" onclick="changeQty(${index}, 1)">+</button>
                            <button class="cart-item-remove" onclick="removeItem(${index})">Remove</button>
                        </div>
                    </div>
                    <div class="cart-item-total">${formatPrice(itemTotal)}</div>
                `;
                cartItemsEl.appendChild(div);
            });

            cartSubtotalEl.textContent = formatPrice(getSubtotal());
        }

        function changeQty(index, delta) {
            cart[index].qty += delta;
            if (cart[index].qty <= 0) {
                cart.splice(index, 1);
            }
            saveCart();
            updateCartBadge();
            renderCart();
        }

        function removeItem(index) {
            cart.splice(index, 1);
            saveCart();
            updateCartBadge();
            renderCart();
        }

        function openCartDrawer() {
            renderCart();
            cartDrawer.classList.add('open');
            cartOverlay.classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeCartDrawer() {
            cartDrawer.classList.remove('open');
            cartOverlay.classList.remove('open');
            document.body.style.overflow = '';
        }

        // Cart button click
        document.getElementById('cartBtn').addEventListener('click', function(e) {
            e.preventDefault();
            openCartDrawer();
        });

        // Add to cart buttons
        document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const card = this.closest('.product-card');
                const id = card.dataset.id;
                const name = card.dataset.name;
                const price = parseFloat(card.dataset.price);

                const existing = cart.find(item => item.id === id);
                if (existing) {
                    existing.qty += 1;
                } else {
                    cart.push({ id, name, price, qty: 1 });
                }

                saveCart();
                updateCartBadge();
                renderCart();
                openCartDrawer();
            });
        });

        // Initialize badge on page load
        updateCartBadge();

        // ===== Filter functionality =====
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => {
                    b.classList.remove('active', 'bg-primary', 'text-white');
                    b.classList.add('bg-gray-100', 'text-gray-600');
                });
                this.classList.add('active', 'bg-primary', 'text-white');
                this.classList.remove('bg-gray-100', 'text-gray-600');
                const filter = this.dataset.filter;
                document.querySelectorAll('.product-card').forEach(card => {
                    if (filter === 'all') {
                        card.style.display = '';
                    } else {
                        const categories = card.dataset.category || '';
                        if (categories.includes(filter)) {
                            card.style.display = '';
                        } else {
                            card.style.display = 'none';
                        }
                    }
                });
            });
        });

        // ===== Mobile menu toggle =====
        document.getElementById('menuBtn').addEventListener('click', function() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        });

        // ===== Smooth scroll =====
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                    document.getElementById('mobileMenu').classList.add('hidden');
                }
            });
        });

        // ===== "View All Products" toggle =====
        const viewAllBtn = document.getElementById('viewAllBtn');
        if (viewAllBtn) {
            let showingAll = false;
            const allCards = document.querySelectorAll('.product-card');
            const initialCount = 8;

            allCards.forEach((card, idx) => {
                if (idx >= initialCount) {
                    card.style.display = 'none';
                }
            });

            viewAllBtn.addEventListener('click', function(e) {
                e.preventDefault();
                showingAll = !showingAll;
                allCards.forEach((card, idx) => {
                    if (idx >= initialCount) {
                        card.style.display = showingAll ? '' : 'none';
                    }
                });
                const activeFilter = document.querySelector('.filter-btn.active');
                if (activeFilter) {
                    activeFilter.click();
                }
                this.innerHTML = showingAll
                    ? 'Show Less <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>'
                    : 'View All Products <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>';
            });
        }

        // Close drawer on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && cartDrawer.classList.contains('open')) {
                closeCartDrawer();
            }
        });
    </script>
</body>
</html>
