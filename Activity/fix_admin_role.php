<?php
// fix_admin_role.php — Updates the admin user's role to 'admin'
require_once 'db_connect.php';

// Update the admin user's role
$stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE username = 'admin'");
$stmt->execute();

$affected = $stmt->affected_rows;

echo "<!DOCTYPE html><html><head><title>Fix Admin Role</title></head><body>";
echo "<h2>Admin Role Fix</h2>";

if ($affected > 0) {
    echo "<p style='color:green;'>✅ Successfully updated admin user role to 'admin'</p>";
    echo "<p>Affected rows: {$affected}</p>";
} else {
    echo "<p style='color:orange;'>⚠️ No rows updated (admin user might not exist or already has correct role)</p>";
}

// Verify the update
$verify = $conn->query("SELECT username, role FROM users WHERE username = 'admin'");
if ($row = $verify->fetch_assoc()) {
    echo "<h3>Current admin user data:</h3>";
    echo "<ul>";
    echo "<li>Username: " . htmlspecialchars($row['username']) . "</li>";
    echo "<li>Role: '" . htmlspecialchars($row['role']) . "'</li>";
    echo "</ul>";
} else {
    echo "<p style='color:red;'>❌ Admin user not found in database</p>";
}

$stmt->close();
$conn->close();

echo "<hr>";
echo "<p><a href='login.html'>→ Go to Login</a></p>";
echo "</body></html>";
?>
