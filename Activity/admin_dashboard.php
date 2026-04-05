<?php
// admin_dashboard.php — Admin-only user management dashboard
session_start();

// ── Access Control ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    // Regular users are not allowed here
    header('Location: coffee_menu.html');
    exit;
}

require_once 'db_connect.php';

// ── Fetch all non-admin users ordered by registration date ───────────────
$result = $conn->query(
    "SELECT id, fullname, email, username, role, date_registered
     FROM users
     WHERE role != 'admin'
     ORDER BY date_registered DESC"
);

$rows = [];
$staff_count = 0;
$user_count = 0;
if ($result) {
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $row) {
        if ($row['role'] === 'staff') {
            $staff_count++;
        } elseif ($row['role'] === 'user') {
            $user_count++;
        }
    }
    $result->close();
}

$admin_count = 0;
$admin_count_result = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role = 'admin'");
if ($admin_count_result) {
    $admin_count = (int)$admin_count_result->fetch_assoc()['count'];
    $admin_count_result->close();
}

$product_count = 0;
$product_count_result = $conn->query("SELECT COUNT(*) AS count FROM products");
if ($product_count_result) {
    $product_count = (int)$product_count_result->fetch_assoc()['count'];
    $product_count_result->close();
}

$pending_orders = 0;
$pending_orders_result = $conn->query("SELECT COUNT(*) AS count FROM orders WHERE status = 'pending'");
if ($pending_orders_result) {
    $pending_orders = (int)$pending_orders_result->fetch_assoc()['count'];
    $pending_orders_result->close();
}

$admin_username = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
$admin_fullname = htmlspecialchars($_SESSION['fullname'],  ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Web System</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }

        /* ── Navigation ── */
        nav {
            background: #1e1b4b;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .85rem 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.2);
        }

        nav .brand {
            font-size: 1.1rem;
            font-weight: 700;
        }

        nav .brand span {
            background: #4f46e5;
            color: #fff;
            font-size: .7rem;
            font-weight: 700;
            padding: .15rem .5rem;
            border-radius: 999px;
            margin-left: .5rem;
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        nav .nav-right {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: .9rem;
        }

        nav .nav-right p { opacity: .85; }

        nav .logout-btn {
            background: rgba(255,255,255,.15);
            color: #fff;
            border: 1px solid rgba(255,255,255,.3);
            border-radius: 6px;
            padding: .35rem .85rem;
            font-size: .875rem;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s;
        }

        nav .logout-btn:hover { background: rgba(255,255,255,.28); }

        /* ── Page wrapper ── */
        main {
            max-width: 1100px;
            margin: 2.5rem auto;
            padding: 0 1.5rem;
        }

        .page-header {
            margin-bottom: 1.5rem;
        }

        .page-header h1 {
            font-size: 1.5rem;
            color: #1e1b4b;
            margin-bottom: .25rem;
        }

        .page-header p {
            color: #6b7280;
            font-size: .9rem;
        }

        /* ── Stats row ── */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 1.75rem;
        }

        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,.07);
        }

        .stat-card .label {
            font-size: .8rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: .3rem;
        }

        .stat-card .value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e1b4b;
        }

        /* ── Table card ── */
        .table-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,.07);
            overflow: hidden;
        }

        .table-card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .table-card-header h2 {
            font-size: 1rem;
            color: #1e1b4b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: .9rem;
        }

        thead th {
            background: #f9fafb;
            color: #374151;
            font-weight: 600;
            text-align: left;
            padding: .75rem 1.25rem;
            border-bottom: 1px solid #e5e7eb;
            font-size: .8rem;
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        tbody tr { transition: background .15s; }
        tbody tr:hover { background: #f9fafb; }

        tbody td {
            padding: .85rem 1.25rem;
            color: #374151;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        tbody tr:last-child td { border-bottom: none; }

        /* Role badge */
        .badge {
            display: inline-block;
            font-size: .75rem;
            font-weight: 700;
            padding: .2rem .65rem;
            border-radius: 999px;
            text-transform: capitalize;
        }

        .badge-admin { background: #ede9fe; color: #5b21b6; }
        .badge-user  { background: #d1fae5; color: #065f46; }

        /* Action buttons */
        .action-buttons {
            display: flex;
            gap: .5rem;
        }

        .btn-edit {
            display: inline-block;
            background: #4f46e5;
            color: #fff;
            padding: .35rem .9rem;
            border-radius: 6px;
            font-size: .8rem;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s;
            border: none;
            cursor: pointer;
        }

        .btn-edit:hover { background: #4338ca; }

        .btn-reset {
            display: inline-block;
            background: #dc2626;
            color: #fff;
            padding: .35rem .9rem;
            border-radius: 6px;
            font-size: .8rem;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s;
            border: none;
            cursor: pointer;
        }

        .btn-reset:hover { background: #b91c1c; }

        /* No users row */
        .no-data {
            text-align: center;
            color: #9ca3af;
            padding: 2rem;
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav>
    <div class="brand">
        Jeannhella's Cafe <span>Admin</span>
    </div>
    <div class="nav-right">
        <p>Logged in as <strong><?= $admin_username ?></strong></p>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</nav>

<!-- Main Content -->
<main>
    <div class="page-header">
        <h1>Admin Dashboard</h1>
        <p>View system overview and manage staff for Jeannhella's Cafe.</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($_GET['success'])): ?>
        <div style="background: #d1fae5; color: #065f46; padding: .85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; border-left: 4px solid #10b981;">
            <?= htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div style="background: #fee2e2; color: #991b1b; padding: .85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; border-left: 4px solid #dc2626;">
            <?= htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-card">
            <div class="label">Staff Members</div>
            <div class="value"><?= $staff_count ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Customers</div>
            <div class="value"><?= $user_count ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Products</div>
            <div class="value"><?= $product_count ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Pending Orders</div>
            <div class="value"><?= $pending_orders ?></div>
        </div>
    </div>

    <div class="stats" style="margin-bottom: 2rem; gap: 1rem;">
        <div class="stat-card" style="grid-column: span 4; background: #fff;">
            <div class="label">Quick Actions</div>
            <div class="value" style="font-size: 1rem; font-weight: 500; color: #4b5563;">
                <a href="add_staff.php" style="text-decoration:none;color:#4f46e5;">Add Staff</a> ·
                <a href="products.php" style="text-decoration:none;color:#4f46e5;">View Products</a> ·
                <a href="staff_orders.php" style="text-decoration:none;color:#4f46e5;">View Orders</a>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="table-card">
        <div class="table-card-header">
            <h2>All Registered Users</h2>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Date Registered</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7" class="no-data">No users found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['fullname'],  ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['email'],     ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['username'],  ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="badge badge-<?= htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['date_registered'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_user.php?id=<?= (int)$row['id'] ?>" class="btn-edit">Edit</a>
                                <button class="btn-reset" onclick="resetPassword(<?= (int)$row['id'] ?>, '<?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8') ?>')">Reset Password</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php $conn->close(); ?>

<script>
function resetPassword(userId, username) {
    if (confirm('Are you sure you want to reset the password for user "' + username + '" to the default password (12345)?')) {
        // Create a form and submit it
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'reset_password_handler.php';
        
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'user_id';
        input.value = userId;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

</body>
</html>
