<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: coffee_menu.php');
    exit;
}

$quantities = $_POST['quantity'] ?? [];
$customer_name = trim($_POST['customer_name'] ?? '');
$customer_phone = trim($_POST['customer_phone'] ?? '');
$customer_address = trim($_POST['customer_address'] ?? '');

$errors = [];

if ($customer_name === '' || $customer_phone === '' || $customer_address === '') {
    $errors[] = 'Please provide your name, phone, and delivery address.';
}

$selected = [];
foreach ($quantities as $product_id => $qty) {
    $qty = (int)$qty;
    if ($qty > 0) {
        $selected[(int)$product_id] = $qty;
    }
}

if (empty($selected)) {
    $errors[] = 'Please select at least one product to order.';
}

if (!empty($errors)) {
    $message = urlencode(implode(' ', $errors));
    header("Location: coffee_menu.php?error={$message}");
    exit;
}

$product_ids = array_keys($selected);
$placeholders = implode(',', array_fill(0, count($product_ids), '?'));
$stmt = $conn->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
$stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[(int)$row['id']] = $row;
}
$stmt->close();

$order_items = [];
$total = 0.0;
foreach ($selected as $product_id => $qty) {
    if (!isset($products[$product_id])) {
        continue;
    }
    $item = $products[$product_id];
    $line_total = $item['price'] * $qty;
    $order_items[] = [
        'product_id' => $product_id,
        'product_name' => $item['name'],
        'quantity' => $qty,
        'unit_price' => $item['price'],
        'total_price' => $line_total,
    ];
    $total += $line_total;
}

if (empty($order_items)) {
    header('Location: coffee_menu.php?error=' . urlencode('Selected products are invalid.'));
    exit;
}

$conn->begin_transaction();

$order_stmt = $conn->prepare(
    "INSERT INTO orders (customer_name, customer_phone, customer_address, total)
     VALUES (?, ?, ?, ?)"
);
$order_stmt->bind_param('sssd', $customer_name, $customer_phone, $customer_address, $total);
$order_stmt->execute();
$order_id = $conn->insert_id;
$order_stmt->close();

$item_stmt = $conn->prepare(
    "INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price)
     VALUES (?, ?, ?, ?, ?, ?)"
);

foreach ($order_items as $item) {
    $item_stmt->bind_param(
        'iisidd',
        $order_id,
        $item['product_id'],
        $item['product_name'],
        $item['quantity'],
        $item['unit_price'],
        $item['total_price']
    );
    $item_stmt->execute();
}
$item_stmt->close();

$conn->commit();
$conn->close();

$message = urlencode('Your order was submitted successfully! Our staff will process it shortly.');
header("Location: coffee_menu.php?success={$message}");
exit;
