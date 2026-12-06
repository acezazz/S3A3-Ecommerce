<?php
require_once '../inc/config.php';
require_once '../inc/session_security.php';
initSecureSession();

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['id'];

include('../inc/userheader.php');

$sql = "SELECT o.*, 
               GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') AS items,
               o.order_proof
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE u.id = ? 
        GROUP BY o.id
        ORDER BY o.created_at DESC";

$stmt = $mysql->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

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
    
    .table {
        border-radius: 10px;
        overflow: hidden;
    }
    
    .table thead th {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        border: none;
        font-weight: 600;
        padding: 15px 12px;
    }
    
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-pending {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .status-processing {
        background-color: #dbeafe;
        color: #1e40af;
    }
    
    .status-shipped {
        background-color: #e0e7ff;
        color: #3730a3;
    }
    
    .status-delivered {
        background-color: #d1fae5;
        color: #065f46;
    }
    
    .btn {
        border-radius: 8px;
        padding: 8px 16px;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }
</style>
    <!-- Page Header -->
    <div class="page-header text-center">
        <div class="container">
            <h1 class="display-5 fw-bold mb-2">
                <i class="fas fa-shopping-bag me-3"></i>My Orders
            </h1>
            <p class="lead mb-0">Track your orders and manage your account</p>
        </div>
    </div>

    <div class="container">
        <?php if ($result->num_rows == 0): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No Orders Yet</h4>
                    <p class="text-muted">You haven't placed any orders yet.</p>
                    <a href="product.php" class="btn btn-primary">
                        <i class="fas fa-shopping-cart me-2"></i>Start Shopping
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Items</th>
                                    <th>Total Amount</th>
                                    <th>Payment Method</th>
                                    <th>Status</th>
                                    <th>Order Date</th>
                                    <th>Delivery Proof</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold">#<?php echo htmlspecialchars($row['id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['items'] ?? ''); ?></td>
                                    <td class="fw-bold">₱<?php echo number_format($row['total_amount'], 2); ?></td>
                                    <td><?php echo ucfirst(htmlspecialchars($row['payment_method'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <?php if ($row['status'] === 'Delivered' && $row['order_proof']): ?>
                                            <a href="../<?php echo htmlspecialchars($row['order_proof']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-image me-1"></i>View Proof
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <?php if ($row['status'] === 'Pending' || $row['status'] === 'Processing'): ?>
                                                <button class="btn btn-sm btn-outline-danger cancel-order" data-order-id="<?php echo htmlspecialchars($row['id']); ?>" title="Cancel Order">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted small">
                                                    <?php echo ($row['status'] === 'Shipped' || $row['status'] === 'Delivered') ? "Cannot cancel" : ""; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    $(document).ready(function() {
        // Edit User Info
        $('.edit-user').on('click', function() {
            const userId = $(this).data('user-id');
            window.location.href = `user_edit.php?id=${userId}`;
        });

        // Cancel Order
        $('.cancel-order').on('click', function() {
            const orderId = $(this).data('order-id');
            const button = $(this);
            
            Swal.fire({
                title: "Cancel Order?",
                text: "Are you sure you want to cancel this order? This action cannot be undone.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Yes, cancel it!",
                cancelButtonText: "No, keep it"
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    
                    $.ajax({
                        url: 'cancel_order.php',
                        type: 'POST',
                        data: { order_id: orderId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    title: "Cancelled!",
                                    text: "Your order has been cancelled successfully.",
                                    icon: "success",
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: "Error!",
                                    text: response.message || "Failed to cancel order.",
                                    icon: "error"
                                });
                                button.prop('disabled', false).html('<i class="fas fa-times"></i>');
                            }
                        },
                        error: function() {
                            Swal.fire({
                                title: "Error!",
                                text: "An error occurred while cancelling the order.",
                                icon: "error"
                            });
                            button.prop('disabled', false).html('<i class="fas fa-times"></i>');
                        }
                    });
                }
            });
        });
    });
    </script>

<?php 
$stmt->close();
$mysql->close(); 
?>

