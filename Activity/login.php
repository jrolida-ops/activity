<?php
// login.php — Authenticates the user and starts a session
session_start();

require_once __DIR__ . '/db_connect.php';

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } elseif ($_SESSION['role'] === 'staff') {
        header('Location: staff_orders.php');
    } else {
        header('Location: coffee_menu.php');
    }
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

// ── 1. Collect and trim input ───────────────────────────────────────────────
$username = trim($_POST['username'] ?? '');
$password = $_POST['password']      ?? '';
$user_type = trim($_POST['user_type'] ?? '');

// ── 2. Basic validation ─────────────────────────────────────────────────────
if ($username === '' || $password === '') {
    header('Location: login.html?error=' . urlencode('Username and password are required.'));
    exit;
}

if ($user_type === '') {
    header('Location: login.html?error=' . urlencode('Please select a user type.'));
    exit;
}

$valid_user_types = ['customer', 'staff', 'admin'];
if (!in_array($user_type, $valid_user_types)) {
    header('Location: login.html?error=' . urlencode('Invalid user type selected.'));
    exit;
}

// ── 2. Basic validation ─────────────────────────────────────────────────────
if ($username === '' || $password === '') {
    header('Location: login.html?error=' . urlencode('Username and password are required.'));
    exit;
}

// ── 3. Look up user by username ─────────────────────────────────────────────
$stmt = $conn->prepare(
    "SELECT id, fullname, username, password, role, force_password_reset FROM users WHERE username = ? LIMIT 1"
);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // User not found — return generic error to avoid user enumeration
    $stmt->close();
    $conn->close();
    header('Location: login.html?error=' . urlencode('Invalid username or password.'));
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// ── 4. Verify password ──────────────────────────────────────────────────────
if (!password_verify($password, $user['password'])) {
    header('Location: login.html?error=' . urlencode('Invalid username or password.'));
    exit;
}

// ── 5. Verify user type matches role ────────────────────────────────────────
if ($user['role'] !== $user_type) {
    header('Location: login.html?error=' . urlencode('Access denied. Please select the correct login type for your account.'));
    exit;
}

// ── 6. Regenerate session ID to prevent session fixation ───────────────────
session_regenerate_id(true);

// ── 7. Store user data in session ───────────────────────────────────────────
$_SESSION['user_id']  = $user['id'];
$_SESSION['fullname'] = $user['fullname'];
$_SESSION['username'] = $user['username'];
$_SESSION['role']     = $user['role'];

// ── 8. Check if user must reset password ────────────────────────────────────
if (!empty($user['force_password_reset'])) {
    header('Location: reset_password.php');
    exit;
}

// ── 9. Redirect based on role ───────────────────────────────────────────────
if ($user['role'] === 'admin') {
    header('Location: admin_dashboard.php');
} elseif ($user['role'] === 'staff') {
    header('Location: staff_orders.php');
} else {
    header('Location: coffee_menu.php');
}
exit;
