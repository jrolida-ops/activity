<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['staff', 'admin'], true)) {
    header('Location: login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: staff_orders.php');
    exit;
}

require_once 'db_connect.php';

$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$status = $_POST['status'] ?? '';
$allowed = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];

if ($order_id <= 0 || !in_array($status, $allowed, true)) {
    $message = urlencode('Invalid order or status.');
    header("Location: staff_orders.php?error={$message}");
    exit;
}

$stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->bind_param('si', $status, $order_id);
if ($stmt->execute()) {
    $message = urlencode('Order status updated successfully.');
    header("Location: staff_orders.php?success={$message}");
    exit;
}

$stmt->close();
$conn->close();
header('Location: staff_orders.php?error=' . urlencode('Unable to update order status.'));
exit;
