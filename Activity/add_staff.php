<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}

require_once 'db_connect.php';

$fullname = '';
$email = '';
$username = '';
$password = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullname === '' || $email === '' || $username === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    }

    if ($error === '') {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Username already exists. Choose another.';
        }
        $stmt->close();
    }

    if ($error === '') {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'staff';
        $stmt = $conn->prepare(
            "INSERT INTO users (fullname, email, username, password, role)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sssss', $fullname, $email, $username, $hashed_password, $role);
        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            header('Location: admin_dashboard.php');
            exit;
        }
        $error = 'Could not create staff account. Please try again.';
        $stmt->close();
    }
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
    <title>Add Staff — Admin</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #f8fafc; color: #111827; }
        .page { max-width: 680px; margin: 2.5rem auto; padding: 0 1.5rem; }
        .card { background: #fff; border-radius: 22px; padding: 2rem; box-shadow: 0 18px 40px rgba(15,23,42,.08); }
        h1 { margin-bottom: 1rem; font-size: 2rem; }
        p { margin-bottom: 1.5rem; color: #475569; }
        label { display: block; margin-bottom: .5rem; font-weight: 600; color: #334155; }
        input { width: 100%; padding: 1rem; border: 1px solid #cbd5e1; border-radius: 12px; margin-bottom: 1rem; font-size: 1rem; }
        .btn-row { display: flex; gap: 1rem; flex-wrap: wrap; }
        .btn { background: #4f46e5; color: #fff; padding: .95rem 1.3rem; border-radius: 12px; text-decoration: none; border: none; cursor: pointer; font-weight: 700; }
        .btn.secondary { background: #334155; }
        .alert { margin-bottom: 1rem; padding: 1rem 1.25rem; border-radius: 12px; background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
<div class="page">
    <div class="card">
        <h1>Add New Staff</h1>
        <p>Create a staff account that can process customer orders.</p>
        <?php if ($error): ?>
            <div class="alert"><?= esc($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <label for="fullname">Full Name</label>
            <input type="text" id="fullname" name="fullname" value="<?= esc($fullname) ?>" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= esc($email) ?>" required>

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= esc($username) ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <div class="btn-row">
                <button type="submit" class="btn">Create Staff</button>
                <a href="admin_dashboard.php" class="btn secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
