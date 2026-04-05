<?php
// reset_password.php — User-initiated password reset after login
session_start();

// ── Access Control ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

// Only users with force_password_reset = true should access this directly
require_once 'db_connect.php';

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, force_password_reset FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: login.html');
    exit;
}

// If not forced to reset, redirect to appropriate page
if (!$user['force_password_reset'] && isset($_SESSION['role'])) {
    $redirect = ($_SESSION['role'] === 'admin') ? 'admin_dashboard.php' : 'coffee_menu.html';
    header("Location: {$redirect}");
    exit;
}

$conn->close();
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
            background: #f0f2f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .card {
            background: #ffffff;
            width: 100%;
            max-width: 450px;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.10);
            padding: 2.5rem 2rem;
        }

        .card-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .card-header h1 {
            font-size: 1.6rem;
            color: #1e1b4b;
            margin-bottom: .25rem;
        }

        .card-header p {
            font-size: .9rem;
            color: #6b7280;
        }

        .form-group {
            margin-bottom: 1.1rem;
        }

        label {
            display: block;
            font-size: .875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: .35rem;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: .6rem .85rem;
            border: 1.5px solid #d1d5db;
            border-radius: 7px;
            font-size: .95rem;
            color: #111827;
            transition: border-color .2s;
            outline: none;
        }

        input:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, .15);
        }

        input:disabled {
            background: #f3f4f6;
            color: #6b7280;
            cursor: not-allowed;
        }

        .info-box {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            border-radius: 6px;
            padding: .85rem 1rem;
            margin-bottom: 1.5rem;
            font-size: .875rem;
            color: #1e40af;
        }

        .btn {
            display: block;
            width: 100%;
            padding: .7rem;
            background: #4f46e5;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
            margin-top: 1.5rem;
        }

        .btn:hover { background: #4338ca; }
        .btn:disabled { background: #6b7280; cursor: not-allowed; }

        /* Error message */
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-radius: 7px;
            padding: .65rem 1rem;
            font-size: .875rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
            border-radius: 7px;
            padding: .65rem 1rem;
            font-size: .875rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .divider {
            height: 1px;
            background: #e5e7eb;
            margin: 1.5rem 0;
        }
    </style>
</head>
<body>

<div class="card">
    <div class="card-header">
        <h1>🔐 Reset Your Password</h1>
        <p>Your password needs to be updated</p>
    </div>

    <div class="info-box">
        ℹ️ Your account was reset by an administrator. You must set a new password to proceed.
    </div>

    <!-- Show error if redirected back with ?error= -->
    <div id="error-box" class="alert-error" style="display:none;"></div>
    <div id="success-box" class="alert-success" style="display:none;"></div>

    <form action="password_reset_handler.php" method="POST" id="resetForm" novalidate>

        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   placeholder="Your username" required disabled
                   value="<?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-group">
            <label for="default_password">Default Password</label>
            <input type="text" id="default_password" name="default_password"
                   placeholder="••••••••" required disabled value="12345">
        </div>

        <div class="divider"></div>

        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password"
                   placeholder="Enter your new password" required autocomplete="new-password">
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Confirm your new password" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn" id="submitBtn">Update Password</button>
    </form>

    <p style="text-align: center; margin-top: 1.5rem; font-size: .875rem; color: #6b7280;">
        <a href="logout.php" style="color: #4f46e5; text-decoration: none; font-weight: 600;">Logout</a>
    </p>
</div>

<script>
    // Display error message from URL query string
    const params = new URLSearchParams(window.location.search);
    const err    = params.get('error');
    const success = params.get('success');
    
    if (err) {
        const box = document.getElementById('error-box');
        box.textContent = decodeURIComponent(err);
        box.style.display = 'block';
    }

    if (success) {
        const box = document.getElementById('success-box');
        box.textContent = decodeURIComponent(success);
        box.style.display = 'block';
    }

    // Password match validation on submit
    document.getElementById('resetForm').addEventListener('submit', function (e) {
        const newPw  = document.getElementById('new_password').value;
        const confirmPw = document.getElementById('confirm_password').value;
        
        if (newPw === '') {
            e.preventDefault();
            alert('New password is required.');
            return;
        }

        if (newPw.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long.');
            return;
        }

        if (newPw !== confirmPw) {
            e.preventDefault();
            alert('Passwords do not match. Please try again.');
            return;
        }

        // Disable submit button to prevent double submission
        document.getElementById('submitBtn').disabled = true;
    });
</script>

</body>
</html>
