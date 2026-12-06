<?php
require_once '../inc/config.php';
require_once '../inc/session_security.php';
initSecureSession();

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

if (!isset($_POST['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID not provided']);
    exit;
}

$order_id = intval($_POST['order_id']);
$user_id = $_SESSION['id'];

// Check if the order belongs to the user and is in 'Pending' or 'Processing' status
$sql = "SELECT * FROM orders WHERE id = ? AND user_id = ? AND status IN ('Pending', 'Processing')";
$stmt = $mysql->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found, does not belong to you, or cannot be cancelled']);
    exit;
}

// Start transaction
$mysql->begin_transaction();

try {
    // Get order items to restore inventory
    $sql = "SELECT product_id, quantity FROM order_items WHERE order_id = ?";
    $stmt = $mysql->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Restore inventory
    $update_stmt = $mysql->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
    foreach ($order_items as $item) {
        $update_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
        $update_stmt->execute();
    }
    
    // Delete order items
    $sql = "DELETE FROM order_items WHERE order_id = ?";
    $stmt = $mysql->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    // Delete the order
    $sql = "DELETE FROM orders WHERE id = ?";
    $stmt = $mysql->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    // Commit transaction
    $mysql->commit();
    
    error_log("Order $order_id cancelled successfully by user $user_id");

    echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
} catch (Exception $e) {
    // Rollback transaction on error
    $mysql->rollback();
    error_log("Failed to cancel order $order_id: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to cancel order. Please try again.']);
}

$stmt->close();
$mysql->close();
?>

