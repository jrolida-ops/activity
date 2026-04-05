<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Information</h1>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>MySQL Extension: " . (extension_loaded('mysqli') ? 'Loaded' : 'Not Loaded') . "</p>";

require_once 'db_connect.php';
echo "<p>Database Connection: " . ($conn->connect_error ? 'FAILED: ' . $conn->connect_error : 'SUCCESS') . "</p>";

if (!$conn->connect_error) {
    $result = $conn->query("SHOW TABLES");
    echo "<p>Tables: ";
    while ($row = $result->fetch_array()) {
        echo $row[0] . ", ";
    }
    echo "</p>";

    $result = $conn->query("SELECT COUNT(*) as count FROM products");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "<p>Products count: " . $row['count'] . "</p>";
    } else {
        echo "<p>Query failed: " . $conn->error . "</p>";
    }
}

$conn->close();
?>