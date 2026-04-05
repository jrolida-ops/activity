<?php
require_once 'db_connect.php';
$result = $conn->query("SELECT COUNT(*) as count FROM products");
$row = $result->fetch_assoc();
echo "Products: " . $row['count'];
$conn->close();
?>