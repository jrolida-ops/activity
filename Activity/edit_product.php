<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.html');
    exit;
}

require_once 'db_connect.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id <= 0) {
    header('Location: products.php');
    exit;
}

$error = '';
$name = '';
$description = '';
$price = '';
$image_url = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');

    if ($name === '' || $description === '' || $price === '') {
        $error = 'All fields except image URL are required.';
    } elseif (!is_numeric($price) || (float)$price < 0) {
        $error = 'Please enter a valid product price.';
    }

    if ($error === '') {
        $stmt = $conn->prepare(
            "UPDATE products SET name = ?, description = ?, price = ?, image_url = ? WHERE id = ?"
        );
        $stmt->bind_param('ssdsi', $name, $description, $price, $image_url, $product_id);
        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            header('Location: products.php');
            exit;
        }
        $error = 'Unable to update product. Please try again.';
        $stmt->close();
    }
} else {
    $stmt = $conn->prepare("SELECT name, description, price, image_url FROM products WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $stmt->bind_result($name, $description, $price, $image_url);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->close();
        header('Location: products.php');
        exit;
    }
    $stmt->close();
}
$conn->close();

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
    <title>Edit Product — Admin</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #eff6ff; color: #111827; }
        .page { max-width: 700px; margin: 2.5rem auto; padding: 0 1.5rem; }
        .card { background: #fff; border-radius: 18px; padding: 2rem; box-shadow: 0 18px 40px rgba(15,23,42,.08); }
        h1 { margin-bottom: 1rem; font-size: 2rem; }
        p { margin-bottom: 1.5rem; color: #4b5563; }
        label { display: block; margin-bottom: .5rem; font-weight: 600; color: #374151; }
        input, textarea { width: 100%; padding: 1rem; border: 1px solid #d1d5db; border-radius: 12px; margin-bottom: 1rem; font-size: 1rem; }
        textarea { min-height: 130px; resize: vertical; }
        .btn-row { display: flex; gap: 1rem; flex-wrap: wrap; }
        .btn { background: #4f46e5; color: white; text-decoration: none; padding: .95rem 1.3rem; border-radius: 12px; font-weight: 700; border: none; cursor: pointer; }
        .btn.secondary { background: #1f2937; }
        .error { margin-bottom: 1rem; padding: 1rem; background: #fee2e2; color: #991b1b; border-radius: 12px; }
    </style>
</head>
<body>
<div class="page">
    <div class="card">
        <h1>Edit Product</h1>
        <p>Update the product information as needed.</p>
        <?php if ($error): ?>
            <div class="error"><?= esc($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="id" value="<?= (int)$product_id ?>">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="<?= esc($name) ?>" required>

            <label for="description">Description</label>
            <textarea id="description" name="description" required><?= esc($description) ?></textarea>

            <label for="price">Price</label>
            <input type="text" id="price" name="price" value="<?= esc($price) ?>" required>

            <label for="image_url">Image URL (optional)</label>
            <input type="text" id="image_url" name="image_url" value="<?= esc($image_url) ?>">

            <div class="btn-row">
                <button type="submit" class="btn">Save Changes</button>
                <a href="products.php" class="btn secondary">Back to Products</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
