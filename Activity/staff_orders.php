<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['staff', 'admin'], true)) {
    header('Location: login.html');
    exit;
}

require_once 'db_connect.php';
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

$orders = [];
$orderResult = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
if ($orderResult) {
    while ($row = $orderResult->fetch_assoc()) {
        $orders[(int)$row['id']] = $row;
    }
    $orderResult->free();
}

$order_items = [];
if (!empty($orders)) {
    $orderIds = array_keys($orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $types = str_repeat('i', count($orderIds));
    $stmt = $conn->prepare("SELECT order_id, product_name, quantity, unit_price, total_price FROM order_items WHERE order_id IN ($placeholders) ORDER BY order_id");
    $stmt->bind_param($types, ...$orderIds);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($item = $result->fetch_assoc()) {
        $order_items[(int)$item['order_id']][] = $item;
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
    <title>Staff Orders — Jeannhella's Cafe</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #f8fafc; color: #111827; }
        .page { max-width: 1100px; margin: 2rem auto; padding: 0 1.5rem; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        header h1 { font-size: 2rem; }
        .btn { background: #4f46e5; color: #fff; padding: .8rem 1.2rem; border-radius: 10px; text-decoration: none; font-weight: 700; }
        .btn.secondary { background: #334155; }
        .alert { padding: 1rem 1.25rem; border-radius: 14px; margin-bottom: 1rem; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .order-card { background: #fff; border-radius: 22px; padding: 1.5rem; box-shadow: 0 14px 40px rgba(15,23,42,.08); margin-bottom: 1.5rem; }
        .order-header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
        .order-meta { color: #475569; }
        .status-pill { display: inline-block; padding: .4rem .8rem; border-radius: 999px; font-weight: 700; text-transform: capitalize; }
        .status-pending { background: #fde68a; color: #92400e; }
        .status-preparing { background: #bfdbfe; color: #1d4ed8; }
        .status-ready { background: #bbf7d0; color: #166534; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fecaca; color: #991b1b; }
        .items { margin-top: 1rem; border-top: 1px solid #e2e8f0; padding-top: 1rem; }
        .item-row { display: grid; grid-template-columns: 1.5fr .7fr .7fr .7fr; gap: 1rem; margin-bottom: .85rem; }
        .item-row div { color: #475569; }
        .order-form { display: grid; grid-template-columns: 1fr auto; gap: 1rem; margin-top: 1rem; align-items: end; }
        .order-form select { width: 100%; padding: .85rem 1rem; border: 1px solid #cbd5e1; border-radius: 10px; }
        .order-form button { background: #10b981; color: #fff; border: none; padding: .85rem 1.1rem; border-radius: 10px; cursor: pointer; font-weight: 700; }
    </style>
</head>
<body>
<div class="page">
    <header>
        <div>
            <h1>Staff Order Queue</h1>
            <p>Process customer orders and update their status in real time.</p>
        </div>
        <div>
            <a href="coffee_menu.php" class="btn secondary">View Cafe Menu</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="admin_dashboard.php" class="btn">Admin Dashboard</a>
            <?php endif; ?>
            <a href="logout.php" class="btn secondary">Logout</a>
        </div>
    </header>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= esc($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= esc($error) ?></div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="alert alert-error">No orders have been placed yet. Customer orders will appear here.</div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <strong>Order #<?= (int)$order['id'] ?></strong>
                        <div class="order-meta">Placed by <?= esc($order['customer_name']) ?> · <?= esc($order['customer_phone']) ?> · <?= esc($order['customer_address']) ?></div>
                    </div>
                    <div>
                        <span class="status-pill status-<?= esc($order['status']) ?>"><?= esc($order['status']) ?></span>
                        <div class="order-meta">Total: ₱ <?= number_format($order['total'], 2) ?> · <?= date('Y-m-d H:i', strtotime($order['created_at'])) ?></div>
                    </div>
                </div>
                <div class="items">
                    <div class="item-row" style="font-weight:700; color:#111827;">
                        <div>Product</div>
                        <div>Qty</div>
                        <div>Unit</div>
                        <div>Total</div>
                    </div>
                    <?php foreach ($order_items[(int)$order['id']] ?? [] as $item): ?>
                        <div class="item-row">
                            <div><?= esc($item['product_name']) ?></div>
                            <div><?= (int)$item['quantity'] ?></div>
                            <div>₱ <?= number_format($item['unit_price'], 2) ?></div>
                            <div>₱ <?= number_format($item['total_price'], 2) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form class="order-form" action="update_order.php" method="POST">
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <select name="status" required>
                        <?php foreach (['pending', 'preparing', 'ready', 'completed', 'cancelled'] as $status): ?>
                            <option value="<?= esc($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Update Status</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
