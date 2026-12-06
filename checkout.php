<?php
include('inc/config.php'); // Include database connection
session_start(); // Start the session

// Check if user is logged in, if not, redirect to login page
if (!isset($_SESSION['id'])) {  // Assuming user id is stored in session after login
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];  // Use user_id from session

// Fetch cart items
$stmt = $mysql->prepare("SELECT c.id, c.product_id, c.quantity, p.name, p.price FROM cart c JOIN products p ON c.product_id = p.id");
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
                $address = $_POST['existing_address'];  // Use selected existing address
            } else {
                $address = $_POST['new_address'] ?? ''; // Handle if new address is empty
                if (!empty($address)) {
                    // Check if the new address already exists for the user
                    $stmt = $mysql->prepare("SELECT COUNT(*) FROM user_addresses WHERE user_id = ? AND new_address = ?");
                    $stmt->bind_param("is", $user_id, $address);
                    $stmt->execute();
                    $stmt->bind_result($address_exists);
                    $stmt->fetch();
                    $stmt->close();

                    if ($address_exists > 0) {
                        // If address already exists, set the error
                        $error = "This address has already been added.";
                    } else {
                        // Insert new address into user_addresses table
                        $stmt = $mysql->prepare("INSERT INTO user_addresses (user_id, new_address, is_primary) VALUES (?, ?, 0)");
                        $stmt->bind_param("is", $user_id, $address);  // Use user_id here
                        $stmt->execute();
                    }
                }
            }

            // Validate address
            if (empty($address)) {
                $error = "Please provide a valid address.";
            }

            if (!isset($error)) {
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
                        $inventory_message .= "Insufficient stock for product ID " . $item['product_id'] . ". ";
                        break;
                    }
                }
                
                if ($inventory_error) {
                    $error = $inventory_message;
                } else {
                    // Insert into orders table
                    $stmt = $mysql->prepare("INSERT INTO orders (user_id, total_amount, status, customer_name, payment_method, customer_address) VALUES (?, ?, 'pending', ?, ?, ?)");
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
                    $mysql->query("DELETE FROM cart");

                    $mysql->commit();
                    // Redirect to a thank you page
                    header("Location: thank_you.php?order_id=" . $order_id);
                    exit();
                }
            } else {
                // Show error if any field is missing
                echo $error;
            }

        } catch (Exception $e) {
            $mysql->rollback();
            $error = "An error occurred while processing your order. Please try again.";
            echo $error . " Error: " . $e->getMessage();  // Show detailed error
        }
    }
}

// Close the database connection
$mysql->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>S3A3 Check Out</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/checkout.css">

    <?php require('inc/links.php'); ?>
</head>
<body>

<?php require('inc/config.php'); ?>

<div class="container w-50 py-5">
    <h1 class="text-center fw-bold mb-5">Checkout</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger text-center mb-4"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Order Summary -->
    <div class="order-summary mb-5">
        <h2 class="fw-bold">Order Summary</h2>
        <?php foreach ($cart_items as $item): ?>
            <div class="order-item d-flex justify-content-between py-2">
                <span><?php echo htmlspecialchars($item['name']); ?></span>
                <span><?php echo $item['quantity']; ?> x ₱<?php echo number_format($item['price'], 2); ?></span>
            </div>
        <?php endforeach; ?>
        <div class="order-total fw-bold">
            <strong>Total: ₱<?php echo number_format($total, 2); ?></strong>
        </div>
    </div>

    <!-- Billing Information Form -->
    <form method="POST" action="">
        <h2 class="fw-bold">Billing Information</h2>
        
        <div class="form-group mb-4">
            <label for="name" class="form-label">Name:</label>
            <input type="text" id="name" placeholder="Full Name" name="name" class="form-control" required>
        </div>

        <h4 class="fw-bold mb-3">Payment Method</h4>
        
        <!-- Cash Payment Option -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="payment_method" id="cash" value="cash" required>
            <label class="form-check-label" for="cash">
                Cash on Delivery
            </label>
        </div>

        <!-- GCash Payment Option -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="payment_method" id="gcash" value="gcash">
            <label class="form-check-label" for="gcash">
                Gcash
            </label>
       <!-- GCash Details -->
            <div id="gcash_details" style="display:none;">
            <input type="text" name="gcash_number" placeholder="Gcash Number" class="form-control mb-2">
        </div>
    </div>
        <!-- Debit Card Payment Option -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="payment_method" id="debit" value="debit">
            <label class="form-check-label" for="debit">
                Debit Card
            </label>
        </div>

        <!-- Debit Card Details -->
        <div id="debit_details" style="display:none;">
            <input type="text" name="debit_number" placeholder="Debit Card Number" class="form-control mb-2">
            <input type="text" name="debit_expiry" placeholder="MM/YY" class="form-control mb-2">
            <input type="text" name="debit_cvv" placeholder="CVV" class="form-control mb-2">
        </div>

        <!-- Credit Card Payment Option -->
        <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="payment_method" id="credit" value="credit">
            <label class="form-check-label" for="credit">
                Credit Card
            </label>
        </div>

        <!-- Credit Card Details -->
        <div id="credit_details" style="display:none;">
            <input type="text" name="credit_number" placeholder="Credit Card Number" class="form-control mb-2">
            <input type="text" name="credit_expiry" placeholder="MM/YY" class="form-control mb-2">
            <input type="text" name="credit_cvv" placeholder="CVV" class="form-control mb-2">
        </div>

        <h4 class="fw-bold mt-4 mb-3">Delivery Address</h4>

        <!-- Use Existing Address -->
    <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="address_choice" id="existing_address" value="existing" checked>
        <label class="form-check-label" for="existing_address">
            Use existing address:
        </label>
        <select name="existing_address" class="form-control mt-2">
            <option value="">Select an address</option>
            <?php foreach ($user_addresses as $address): ?>
                <option value="<?php echo htmlspecialchars($address['new_address']); ?>"><?php echo htmlspecialchars($address['new_address']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Add New Address -->
    <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="address_choice" id="new_address" value="new">
        <label class="form-check-label" for="new_address">
            Add new address
        </label>
        <div id="new_address_field" style="display:none;">
            <input type="text" name="new_address" placeholder="Enter your address" class="form-control mt-2">
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-lg">Place Order</button>
    </form>
</div>

<script>
// Toggle address fields based on user choice
document.getElementById('existing_address').addEventListener('change', function() {
    document.getElementById('new_address_field').style.display = 'none';
});
document.getElementById('new_address').addEventListener('change', function() {
    document.getElementById('new_address_field').style.display = 'block';
});

// To toggle payment details based on selected payment method
document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', function() {
            // Hide all payment details sections
            document.getElementById('gcash_details').style.display = 'none';
            document.getElementById('debit_details').style.display = 'none';
            document.getElementById('credit_details').style.display = 'none';

            // Show the relevant payment details section based on selected method
            if (document.getElementById('gcash').checked) {
                document.getElementById('gcash_details').style.display = 'block';
            } else if (document.getElementById('debit').checked) {
                document.getElementById('debit_details').style.display = 'block';
            } else if (document.getElementById('credit').checked) {
                document.getElementById('credit_details').style.display = 'block';
            }
        });
    });
</script>

</body>
</html>
