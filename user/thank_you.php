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
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Get order details if order_id is provided
$order_details = null;
if ($order_id > 0) {
    $stmt = $mysql->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order_details = $result->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - S3A3 Construction Supply</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&family=Montserrat:wght@300;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Merienda&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/styles.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            font-family: 'Roboto', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .thank-you-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }
        
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 1.5rem;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }
        
        .order-number {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: bold;
            display: inline-block;
            margin: 1rem 0;
        }
        
        .btn {
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .order-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-left: 4px solid #28a745;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10">
                <div class="thank-you-container p-5 text-center">
                    <div class="success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    
                    <h1 class="display-4 fw-bold text-success mb-3">Thank You!</h1>
                    <p class="lead mb-4">Your order has been placed successfully and is being processed.</p>
                    
                    <?php if ($order_details): ?>
                        <div class="order-number">
                            Order #<?php echo htmlspecialchars($order_details['id']); ?>
                        </div>
                        
                        <div class="order-details text-start">
                            <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Order Details</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order_details['customer_name']); ?></p>
                                    <p><strong>Total Amount:</strong> ₱<?php echo number_format($order_details['total_amount'], 2); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Payment Method:</strong> <?php echo ucfirst(htmlspecialchars($order_details['payment_method'])); ?></p>
                                    <p><strong>Status:</strong> 
                                        <span class="status-badge status-<?php echo strtolower($order_details['status']); ?>">
                                            <?php echo htmlspecialchars($order_details['status']); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <p><strong>Delivery Address:</strong><br>
                            <?php echo nl2br(htmlspecialchars($order_details['customer_address'])); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="order-number">
                            Order #<?php echo $order_id; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <p class="text-muted mb-4">
                            <i class="fas fa-envelope me-2"></i>
                            You will receive an email confirmation shortly.
                        </p>
                        
                        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                            <a href="user_panel.php" class="btn btn-primary">
                                <i class="fas fa-list me-2"></i>View My Orders
                            </a>
                            <a href="product.php" class="btn btn-outline-success">
                                <i class="fas fa-shopping-cart me-2"></i>Continue Shopping
                            </a>
                            <a href="../index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-home me-2"></i>Go Home
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.all.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
    $(document).ready(function() {
        // Show success message on page load
        Swal.fire({
            icon: 'success',
            title: 'Order Placed Successfully!',
            text: 'Thank you for your purchase. Your order is being processed.',
            timer: 3000,
            showConfirmButton: false,
            position: 'top-end',
            toast: true
        });
    });
    </script>
</body>
</html>

<?php $mysql->close(); ?>