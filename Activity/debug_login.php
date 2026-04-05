<?php
// debug_login.php — Debugging version of login
session_start();

require_once 'db_connect.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

// ── 1. Collect and trim input ───────────────────────────────────────────────
$username = trim($_POST['username'] ?? '');
$password = $_POST['password']      ?? '';

echo "<!DOCTYPE html><html><head><title>Debug Login</title></head><body>";
echo "<h2>Login Debug Info</h2>";
echo "<p><strong>Username entered:</strong> " . htmlspecialchars($username) . "</p>";

// ── 2. Basic validation ─────────────────────────────────────────────────────
if ($username === '' || $password === '') {
    echo "<p style='color:red;'>Error: Username and password are required.</p>";
    echo "</body></html>";
    exit;
}

// ── 3. Look up user by username ─────────────────────────────────────────────
$stmt = $conn->prepare(
    "SELECT id, fullname, username, password, role FROM users WHERE username = ? LIMIT 1"
);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color:red;'>Error: User not found</p>";
    $stmt->close();
    $conn->close();
    echo "</body></html>";
    exit;
}

$user = $result->fetch_assoc();
echo "<p><strong>User found in database:</strong></p>";
echo "<ul>";
echo "<li>ID: " . $user['id'] . "</li>";
echo "<li>Username: " . htmlspecialchars($user['username']) . "</li>";
echo "<li>Fullname: " . htmlspecialchars($user['fullname']) . "</li>";
echo "<li>Role: '" . htmlspecialchars($user['role']) . "'</li>";
echo "<li>Role length: " . strlen($user['role']) . "</li>";
echo "<li>Role === 'admin': " . ($user['role'] === 'admin' ? 'TRUE' : 'FALSE') . "</li>";
echo "</ul>";

$stmt->close();
$conn->close();

// ── 4. Verify password ──────────────────────────────────────────────────────
if (!password_verify($password, $user['password'])) {
    echo "<p style='color:red;'>Error: Invalid password</p>";
    echo "</body></html>";
    exit;
}

echo "<p style='color:green;'><strong>Password verified successfully</strong></p>";

// ── 5. Store user data in session ───────────────────────────────────────────
session_regenerate_id(true);
$_SESSION['user_id']  = $user['id'];
$_SESSION['fullname'] = $user['fullname'];
$_SESSION['username'] = $user['username'];
$_SESSION['role']     = $user['role'];

echo "<p><strong>Session data stored:</strong></p>";
echo "<ul>";
echo "<li>user_id: " . $_SESSION['user_id'] . "</li>";
echo "<li>fullname: " . htmlspecialchars($_SESSION['fullname']) . "</li>";
echo "<li>username: " . htmlspecialchars($_SESSION['username']) . "</li>";
echo "<li>role: '" . htmlspecialchars($_SESSION['role']) . "'</li>";
echo "</ul>";

// ── 6. Determine redirect ───────────────────────────────────────────────────
if ($user['role'] === 'admin') {
    $redirect = 'admin_dashboard.php';
    echo "<p style='color:blue;'><strong>Should redirect to: admin_dashboard.php</strong></p>";
} else {
    $redirect = 'coffee_menu.html';
    echo "<p style='color:blue;'><strong>Should redirect to: coffee_menu.html</strong></p>";
}

echo "<p><a href='{$redirect}'>Click here to continue to {$redirect}</a></p>";

echo "</body></html>";
?>
