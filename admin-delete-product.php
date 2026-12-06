<?php
require('db_connect.php');
session_start();

if (!isset($_SESSION['admin_user'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if (isset($_POST['delete_product']) && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    
    // Check if product is referenced in pending orders
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM order_items oi 
                           JOIN orders o ON oi.order_id = o.id 
                           WHERE oi.product_id = ? AND o.status IN ('Pending', 'Processing')");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();

    if ($cnt > 0) {
        // Product is in pending/processing orders
        echo json_encode(['success' => false, 'error' => 'Cannot delete product: it is part of pending or processing orders.']);
    } else {
        // Get product info to delete image file
        $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        
        // Delete the product
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            // Delete image file if it exists
            if ($product && $product['image'] && file_exists('img/Products/' . $product['image'])) {
                unlink('img/Products/' . $product['image']);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to delete product. Please try again.']);
        }
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}

$conn->close();
?> 