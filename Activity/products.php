<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    header('Location: login.html');
    exit;
}

require_once 'db_connect.php';
$result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
$products = [];
if ($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}
$conn->close();

$is_staff = $_SESSION['role'] === 'staff';
$page_title = $is_staff ? 'Manage Products — Staff' : 'View Products — Admin';
$header_desc = $is_staff ? 'Staff can add and edit cafe products with price and description.' : 'View all cafe products. Contact staff for product modifications.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #eef2ff; color: #1f2937; }
        .page { max-width: 1100px; margin: 2rem auto; padding: 0 1.5rem; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        header h1 { font-size: 1.9rem; }
        .btn { display: inline-block; background: #4f46e5; color: #fff; padding: .85rem 1.2rem; border-radius: 10px; text-decoration: none; font-weight: 600; }
        .btn:hover { background: #3730a3; }
        .table-card { background: #fff; border-radius: 18px; box-shadow: 0 16px 40px rgba(15,23,42,.08); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem 1.25rem; text-align: left; }
        thead { background: #f8fafc; color: #6b7280; text-transform: uppercase; font-size: .8rem; letter-spacing: .05em; }
        tbody tr { border-top: 1px solid #e5e7eb; }
        tbody tr:hover { background: #f8fafc; }
        td.actions { display: flex; gap: .5rem; }
        .action-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .55rem .9rem;
            border-radius: 8px;
            background: #7c3aed;
            color: #fff;
            text-decoration: none;
            font-size: .85rem;
            border: none;
            cursor: pointer;
        }
        .action-link.edit { background: #2563eb; }
        .action-link.delete { background: #dc2626; }
        .action-link:hover { opacity: .95; }
        .notice {
            padding: 1rem 1.25rem;
            border-radius: 14px;
            margin-bottom: 1.25rem;
            font-size: .95rem;
            line-height: 1.5;
        }
        .notice.success { background: #d1fae5; color: #064e3b; border: 1px solid #6ee7b7; }
        .notice.error { background: #fee2e2; color: #7f1d1d; border: 1px solid #fca5a5; }
        .empty { padding: 2rem; text-align: center; color: #475569; }
    </style>
</head>
<body>
<div class="page">
    <header>
        <div>
            <h1>Products Management</h1>
            <p><?= $header_desc ?></p>
        </div>
        <div>
            <?php if ($is_staff): ?>
                <a href="add_product.php" class="btn">Add Product</a>
            <?php endif; ?>
            <a href="<?= $is_staff ? 'staff_orders.php' : 'admin_dashboard.php' ?>" class="btn">Back to Dashboard</a>
        </div>
    </header>

    <?php if (!empty($_GET['success'])): ?>
        <div class="notice success"><?= htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['error'])): ?>
        <div class="notice error"><?= htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Price</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="5" class="empty">No products available. Add your first product.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>₱ <?= number_format($product['price'], 2) ?></td>
                            <td><?= date('Y-m-d', strtotime($product['created_at'])) ?></td>
                            <td class="actions">
                                <?php if ($is_staff): ?>
                                    <a href="edit_product.php?id=<?= (int)$product['id'] ?>" class="action-link edit">Edit</a>
                                    <form method="POST" action="delete_product.php" onsubmit="return confirm('Are you sure you want to remove this product?');" style="display:inline; margin:0;">
                                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                        <button type="submit" class="action-link delete">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #6b7280; font-size: .85rem;">View Only</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
