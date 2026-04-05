<?php
// reset_password_form.php — Force password reset for users with default password
session_start();

// ── Access Control ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

// Admins should not be here
if ($_SESSION['role'] === 'admin') {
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
    <title>Reset Password — Web System</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .reset-container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,.3);
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 420px;
        }

        .header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .header .icon {
            width: 64px;
            height: 64px;
            background: #fee2e2;
            color: #dc2626;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1rem;
        }

        .header h1 {
            font-size: 1.5rem;
            color: #1e1b4b;
            margin-bottom: .5rem;
        }

        .header p {
            color: #6b7280;
            font-size: .9rem;
            line-height: 1.5;
        }

        .info-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .info-box p {
            font-size: .85rem;
            color: #075985;
            margin-bottom: .25rem;
        }

        .info-box .value {
            font-weight: 600;
            font-size: .9rem;
            color: #0c4a6e;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        label {
            display: block;
            font-size: .875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: .4rem;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: .75rem;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            font-size: .95rem;
            transition: border .2s, box-shadow .2s;
            background: #f9fafb;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, .1);
            background: #fff;
        }

        input[type="text"]:disabled {
            background: #e5e7eb;
            cursor: not-allowed;
            color: #6b7280;
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: .85rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform .2s, box-shadow .2s;
            margin-top: .5rem;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, .4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .error-msg {
            background: #fee2e2;
            color: #991b1b;
            padding: .75rem 1rem;
            border-radius: 8px;
            font-size: .875rem;
            margin-bottom: 1.25rem;
            border-left: 4px solid #dc2626;
        }

        .requirement-list {
            font-size: .8rem;
            color: #6b7280;
            margin-top: .4rem;
            padding-left: 1.25rem;
        }

        .requirement-list li {
            margin-bottom: .15rem;
        }
    </style>
</head>
<body>

<div class="reset-container">
    <div class="header">
        <div class="icon">🔒</div>
        <h1>Reset Your Password</h1>
        <p>Your password has been reset by an administrator. Please create a new password to continue.</p>
    </div>

    <div class="info-box">
        <p>Username:</p>
        <p class="value"><?= $username ?></p>
        <p style="margin-top: .75rem;">Current Password (Default):</p>
        <p class="value">12345</p>
    </div>

    <?php if (isset($_GET['error'])): ?>
        <div class="error-msg">
            <?= htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="process_password_reset.php">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= $username ?>" disabled>
            <input type="hidden" name="username" value="<?= $username ?>">
        </div>

        <div class="form-group">
            <label for="default_password">Default Password</label>
            <input type="password" id="default_password" name="default_password" required placeholder="Enter 12345">
        </div>

        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" required placeholder="Enter new password">
            <ul class="requirement-list">
                <li>At least 6 characters long</li>
                <li>Should be different from the default password</li>
            </ul>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm new password">
        </div>

        <button type="submit" class="btn-submit">Reset Password & Continue</button>
    </form>
</div>

</body>
</html>
