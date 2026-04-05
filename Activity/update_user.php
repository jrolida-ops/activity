<?php
// update_user.php — Processes the admin's edit-user form submission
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

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit;
}

require_once 'db_connect.php';

// ── 1. Collect and sanitise input ───────────────────────────────────────────
$id       = filter_input(INPUT_POST, 'id',       FILTER_VALIDATE_INT);
$fullname = trim($_POST['fullname'] ?? '');
$email    = trim($_POST['email']    ?? '');
$username = trim($_POST['username'] ?? '');
$role     = trim($_POST['role']     ?? '');

// Allowed roles
$allowed_roles = ['user', 'admin'];

// ── 2. Validate ─────────────────────────────────────────────────────────────
$errors = [];

if (!$id || $id < 1) {
    $errors[] = 'Invalid user ID.';
}

if ($fullname === '') { $errors[] = 'Full name is required.'; }
if ($email    === '') { $errors[] = 'Email is required.'; }
if ($username === '') { $errors[] = 'Username is required.'; }

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

if (!in_array($role, $allowed_roles, true)) {
    $errors[] = 'Invalid role selected.';
}

if (!empty($errors)) {
    $query = http_build_query(['id' => (int)$id, 'error' => implode(' ', $errors)]);
    header("Location: edit_user.php?{$query}");
    exit;
}

// ── 3. Check username uniqueness (exclude this user's current row) ──────────
$stmt = $conn->prepare(
    "SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1"
);
$stmt->bind_param("si", $username, $id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $conn->close();
    $query = http_build_query([
        'id'    => $id,
        'error' => "The username '{$username}' is already taken by another account."
    ]);
    header("Location: edit_user.php?{$query}");
    exit;
}
$stmt->close();

// ── 4. Perform the update ───────────────────────────────────────────────────
$stmt = $conn->prepare(
    "UPDATE users
     SET fullname = ?, email = ?, username = ?, role = ?
     WHERE id = ?"
);
$stmt->bind_param("ssssi", $fullname, $email, $username, $role, $id);

if ($stmt->execute()) {
    // If the admin edited their own record, refresh the session values
    if ((int)$_SESSION['user_id'] === $id) {
        $_SESSION['fullname'] = $fullname;
        $_SESSION['username'] = $username;
        $_SESSION['role']     = $role;
    }

    $stmt->close();
    $conn->close();

    // Redirect back to the dashboard with success feedback
    header('Location: admin_dashboard.php');
    exit;
} else {
    $stmt->close();
    $conn->close();

    $query = http_build_query([
        'id'    => $id,
        'error' => 'A database error occurred. Please try again.'
    ]);
    header("Location: edit_user.php?{$query}");
    exit;
}
