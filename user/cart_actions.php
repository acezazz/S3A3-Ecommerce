<?php
require_once '../inc/config.php';

if (!isset($_SESSION['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['id'];
$action = $_POST['action'] ?? '';
$cart_item_id = $_POST['cart_item_id'] ?? null;

// Helper: get cart items and total
function get_cart_data($mysql, $user_id) {
    $cart_items_result = $mysql->query("SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.image, p.quantity AS stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = $user_id");
    $cart_items = $cart_items_result->fetch_all(MYSQLI_ASSOC);
    $cart_total = array_reduce($cart_items, function($carry, $item) {
        return $carry + ($item['price'] * $item['quantity']);
    }, 0);
    $cart_count = array_reduce($cart_items, function($carry, $item) {
        return $carry + $item['quantity'];
    }, 0);
    return [$cart_items, $cart_total, $cart_count];
}

$response = ['status' => 'error', 'message' => 'Invalid action'];

if ($action === 'increase' && $cart_item_id) {
    // Get current quantity and stock
    $stmt = $mysql->prepare("SELECT c.quantity, p.quantity AS stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ? AND c.user_id = ?");
    $stmt->bind_param("ii", $cart_item_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    if ($item && $item['quantity'] < $item['stock']) {
        $stmt = $mysql->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cart_item_id, $user_id);
        if ($stmt->execute()) {
            $response = ['status' => 'success', 'message' => 'Quantity increased'];
        } else {
            $response = ['status' => 'error', 'message' => 'Failed to update quantity'];
        }
    } else {
        $response = ['status' => 'error', 'message' => 'Cannot increase quantity - stock limit reached'];
    }
} elseif ($action === 'decrease' && $cart_item_id) {
    // Get current quantity
    $stmt = $mysql->prepare("SELECT quantity FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_item_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    if ($item && $item['quantity'] > 1) {
        $stmt = $mysql->prepare("UPDATE cart SET quantity = quantity - 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cart_item_id, $user_id);
        if ($stmt->execute()) {
            $response = ['status' => 'success', 'message' => 'Quantity decreased'];
        } else {
            $response = ['status' => 'error', 'message' => 'Failed to update quantity'];
        }
    } else {
        $response = ['status' => 'error', 'message' => 'Cannot decrease quantity below 1'];
    }
} elseif ($action === 'remove' && $cart_item_id) {
    $stmt = $mysql->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_item_id, $user_id);
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Item removed from cart'];
    } else {
        $response = ['status' => 'error', 'message' => 'Failed to remove item'];
    }
} elseif ($action === 'remove_all') {
    $stmt = $mysql->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Cart cleared'];
    } else {
        $response = ['status' => 'error', 'message' => 'Failed to clear cart'];
    }
}

// Get updated cart data
list($cart_items, $cart_total, $cart_count) = get_cart_data($mysql, $user_id);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'status' => $response['status'],
    'message' => $response['message'],
    'cart_html' => generate_cart_html($cart_items, $cart_total, $cart_count),
    'cart_count' => $cart_count,
    'cart_total' => $cart_total
]);

function generate_cart_html($cart_items, $cart_total, $cart_count) {
    ob_start();
    ?>
    <div class="cart-items" id="cartItemsContainer">
        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-basket"></i>
                <p>Your cart is empty</p>
            </div>
        <?php else: ?>
            <?php foreach($cart_items as $item): ?>
                <div class="cart-item" data-cart-item-id="<?php echo $item['id']; ?>" data-product-id="<?php echo $item['product_id']; ?>">
                    <img src="../img/Products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="cart-item-image">
                    <div class="cart-item-details">
                        <div class="cart-item-name"><?php echo $item['name']; ?></div>
                        <div class="cart-item-price">₱<?php echo number_format($item['price'], 2); ?></div>
                        <div class="cart-item-quantity">
                            <button type="button" class="cart-qty-btn minus">-</button>
                            <span class="cart-qty-value"><?php echo $item['quantity']; ?></span>
                            <button type="button" class="cart-qty-btn plus">+</button>
                        </div>
                    </div>
                    <button type="button" class="cart-item-remove" title="Remove Item">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="cart-total" id="cartTotal">
        Total: ₱<?php echo number_format($cart_total, 2); ?>
    </div>
    <?php
    return ob_get_clean();
}
?> 