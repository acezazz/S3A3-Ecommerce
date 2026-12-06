<?php
require_once '../inc/config.php';
require_once '../inc/session_security.php';
initSecureSession();

// Check if user is logged in, if not, redirect to login page
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['id'];

include('../inc/userheader.php');

// Fetch cart items for this user
$stmt = $mysql->prepare("SELECT c.id, c.product_id, c.quantity, p.name, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cart_items = $result->fetch_all(MYSQLI_ASSOC);

// Calculate total
$total = array_reduce($cart_items, function($carry, $item) {
    return $carry + ($item['price'] * $item['quantity']);
}, 0);

// Fetch user's addresses from the user_addresses table
$stmt = $mysql->prepare("SELECT user_id, new_address FROM user_addresses WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_addresses = $result->fetch_all(MYSQLI_ASSOC);

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['name'], $_POST['payment_method'], $_POST['address_choice'])) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $mysql->begin_transaction();

            // Get the form data
            $name = $_POST['name'];
            $payment_method = $_POST['payment_method'];

            // Determine which address to use
            if ($_POST['address_choice'] === 'existing' && isset($_POST['existing_address'])) {
                $address = $_POST['existing_address'];
            } else {
                $address = $_POST['new_address'] ?? '';
                if (!empty($address)) {
                    // Check if the new address already exists for the user
                    $stmt = $mysql->prepare("SELECT COUNT(*) FROM user_addresses WHERE user_id = ? AND new_address = ?");
                    $stmt->bind_param("is", $user_id, $address);
                    $stmt->execute();
                    $stmt->bind_result($address_exists);
                    $stmt->fetch();
                    $stmt->close();

                    if ($address_exists > 0) {
                        $error = "This address has already been added.";
                    } else {
                        // Insert new address into user_addresses table
                        $stmt = $mysql->prepare("INSERT INTO user_addresses (user_id, new_address, is_primary) VALUES (?, ?, 0)");
                        $stmt->bind_param("is", $user_id, $address);
                        $stmt->execute();
                    }
                }
            }

            // Validate address
            if (empty($address)) {
                $error = "Please provide a valid address.";
            }

            if (!isset($error) || empty($error)) {
                // Check inventory before processing order
                $inventory_error = false;
                $inventory_message = "";
                
                foreach ($cart_items as $item) {
                    $stmt = $mysql->prepare("SELECT quantity FROM products WHERE id = ?");
                    $stmt->bind_param("i", $item['product_id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $product = $result->fetch_assoc();
                    
                    if (!$product || $product['quantity'] < $item['quantity']) {
                        $inventory_error = true;
                        $inventory_message .= "Insufficient stock for " . $item['name'] . ". ";
                        break;
                    }
                }
                
                if ($inventory_error) {
                    $error = $inventory_message;
                } else {
                    // Insert into orders table
                    $stmt = $mysql->prepare("INSERT INTO orders (user_id, total_amount, status, customer_name, payment_method, customer_address) VALUES (?, ?, 'Pending', ?, ?, ?)");
                    $stmt->bind_param("idsss", $user_id, $total, $name, $payment_method, $address);
                    $stmt->execute();
                    $order_id = $mysql->insert_id;

                    // Insert order items and update inventory
                    $stmt = $mysql->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $update_stmt = $mysql->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                    
                    foreach ($cart_items as $item) {
                        // Insert order item
                        $stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                        $stmt->execute();
                        
                        // Update product inventory
                        $update_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
                        $update_stmt->execute();
                    }

                    // Clear the cart
                    $mysql->query("DELETE FROM cart WHERE user_id = $user_id");

                    $mysql->commit();
                    $success = "Order placed successfully!";
                    
                    // Redirect to thank you page
                    header("Location: thank_you.php?order_id=" . $order_id);
                    exit();
                }
            }

        } catch (Exception $e) {
            $mysql->rollback();
            $error = "An error occurred while processing your order. Please try again.";
            error_log("Checkout error: " . $e->getMessage());
        }
    }
}

