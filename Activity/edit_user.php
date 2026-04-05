<?php
// edit_user.php — Admin form to edit an existing user
session_start();

// ── Access Control ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header('Location: menu.php');
    exit;
}

require_once 'db_connect.php';

// ── Validate ID from query string ───────────────────────────────────────────
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: admin_dashboard.php');
    exit;
}

// ── Fetch user data ─────────────────────────────────────────────────────────
$stmt = $conn->prepare(
    "SELECT id, fullname, email, username, role FROM users WHERE id = ? LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header('Location: admin_dashboard.php');
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Safely escape for HTML output
$u_id       = (int)$user['id'];
$u_fullname = htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8');
$u_email    = htmlspecialchars($user['email'],    ENT_QUOTES, 'UTF-8');
$u_username = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
$u_role     = $user['role'];

// Show inline error/success passed via query string
$error   = htmlspecialchars($_GET['error']   ?? '', ENT_QUOTES, 'UTF-8');
$success = htmlspecialchars($_GET['success'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User #<?= $u_id ?> — Web System</title>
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

        nav .brand { font-size: 1.1rem; font-weight: 700; }
        nav .brand span {
            background: #4f46e5; color: #fff; font-size: .7rem; font-weight: 700;
            padding: .15rem .5rem; border-radius: 999px; margin-left: .5rem;
            text-transform: uppercase; letter-spacing: .06em;
        }

        nav .nav-links { display: flex; gap: 1rem; align-items: center; }

        nav a {
            color: rgba(255,255,255,.8); text-decoration: none;
            font-size: .875rem; transition: color .2s;
        }
        nav a:hover { color: #fff; }

        nav .logout-btn {
            background: rgba(255,255,255,.15);
            color: #fff; border: 1px solid rgba(255,255,255,.3);
            border-radius: 6px; padding: .35rem .85rem;
            font-weight: 600; transition: background .2s;
        }
        nav .logout-btn:hover { background: rgba(255,255,255,.28); }

        /* ── Page ── */
        main {
            max-width: 560px;
            margin: 2.5rem auto;
            padding: 0 1.5rem;
        }

        .breadcrumb {
            font-size: .85rem;
            color: #9ca3af;
            margin-bottom: 1.25rem;
        }

        .breadcrumb a { color: #4f46e5; text-decoration: none; }
        .breadcrumb a:hover { text-decoration: underline; }

        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,.08);
            padding: 2rem 2rem;
        }

        .card h2 {
            font-size: 1.25rem;
            color: #1e1b4b;
            margin-bottom: 1.5rem;
        }

        .form-group { margin-bottom: 1.1rem; }

        label {
            display: block;
            font-size: .875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: .35rem;
        }

        input[type="text"],
        input[type="email"],
        select {
            width: 100%;
            padding: .6rem .85rem;
            border: 1.5px solid #d1d5db;
            border-radius: 7px;
            font-size: .95rem;
            color: #111827;
            transition: border-color .2s;
            outline: none;
            background: #fff;
        }

        input:focus, select:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79,70,229,.15);
        }

        .form-actions {
            display: flex;
            gap: .75rem;
            margin-top: 1.5rem;
        }

        .btn-primary {
            flex: 1;
            padding: .7rem;
            background: #4f46e5;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
        }

        .btn-primary:hover { background: #4338ca; }

        .btn-secondary {
            flex: 1;
            padding: .7rem;
            background: #f3f4f6;
            color: #374151;
            border: 1.5px solid #d1d5db;
            border-radius: 7px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: background .2s;
        }

        .btn-secondary:hover { background: #e5e7eb; }

        .alert {
            border-radius: 7px;
            padding: .7rem 1rem;
            font-size: .875rem;
            margin-bottom: 1.25rem;
        }

        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }

        .user-id-badge {
            display: inline-block;
            background: #ede9fe;
            color: #5b21b6;
            font-size: .75rem;
            font-weight: 700;
            padding: .2rem .65rem;
            border-radius: 999px;
            margin-left: .5rem;
        }
    </style>
</head>
<body>

<nav>
    <div class="brand">Web System <span>Admin</span></div>
    <div class="nav-links">
        <a href="admin_dashboard.php">← Dashboard</a>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</nav>

<main>
    <p class="breadcrumb">
        <a href="admin_dashboard.php">Dashboard</a> /
        Edit User
    </p>

    <div class="card">
        <h2>
            Edit User
            <span class="user-id-badge">ID #<?= $u_id ?></span>
        </h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <form action="update_user.php" method="POST">
            <!-- Hidden field carries the user ID -->
            <input type="hidden" name="id" value="<?= $u_id ?>">

            <div class="form-group">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname"
                       value="<?= $u_fullname ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       value="<?= $u_email ?>" required>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= $u_username ?>" required>
            </div>

            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="user"  <?= $u_role === 'user'  ? 'selected' : '' ?>>User</option>
                    <option value="staff" <?= $u_role === 'staff' ? 'selected' : '' ?>>Staff</option>
                    <option value="admin" <?= $u_role === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <div class="form-actions">
                <a href="admin_dashboard.php" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</main>

</body>
</html>
