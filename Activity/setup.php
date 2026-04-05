<?php
// ============================================================
// setup.php — One-time database initialization script
// Run this ONCE via browser (e.g. http://localhost/Activity/setup.php)
// then DELETE or restrict access to this file.
// ============================================================

$host = 'localhost';
$user = 'root';       // Change to your MySQL username
$pass = '';           // Change to your MySQL password

// Connect WITHOUT selecting a database so we can create one
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$messages = [];

// 1. Create database
$sql = "CREATE DATABASE IF NOT EXISTS web_system
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql)) {
    $messages[] = "✅ Database <strong>web_system</strong> created (or already exists).";
} else {
    $messages[] = "❌ Error creating database: " . $conn->error;
}

// 2. Select the database
$conn->select_db('web_system');

// 3. Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id                      INT          NOT NULL AUTO_INCREMENT,
    fullname                VARCHAR(100) NOT NULL,
    email                   VARCHAR(100) NOT NULL,
    username                VARCHAR(50)  NOT NULL UNIQUE,
    password                VARCHAR(255) NOT NULL,
    role                    VARCHAR(20)  NOT NULL DEFAULT 'user',
    force_password_reset    BOOLEAN      NOT NULL DEFAULT FALSE,
    date_registered         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $messages[] = "✅ Table <strong>users</strong> created (or already exists).";
} else {
    $messages[] = "❌ Error creating table: " . $conn->error;
}

// 4. Create products table
$sql = "CREATE TABLE IF NOT EXISTS products (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image_url VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $messages[] = "✅ Table <strong>products</strong> created (or already exists).";
} else {
    $messages[] = "❌ Error creating products table: " . $conn->error;
}

// 5. Create orders table
$sql = "CREATE TABLE IF NOT EXISTS orders (
    id INT NOT NULL AUTO_INCREMENT,
    customer_name VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(50) NOT NULL,
    customer_address VARCHAR(255) NOT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $messages[] = "✅ Table <strong>orders</strong> created (or already exists).";
} else {
    $messages[] = "❌ Error creating orders table: " . $conn->error;
}

// 6. Create order_items table
$sql = "CREATE TABLE IF NOT EXISTS order_items (
    id INT NOT NULL AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    $messages[] = "✅ Table <strong>order_items</strong> created (or already exists).";
} else {
    $messages[] = "❌ Error creating order_items table: " . $conn->error;
}

// 7. Insert sample products if products table is empty
$productCount = $conn->query("SELECT COUNT(*) AS count FROM products");
if ($productCount) {
    $row = $productCount->fetch_assoc();
    if ((int)$row['count'] === 0) {
        $sampleProducts = [
            ['Espresso', 'Rich and aromatic shot of espresso.', 80.00, 'images/Espresso.jpg'],
            ['Cappuccino', 'Creamy coffee topped with frothed milk.', 120.00, 'images/cappuccino.jpg'],
            ['Hazelnut Latte', 'Smooth latte with hazelnut syrup.', 140.00, 'images/hazelnut_latte.jpg'],
            ['Cheese Cake', 'Creamy dessert with a buttery crust.', 160.00, 'images/cheesecake.jpg'],
            ['Americano', 'Bold and smooth American coffee.', 90.00, 'images/Americano.jpg'],
            ['Croissant', 'Flaky and buttery French pastry.', 75.00, 'images/croissant.jpg'],
            ['Blueberry Muffin', 'Fresh baked muffin with blueberries.', 85.00, 'images/muffin.jpg'],
            ['Bagel', 'Warm bagel with cream cheese and butter.', 55.00, 'images/Bagel.jpg'],
            ['Cafe Latte', 'Smooth espresso with steamed milk.', 130.00, 'images/latte.jpg'],
            ['Danish Pastry', 'Flaky danish pastry with fruit filling.', 95.00, 'images/Danish.jpg']
        ];

        $insertProduct = $conn->prepare("INSERT INTO products (name, description, price, image_url) VALUES (?, ?, ?, ?)");
        foreach ($sampleProducts as $product) {
            [$name, $description, $price, $image] = $product;
            $insertProduct->bind_param('ssds', $name, $description, $price, $image);
            $insertProduct->execute();
        }
        $insertProduct->close();
        $messages[] = "✅ Sample products inserted into the store.";
    }
}

// 3b. Add force_password_reset column if it doesn't exist (for existing tables)
$check_col = $conn->query("SHOW COLUMNS FROM users LIKE 'force_password_reset'");
if ($check_col && $check_col->num_rows === 0) {
    $alter_sql = "ALTER TABLE users ADD COLUMN force_password_reset BOOLEAN NOT NULL DEFAULT FALSE";
    if ($conn->query($alter_sql)) {
        $messages[] = "✅ Column <strong>force_password_reset</strong> added to users table.";
    } else {
        $messages[] = "❌ Error adding column: " . $conn->error;
    }
}

// 4. Insert default admin user (only if username 'admin' does not already exist)
$adminUsername = 'admin';
$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $adminUsername);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    $adminFullname  = 'System Administrator';
    $adminEmail     = 'admin@websystem.local';
    $adminPassword  = password_hash('admin123', PASSWORD_DEFAULT);
    $adminRole      = 'admin';

    $insert = $conn->prepare(
        "INSERT INTO users (fullname, email, username, password, role)
         VALUES (?, ?, ?, ?, ?)"
    );
    $insert->bind_param("sssss",
        $adminFullname, $adminEmail, $adminUsername, $adminPassword, $adminRole
    );

    if ($insert->execute()) {
        $messages[] = "✅ Admin user inserted — username: <strong>admin</strong> / password: <strong>admin123</strong>";
    } else {
        $messages[] = "❌ Error inserting admin: " . $insert->error;
    }
    $insert->close();
} else {
    $messages[] = "ℹ️ Admin user already exists — skipped.";
}

$check->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Database Setup</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f0f2f5; display: flex;
               justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 2rem 2.5rem; border-radius: 10px;
                box-shadow: 0 4px 20px rgba(0,0,0,.1); max-width: 480px; width: 100%; }
        h2   { margin-top: 0; color: #1e1b4b; }
        p    { margin: .5rem 0; font-size: .95rem; }
        a    { color: #4f46e5; text-decoration: none; font-weight: 600; }
        a:hover { text-decoration: underline; }
        .note { margin-top: 1.5rem; padding: .75rem 1rem; background: #fef3c7;
                border-left: 4px solid #f59e0b; border-radius: 4px; font-size: .85rem; }
    </style>
</head>
<body>
<div class="card">
    <h2>🛠 Database Setup</h2>
    <?php foreach ($messages as $msg): ?>
        <p><?= $msg ?></p>
    <?php endforeach; ?>
    <hr>
    <p>
        <a href="login.html">→ Go to Login</a> &nbsp;|&nbsp;
        <a href="signup.html">→ Go to Sign Up</a>
    </p>
    <div class="note">
        ⚠️ <strong>Security:</strong> Delete or rename <code>setup.php</code> after setup is complete.
    </div>
</div>
</body>
</html>
