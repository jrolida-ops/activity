<?php
require_once 'db_connect.php';
echo 'DB Connection: ' . ($conn->connect_error ? 'FAILED: ' . $conn->connect_error : 'SUCCESS') . PHP_EOL;

$result = $conn->query("SELECT COUNT(*) as count FROM products");
if ($result) {
    $row = $result->fetch_assoc();
    echo 'Products count: ' . $row['count'] . PHP_EOL;
    $result->free();
} else {
    echo 'Query failed: ' . $conn->error . PHP_EOL;
}
$conn->close();
?>