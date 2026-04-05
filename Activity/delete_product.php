<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

$product_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($product_id <= 0) {
    header('Location: products.php?error=' . urlencode('Invalid product selected.'));
    exit;
}

$stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
$stmt->bind_param('i', $product_id);
$success = $stmt->execute();
$error = '';
if (!$success) {
    $error = 'Unable to remove product. It may be linked to existing orders.';
}
$stmt->close();
$conn->close();

if ($success) {
    header('Location: products.php?success=' . urlencode('Product removed successfully.'));
} else {
    header('Location: products.php?error=' . urlencode($error));
}
exit;
