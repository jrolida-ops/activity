<?php
// Simple test version without sessions
require_once 'db_connect.php';

echo "<h1>Jeannhella's Cafe - Test</h1>";

// Fetch all products from database
$result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
$products = [];
if ($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    echo "<p>Found " . count($products) . " products</p>";
} else {
    echo "<p>Error: " . $conn->error . "</p>";
}

$conn->close();

echo "<h2>Products:</h2>";
foreach ($products as $product) {
    echo "<p>" . htmlspecialchars($product['name']) . " - ₱" . number_format($product['price'], 2) . "</p>";
}
?>