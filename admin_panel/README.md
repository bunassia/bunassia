# Bunassia Admin Panel

A complete admin panel for the Bunassia ecommerce store built with PHP, MySQL, and Bootstrap 5.

## Features

- **Authentication** - Secure login/logout with PHP sessions and bcrypt password hashing
- **Dashboard** - Stats cards, pie chart (products by category), recent products table
- **Product Management** - Full CRUD (Create, Read, Update, Delete)
- **Image Upload** - With preview, drag & drop, and validation
- **Search & Filter** - Search by name/description, filter by category and stock level
- **Pagination** - Server-side pagination for product listing
- **Responsive Design** - Bootstrap 5 with mobile-friendly sidebar
- **Security** - PDO prepared statements, input sanitization, session management

## Folder Structure

```
admin_panel/
├── admin/                 # Admin pages
│   ├── index.php          # Redirect to login/dashboard
│   ├── login.php          # Login page
│   ├── logout.php         # Logout handler
│   ├── dashboard.php      # Admin dashboard
│   ├── products.php       # Product listing
│   ├── add-product.php    # Add new product
│   ├── edit-product.php   # Edit product
│   ├── delete-product.php # Delete product
│   ├── orders.php         # Orders (placeholder)
│   └── users.php          # Users (placeholder)
├── assets/
│   ├── css/admin.css      # Custom styles
│   └── js/admin.js        # Custom JavaScript
├── config/
│   └── database.php       # Database connection (PDO)
├── database/
│   ├── schema.sql         # Database schema
│   └── seed.php           # Data seeder script
├── includes/
│   ├── header.php         # Admin layout header + sidebar
│   ├── footer.php         # Admin layout footer
│   └── functions.php      # Helper functions
├── uploads/
│   └── products/          # Product images
└── README.md
```

## Setup Instructions

### Prerequisites

- XAMPP (or any PHP 8.0+ + MySQL environment)
- Web browser

### Step 1: Database Setup

1. Start Apache and MySQL from XAMPP Control Panel
2. Open phpMyAdmin: `http://localhost/phpmyadmin`
3. Click **Import**, select `database/schema.sql`, and click **Go**
   - Or run: `mysql -u root < database/schema.sql`
4. This creates the `bunassia_admin` database with all tables and sample data

### Step 2: Configure Database Connection

1. Open `config/database.php`
2. Update credentials if your MySQL setup differs from defaults:
   - `host` - usually `localhost`
   - `db_name` - `bunassia_admin`
   - `username` - `root` (default for XAMPP)
   - `password` - `` (empty for XAMPP)

### Step 3: Access the Admin Panel

1. Navigate to: `http://localhost/Bunassia/admin_panel/admin/`
2. Login with the default credentials:
   - **Username:** `admin`
   - **Password:** `admin123`

### Step 4: (Optional) Seed More Data

Run the seeder script to populate sample data:

```bash
php database/seed.php
```

Or from browser: `http://localhost/Bunassia/admin_panel/database/seed.php`

### Step 5: Change Default Password (Recommended)

1. Log in with `admin / admin123`
2. For production, change the password directly in phpMyAdmin using:
   ```sql
   UPDATE admin_users SET password = '$2y$10$...' WHERE username = 'admin';
   ```
   (Generate a new hash using PHP's `password_hash('newpassword', PASSWORD_DEFAULT)`)

## Usage Guide

### Managing Products

- **View Products:** Go to **Products** in the sidebar
- **Search:** Use the search bar to find products by name or description
- **Filter:** Use the category and stock dropdowns to narrow results
- **Add Product:** Click **Add Product** or the **+ Add Product** button
- **Edit Product:** Click the pencil icon on any product row
- **Delete Product:** Click the trash icon and confirm

### Product Fields

| Field       | Description                                  |
|------------|----------------------------------------------|
| Name       | Product name (required)                      |
| Description| Detailed product description                 |
| Price      | Product price in USD (required)              |
| Category   | Select from existing categories              |
| Stock      | Inventory quantity (required)                |
| Image      | Upload product image (JPG, PNG, GIF, WebP)   |

## Security Notes

- All database queries use PDO prepared statements to prevent SQL injection
- Passwords are hashed with bcrypt via `password_hash()`
- Session management with `session_regenerate_id()` on login
- Image upload validates file type and size (max 5MB)
- Input sanitization with `htmlspecialchars()` to prevent XSS

## Customization

To change database credentials, edit `config/database.php`:

```php
private $host     = "localhost";
private $db_name  = "bunassia_admin";
private $username = "root";
private $password = "";
```

## Troubleshooting

**Blank page on login:**
- Check that MySQL is running
- Verify database credentials in `config/database.php`
- Check PHP error logs

**Image upload fails:**
- Ensure `uploads/products/` directory exists and is writable
- Check `upload_max_filesize` and `post_max_size` in `php.ini`

**"Database connection failed" error:**
- Make sure you imported `database/schema.sql` in phpMyAdmin
- Verify MySQL is running in XAMPP Control Panel
