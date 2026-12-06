<?php
require_once 'inc/config.php';

if (isset($_GET['id'])) {
    $product_id = $_GET['id'];

    // Fetch the product details from the database
    $stmt = $mysql->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if the product exists
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        // Add stock status
        $product['stock_status'] = $product['quantity'] > 0 ? 'In Stock' : 'Out of Stock';
        $product['stock_quantity'] = $product['quantity'];
        
        echo json_encode($product); // Return as JSON
    } else {
        echo json_encode(['error' => 'Product not found']);
    }
}
?>
