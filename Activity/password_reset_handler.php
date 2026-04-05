<?php
// password_reset_handler.php — Handles user-initiated password reset
session_start();

// ── Access Control ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

require_once 'db_connect.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: reset_password.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ── 1. Collect input ────────────────────────────────────────────────────────
$new_password     = $_POST['new_password']     ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// ── 2. Validate input ───────────────────────────────────────────────────────
if ($new_password === '' || $confirm_password === '') {
    header('Location: reset_password.php?error=' . urlencode('All fields are required.'));
    exit;
}

if ($new_password !== $confirm_password) {
    header('Location: reset_password.php?error=' . urlencode('Passwords do not match.'));
    exit;
}

if (strlen($new_password) < 6) {
    header('Location: reset_password.php?error=' . urlencode('Password must be at least 6 characters long.'));
    exit;
}

// ── 3. Get current user info ────────────────────────────────────────────────
$stmt = $conn->prepare("SELECT role, force_password_reset FROM users WHERE id = ?");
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

// ── 4. Hash and update password ─────────────────────────────────────────────
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

$update_stmt = $conn->prepare(
    "UPDATE users SET password = ?, force_password_reset = FALSE WHERE id = ?"
);
$update_stmt->bind_param("si", $hashed_password, $user_id);

if ($update_stmt->execute()) {
    $update_stmt->close();
    $conn->close();

    // ── 5. Redirect directly to coffee menu ──────────────────────────────────
    header('Location: coffee_menu.html');
    exit;
} else {
    $update_stmt->close();
    $conn->close();
    header('Location: reset_password.php?error=' . urlencode('Failed to update password. Please try again.'));
    exit;
}
?>
