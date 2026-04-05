<?php
// process_password_reset.php — Process user's new password after reset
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

require_once 'db_connect.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: reset_password_form.php');
    exit;
}

// ── Collect and trim input ───────────────────────────────────────────────────
$default_password = $_POST['default_password']  ?? '';
$new_password     = $_POST['new_password']      ?? '';
$confirm_password = $_POST['confirm_password']  ?? '';
$user_id          = $_SESSION['user_id'];

// ── Validation ──────────────────────────────────────────────────────────────
$errors = [];

if ($default_password === '' || $new_password === '' || $confirm_password === '') {
    $errors[] = 'All fields are required.';
}

if ($default_password !== '12345') {
    $errors[] = 'Invalid default password.';
}

if (strlen($new_password) < 6) {
    $errors[] = 'New password must be at least 6 characters long.';
}

if ($new_password !== $confirm_password) {
    $errors[] = 'New password and confirmation do not match.';
}

if ($new_password === '12345') {
    $errors[] = 'New password must be different from the default password.';
}

// If there are errors, redirect back
if (!empty($errors)) {
    $error_msg = implode(' ', $errors);
    header('Location: reset_password_form.php?error=' . urlencode($error_msg));
    exit;
}

// ── Verify current password is indeed the default password ─────────────────
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header('Location: reset_password_form.php?error=' . urlencode('User not found.'));
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify the current password is the default password
if (!password_verify('12345', $user['password'])) {
    $conn->close();
    header('Location: reset_password_form.php?error=' . urlencode('Your current password is not the default password.'));
    exit;
}

// ── Update password ─────────────────────────────────────────────────────────
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

$update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$update_stmt->bind_param("si", $hashed_password, $user_id);

if ($update_stmt->execute()) {
    $update_stmt->close();
    $conn->close();
    
    // Password updated successfully, redirect to user menu (cafe page)
    header('Location: menu.php?success=' . urlencode('Password reset successfully! Welcome to the cafe.'));
    exit;
} else {
    $update_stmt->close();
    $conn->close();
    header('Location: reset_password_form.php?error=' . urlencode('Failed to update password. Please try again.'));
    exit;
}
?>
