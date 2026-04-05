<?php
// register.php — Handles new user registration
require_once 'db_connect.php';

// ── Helper: render a styled response page ──────────────────────────────────
function render_page(string $title, string $heading, string $body_html): void
{
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{$title} — Web System</title>
        <style>
            *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: system-ui, sans-serif; background: #f0f2f5;
                   min-height: 100vh; display: flex; align-items: center;
                   justify-content: center; padding: 1.5rem; }
            .card { background: #fff; max-width: 440px; width: 100%;
                    border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,.10);
                    padding: 2.5rem 2rem; text-align: center; }
            h2   { color: #1e1b4b; margin-bottom: 1rem; }
            p    { color: #374151; line-height: 1.6; margin-bottom: .75rem; }
            .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7;
                             border-radius: 7px; padding: .75rem 1rem; margin-bottom: 1rem; }
            .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;
                             border-radius: 7px; padding: .75rem 1rem; margin-bottom: 1rem; }
            a { color: #4f46e5; font-weight: 600; text-decoration: none; }
            a:hover { text-decoration: underline; }
        </style>
    </head>
    <body>
    <div class="card">
        <h2>{$heading}</h2>
        {$body_html}
    </div>
    </body>
    </html>
    HTML;
}

// ── Only accept POST requests ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: signup.html');
    exit;
}

// ── 1. Collect and trim input ───────────────────────────────────────────────
$fullname         = trim($_POST['fullname']         ?? '');
$email            = trim($_POST['email']            ?? '');
$username         = trim($_POST['username']         ?? '');
$password         = $_POST['password']              ?? '';
$confirm_password = $_POST['confirm_password']      ?? '';

// ── 2. Server-side validation ───────────────────────────────────────────────
$errors = [];

if ($fullname === '' || $email === '' || $username === '' ||
    $password === '' || $confirm_password === '') {
    $errors[] = 'All fields are required.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

if ($password !== $confirm_password) {
    $errors[] = 'Passwords do not match.';
}

if (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters long.';
}

if (!empty($errors)) {
    $error_list = '<ul style="text-align:left;padding-left:1.25rem;">'
        . implode('', array_map(fn($e) => "<li>{$e}</li>", $errors))
        . '</ul>';
    render_page(
        'Registration Error',
        '❌ Registration Failed',
        '<div class="alert-error">' . $error_list . '</div>'
        . '<p><a href="signup.html">← Back to Sign Up</a></p>'
    );
    exit;
}

// ── 3. Check if username already exists ────────────────────────────────────
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    render_page(
        'Registration Error',
        '❌ Username Taken',
        '<div class="alert-error"><p>The username <strong>'
            . htmlspecialchars($username, ENT_QUOTES, 'UTF-8')
            . '</strong> is already in use. Please choose another.</p></div>'
            . '<p><a href="signup.html">← Back to Sign Up</a></p>'
    );
    exit;
}
$stmt->close();

// ── 4. Hash the password ────────────────────────────────────────────────────
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// ── 5. Insert the new user ──────────────────────────────────────────────────
$role = 'user'; // New registrations are always 'user'

$stmt = $conn->prepare(
    "INSERT INTO users (fullname, email, username, password, role)
     VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param("sssss", $fullname, $email, $username, $hashed_password, $role);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();

    render_page(
        'Registration Successful',
        '✅ Registration Successful!',
        '<div class="alert-success">'
            . '<p>Welcome, <strong>' . htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') . '</strong>!</p>'
            . '<p>Your account has been created successfully.</p>'
            . '</div>'
            . '<p><a href="login.html">→ Proceed to Login</a></p>'
    );
} else {
    $stmt->close();
    $conn->close();

    render_page(
        'Registration Error',
        '❌ Server Error',
        '<div class="alert-error"><p>An unexpected error occurred. Please try again later.</p></div>'
            . '<p><a href="signup.html">← Back to Sign Up</a></p>'
    );
}