// Add custom styles for this page
?>
<style>
    body {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        font-family: 'Roboto', sans-serif;
    }
    
    .page-header {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        padding: 2rem 0;
        margin-bottom: 2rem;
        border-radius: 0 0 15px 15px;
    }
    
    .card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }
    
    .form-control, .form-select {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 12px 15px;
        transition: all 0.3s ease;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #28a745;
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }
    
    .btn {
        border-radius: 8px;
        padding: 12px 24px;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }
    
    .order-item {
        border-bottom: 1px solid #dee2e6;
        padding: 0.75rem 0;
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .order-total {
        border-top: 2px solid #28a745;
        padding-top: 1rem;
        margin-top: 1rem;
        font-size: 1.2rem;
        font-weight: bold;
    }
    
    .form-check-label {
        font-weight: 500;
        cursor: pointer;
    }
    
    .form-check-input:checked {
        background-color: #28a745;
        border-color: #28a745;
    }
    
    .section-title {
        color: #2c3e50;
        font-weight: 600;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #e9ecef;
    }
</style>
    <!-- Page Header -->
    <div class="page-header text-center">
        <div class="container">
            <h1 class="display-5 fw-bold mb-2">
                <i class="fas fa-shopping-cart me-3"></i>Checkout
            </h1>
            <p class="lead mb-0">Complete your purchase</p>
        </div>
    </div>

    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Checkout Form -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-user me-2"></i>Billing Information</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" id="checkoutForm">
                            <!-- Customer Name -->
                            <div class="mb-4">
                                <label for="name" class="form-label fw-bold">Full Name</label>
                                <input type="text" id="name" name="name" class="form-control" placeholder="Enter your full name" required>
        </div>

                            <!-- Payment Method -->
                            <div class="mb-4">
                                <h5 class="section-title"><i class="fas fa-credit-card me-2"></i>Payment Method</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check p-3 border rounded">
            <input class="form-check-input" type="radio" name="payment_method" id="cash" value="cash" required>
            <label class="form-check-label" for="cash">
                                                <i class="fas fa-money-bill-wave me-2 text-success"></i>Cash on Delivery
            </label>
        </div>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check p-3 border rounded">
            <input class="form-check-input" type="radio" name="payment_method" id="gcash" value="gcash">
            <label class="form-check-label" for="gcash">
                                                <i class="fas fa-mobile-alt me-2 text-primary"></i>GCash
            </label>
                                        </div>
                                    </div>
        </div>
    </div>

                            <!-- Delivery Address -->
                            <div class="mb-4">
                                <h5 class="section-title"><i class="fas fa-map-marker-alt me-2"></i>Delivery Address</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check p-3 border rounded">
                                            <input class="form-check-input" type="radio" name="address_choice" id="existing" value="existing" required>
                                            <label class="form-check-label" for="existing">
                                                <i class="fas fa-home me-2 text-info"></i>Use existing address
            </label>
        </div>
        </div>
                                    <div class="col-md-6 mb-2">
                                        <div class="form-check p-3 border rounded">
                                            <input class="form-check-input" type="radio" name="address_choice" id="new" value="new">
                                            <label class="form-check-label" for="new">
                                                <i class="fas fa-plus me-2 text-warning"></i>Add new address
            </label>
        </div>
                                    </div>
        </div>

                                <div id="existingAddressSection" style="display: none;">
                                    <label class="form-label fw-bold">Select Address</label>
                                    <select name="existing_address" class="form-select">
                                        <option value="">Choose an existing address</option>
                                        <?php foreach($user_addresses as $address): ?>
                                            <option value="<?php echo htmlspecialchars($address['new_address']); ?>">
                                                <?php echo htmlspecialchars($address['new_address']); ?>
                                            </option>
            <?php endforeach; ?>
        </select>
    </div>

                                <div id="newAddressSection" style="display: none;">
                                    <label class="form-label fw-bold">New Address</label>
                                    <textarea name="new_address" class="form-control" rows="4" placeholder="Enter your complete delivery address (street, city, province, postal code)"></textarea>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="text-center pt-3">
                                <button type="submit" class="btn btn-success btn-lg px-5">
                                    <i class="fas fa-check me-2"></i>Place Order
                                </button>
                                <a href="product.php" class="btn btn-outline-secondary btn-lg ms-3">
                                    <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 2rem;">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Summary</h4>
                    </div>
                    <div class="card-body">
                        <?php if (empty($cart_items)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Your cart is empty</p>
                                <a href="product.php" class="btn btn-primary">Start Shopping</a>
                            </div>
                        <?php else: ?>
                            <div class="mb-3">
                                <small class="text-muted"><?php echo count($cart_items); ?> item(s) in cart</small>
                            </div>
                            <?php foreach ($cart_items as $item): ?>
                                <div class="order-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($item['name']); ?></h6>
                                            <small class="text-muted">Qty: <?php echo $item['quantity']; ?> × ₱<?php echo number_format($item['price'], 2); ?></small>
                                        </div>
                                        <div class="text-end ms-2">
                                            <strong class="text-success">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="order-total">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 mb-0">Total:</span>
                                    <span class="h4 mb-0 text-success fw-bold">₱<?php echo number_format($total, 2); ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // Handle address choice radio buttons
        $('input[name="address_choice"]').change(function() {
            if ($(this).val() === 'existing') {
                $('#existingAddressSection').show();
                $('#newAddressSection').hide();
            } else if ($(this).val() === 'new') {
                $('#existingAddressSection').hide();
                $('#newAddressSection').show();
            }
        });

        // Form validation
        $('#checkoutForm').on('submit', function(e) {
            const name = $('#name').val().trim();
            const paymentMethod = $('input[name="payment_method"]:checked').val();
            const addressChoice = $('input[name="address_choice"]:checked').val();
            
            if (!name) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please enter your full name.'
                });
                return false;
            }
            
            if (!paymentMethod) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please select a payment method.'
                });
                return false;
            }
            
            if (!addressChoice) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please choose an address option.'
                });
                return false;
            }
            
            if (addressChoice === 'existing' && !$('select[name="existing_address"]').val()) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please select an existing address.'
                });
                return false;
            }
            
            if (addressChoice === 'new' && !$('textarea[name="new_address"]').val().trim()) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please enter your delivery address.'
                });
                return false;
            }
        });
    });
</script>

<?php $mysql->close(); ?>
