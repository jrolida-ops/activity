<?php
// reset_password_handler.php — Admin action to reset a user's password to default
session_start();

// ── Access Control ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.html');
    exit;
}

require_once 'db_connect.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit;
}

// ── Collect input ───────────────────────────────────────────────────────────
$user_id = (int)($_POST['user_id'] ?? 0);

if ($user_id <= 0) {
    header('Location: admin_dashboard.php?error=' . urlencode('Invalid user ID.'));
    exit;
}

// ── Check user exists and is not an admin ───────────────────────────────────
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header('Location: admin_dashboard.php?error=' . urlencode('User not found.'));
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Prevent resetting admin passwords
if ($user['role'] === 'admin') {
    $conn->close();
    header('Location: admin_dashboard.php?error=' . urlencode('Cannot reset admin password.'));
    exit;
}

// ── Reset password to default (12345) ───────────────────────────────────────
$default_password = '12345';
$hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

$update_stmt = $conn->prepare("UPDATE users SET password = ?, force_password_reset = TRUE WHERE id = ?");
$update_stmt->bind_param("si", $hashed_password, $user_id);

if ($update_stmt->execute()) {
    $update_stmt->close();
    $conn->close();
    // Destroy admin session and redirect to login page
    session_destroy();
    header('Location: login.html');
    exit;
} else {
    $update_stmt->close();
    $conn->close();
    header('Location: admin_dashboard.php?error=' . urlencode('Failed to reset password.'));
    exit;
}
?>
