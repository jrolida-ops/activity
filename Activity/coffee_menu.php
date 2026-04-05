<?php
require_once 'db_connect.php';

// Fetch all products from database
$result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
$products = [];
if ($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}
$conn->close();

// Handle form submission errors
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

function esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;600&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
    <title>Jeannhella's Cafe Menu</title>
</head>

<body>
    <div class="menu-header text-center">
        <i class="bi bi-cup-hot-fill logo-icon"></i>
        <h1 class="mt-3">Jeannhella's Cafe</h1>
        <p class="lead">Where every cup tells a story</p>
        <a href="login.html" class="login-btn">Staff Login</a>
    </div>

    <div class="container mb-5">
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= esc($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= esc($success) ?>
            </div>
        <?php endif; ?>

        <!-- Menu Section -->
        <div class="row mb-5">
            <div class="col-12">
                <h2 class="category-title"><i class="bi bi-cup-straw"></i> Our Menu</h2>
            </div>
        </div>

        <form method="POST" action="process_order.php">
            <div class="row">
                <?php if (empty($products)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="bi bi-cup-hot" style="font-size: 3rem; color: #8b5a7a;"></i>
                            <h3 class="mt-3" style="color: #8b5a7a;">Menu Coming Soon</h3>
                            <p>Our delicious items will be available shortly. Please check back later!</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="menu-item">
                                <img src="<?= esc($product['image_url'] ?: 'images/default-coffee.jpg') ?>" 
                                     alt="<?= esc($product['name']) ?>">
                                <h4><?= esc($product['name']) ?></h4>
                                <p><?= esc($product['description']) ?></p>
                                <div class="price">₱ <?= number_format($product['price'], 2) ?></div>
                                <div class="quantity-input">
                                    <label for="quantity_<?= $product['id'] ?>" style="font-weight: 600; color: #2c1810;">Quantity:</label>
                                    <input type="number" id="quantity_<?= $product['id'] ?>" 
                                           name="quantity[<?= $product['id'] ?>]" 
                                           value="0" min="0" max="99">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Order Form -->
            <div class="order-form">
                <h3><i class="bi bi-receipt"></i> Place Your Order</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_name">Full Name</label>
                        <input type="text" id="customer_name" name="customer_name" required>
                    </div>
                    <div class="form-group">
                        <label for="customer_phone">Phone Number</label>
                        <input type="tel" id="customer_phone" name="customer_phone" required>
                    </div>
                    <div class="form-group">
                        <label for="customer_address">Delivery Address</label>
                        <input type="text" id="customer_address" name="customer_address" 
                               placeholder="Complete address for delivery" required>
                    </div>
                </div>
                <button type="submit" class="order-btn">
                    <i class="bi bi-cart-check"></i> Place Order
                </button>
            </div>
        </form>
    </div>

    <footer>
        <p>&copy; 2024 Jeannhella's Cafe. All rights reserved. | Made with <i class="bi bi-heart-fill" style="color: #d4a574;"></i> for coffee lovers</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-w76AqPfDkMBDXo30jS1Sgez6pr3x5MlQ1ZAGC+nuZB+EYdgRZgiwxhTBTkF7CXvN" crossorigin="anonymous"></script>
</body>

</html>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(to bottom, #f8f5f2 0%, #e8dfd5 100%);
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            position: relative;
            background-image: radial-gradient(circle at 10% 20%, rgba(139, 90, 122, 0.1) 1px, transparent 1px), radial-gradient(circle at 90% 80%, rgba(212, 165, 116, 0.1) 1px, transparent 1px), radial-gradient(circle at 50% 50%, rgba(139, 90, 122, 0.05) 2px, transparent 2px);
            background-size: 50px 50px, 70px 70px, 100px 100px;
        }
        
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(circle at 20% 50%, rgba(139, 90, 122, 0.03) 0%, transparent 50%), radial-gradient(circle at 80% 80%, rgba(212, 165, 116, 0.03) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }
        
        .menu-header {
            background: linear-gradient(135deg, #3d1f1f 0%, #8b5a7a 50%, #d4a574 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        }
        
        .menu-header::before {
            content: "";
            position: absolute;
            top: -50%;
            right: -10%;
            width: 40%;
            height: 200%;
            background: rgba(255, 255, 255, 0.05);
            transform: rotate(15deg);
        }
        
        .menu-header .logo-icon {
            font-size: 80px;
            animation: steam 2s ease-in-out infinite;
            filter: drop-shadow(0 5px 10px rgba(0, 0, 0, 0.3));
        }
        
        @keyframes steam {
            0%,
            100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
        }
        
        .menu-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 700;
            margin-top: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            letter-spacing: 2px;
        }
        
        .menu-header .lead {
            font-weight: 300;
            font-size: 1.2rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            opacity: 0.9;
        }
        
        .container {
            position: relative;
            z-index: 1;
        }
        
        .category-title {
            font-family: 'Playfair Display', serif;
            color: #8b5a7a;
            font-size: 2rem;
            border-bottom: 4px solid #8b5a7a;
            padding-bottom: 0.75rem;
            margin-bottom: 2rem;
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .category-title::after {
            content: "";
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 100px;
            height: 4px;
            background: #d4a574;
        }
        
        .category-title i {
            margin-right: 0.5rem;
            color: #d4a574;
        }
        
        .menu-item {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .menu-item::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, #8b5a7a, #d4a574, #8b5a7a);
            transform: translateX(-100%);
            transition: transform 0.3s ease;
        }
        
        .menu-item:hover::before {
            transform: translateX(0);
        }
        
        .menu-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(139, 90, 122, 0.2);
            border-color: #d4a574;
        }
        
        .menu-item img {
            width: 100%;
            height: 220px;
            object-fit: contain;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, #f8f5f2 0%, #ffffff 100%);
            padding: 10px;
            transition: transform 0.3s ease;
        }
        
        .menu-item:hover img {
            transform: scale(1.05);
        }
        
        .menu-item h4 {
            font-family: 'Playfair Display', serif;
            color: #2c1810;
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
            font-weight: 700;
        }
        
        .menu-item p {
            font-size: 0.95rem;
            line-height: 1.6;
            color: #666;
            margin-bottom: 1rem;
        }
        
        .price {
            background: linear-gradient(135deg, #8b5a7a 0%, #d4a574 100%);
            color: white;
            font-weight: 600;
            font-size: 1.4rem;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(139, 90, 122, 0.3);
            letter-spacing: 1px;
        }
        
        .logout-btn {
            background: linear-gradient(135deg, #3d1f1f 0%, #8b5a7a 100%) !important;
            color: white !important;
            border: none;
            padding: 1rem 3rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            box-shadow: 0 8px 20px rgba(111, 78, 55, 0.3);
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .logout-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(111, 78, 55, 0.4);
        }
    </style>
</head>

<body>
    <section class="menu-header text-center">
        <div class="container">
            <i class="bi bi-cup-straw logo-icon"></i>
            <h1>Jeannhella's Cafe Menu</h1>
            <p class="lead">Discover our specialty coffee and sweet treats</p>
            <a href="login.html" class="logout-btn">Login</a>
        </div>
    </section>

    <div class="container">
        <div class="category-title"><i class="bi bi-stars"></i> Coffee Specialties</div>
        <div class="menu-item">
            <img src="images/espresso.jpg" alt="Espresso">
            <h4>Espresso Shot</h4>
            <p>Rich, bold, and perfect for a quick energy boost.</p>
            <div class="price">₱ 80.00</div>
        </div>

        <div class="menu-item">
            <img src="images/cappuccino.jpg" alt="Cappuccino">
            <h4>Cappuccino</h4>
            <p>Creamy espresso topped with steamed milk and foam.</p>
            <div class="price">₱ 120.00</div>
        </div>

        <div class="menu-item">
            <img src="images/hazelnut_latte.jpg" alt="Hazelnut Latte">
            <h4>Hazelnut Latte</h4>
            <p>Smooth coffee with a sweet hazelnut twist.</p>
            <div class="price">₱ 140.00</div>
        </div>

        <div class="menu-item">
            <img src="images/cheesecake.jpg" alt="Cheesecake">
            <h4>Cheesecake</h4>
            <p>Rich and creamy dessert, elegantly served.</p>
            <div class="price">₱ 160.00</div>
        </div>
    </div>
</body>

</html>
