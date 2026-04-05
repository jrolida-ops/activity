<?php
// menu.php — User home page (requires 'user' role)
session_start();

// ── Access Control ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    // Not logged in
    header('Location: login.html');
    exit;
}

if ($_SESSION['role'] === 'admin') {
    // Admins should be on the dashboard, not the user menu
    header('Location: admin_dashboard.php');
    exit;
}

$username = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
$fullname = htmlspecialchars($_SESSION['fullname'],  ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu — Web System</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }

        /* ── Top Navigation Bar ── */
        nav {
            background: #4f46e5;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .85rem 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.15);
        }

        nav .brand {
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: .02em;
        }

        nav .nav-right {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: .9rem;
        }

        nav .nav-right span { opacity: .9; }

        nav .logout-btn {
            background: rgba(255,255,255,.2);
            color: #fff;
            border: 1px solid rgba(255,255,255,.4);
            border-radius: 6px;
            padding: .35rem .85rem;
            font-size: .875rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background .2s;
        }

        nav .logout-btn:hover { background: rgba(255,255,255,.35); }

        /* ── Main Content ── */
        main {
            max-width: 700px;
            margin: 3rem auto;
            padding: 0 1.5rem;
        }

        .welcome-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,.08);
            padding: 2.5rem 2rem;
            text-align: center;
        }

        .avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #e0e7ff;
            color: #4f46e5;
            font-size: 2rem;
            font-weight: 700;
            line-height: 72px;
            margin: 0 auto 1.25rem;
        }

        .welcome-card h1 {
            font-size: 1.5rem;
            color: #1e1b4b;
            margin-bottom: .5rem;
        }

        .welcome-card p {
            color: #6b7280;
            font-size: .95rem;
            margin-bottom: 1.5rem;
        }

        .badge {
            display: inline-block;
            background: #d1fae5;
            color: #065f46;
            font-size: .8rem;
            font-weight: 600;
            padding: .25rem .75rem;
            border-radius: 999px;
            margin-bottom: 1.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .75rem;
            text-align: left;
            margin-bottom: 2rem;
        }

        .info-item {
            background: #f9fafb;
            border-radius: 8px;
            padding: .75rem 1rem;
        }

        .info-item .label {
            font-size: .75rem;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: .2rem;
        }

        .info-item .value {
            font-size: .95rem;
            color: #111827;
            font-weight: 600;
        }

        .logout-full {
            display: inline-block;
            background: #ef4444;
            color: #fff;
            padding: .65rem 2rem;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            transition: background .2s;
        }

        .logout-full:hover { background: #dc2626; }
    </style>
</head>
<body>

<!-- Navigation -->
<nav>
    <span class="brand">Web System</span>
    <div class="nav-right">
        <span>Hello, <strong><?= $username ?></strong></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</nav>

<!-- Main Content -->
<main>
    <div class="welcome-card">
        <!-- Avatar with first letter of full name -->
        <div class="avatar"><?= strtoupper(mb_substr($_SESSION['fullname'], 0, 1)) ?></div>

        <h1>Welcome, <?= $fullname ?>!</h1>
        <p>You are successfully logged in to the Web System.</p>

        <span class="badge">✔ Authenticated as User</span>

        <div class="info-grid">
            <div class="info-item">
                <div class="label">Username</div>
                <div class="value"><?= $username ?></div>
            </div>
            <div class="info-item">
                <div class="label">Role</div>
                <div class="value">User</div>
            </div>
        </div>

        <a href="logout.php" class="logout-full">Logout</a>
    </div>
</main>

</body>
</html>
