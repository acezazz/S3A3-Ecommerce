<?php
require('../inc/config.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="alert alert-danger">Invalid order ID</div>';
    exit;
}

$order_id = (int)$_GET['id'];

// Get order details
$stmt = $mysql->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo '<div class="alert alert-danger">Order not found</div>';
    exit;
}

// Get order items
$stmt = $mysql->prepare("SELECT oi.*, p.name as product_name, p.image as product_image 
                        FROM order_items oi 
                        JOIN products p ON oi.product_id = p.id 
                        WHERE oi.order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result();
$stmt->close();
?>

<div class="modal-header">
    <h5 class="modal-title">
        <i class="fas fa-shopping-cart me-2"></i>
        Order #<?= $order['id'] ?> Details
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body">
    <div class="row">
        <!-- Order Information -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Order Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-5 fw-bold text-muted">Order ID:</div>
                        <div class="col-7">#<?= $order['id'] ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-5 fw-bold text-muted">Customer:</div>
                        <div class="col-7"><?= htmlspecialchars($order['customer_name']) ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-5 fw-bold text-muted">User ID:</div>
                        <div class="col-7"><?= htmlspecialchars($order['user_id'] ?? 'N/A') ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-5 fw-bold text-muted">Date:</div>
                        <div class="col-7"><?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-5 fw-bold text-muted">Status:</div>
                        <div class="col-7">
                            <span class="badge bg-<?= getStatusColor($order['status']) ?>">
                                <?= ucfirst(htmlspecialchars($order['status'])) ?>
                            </span>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-5 fw-bold text-muted">Payment:</div>
                        <div class="col-7">
                            <span class="badge bg-<?= getPaymentColor($order['payment_method']) ?>">
                                <?= ucfirst(htmlspecialchars($order['payment_method'])) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shipping Information -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-shipping-fast me-2"></i>
                        Shipping Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-5 fw-bold text-muted">Address:</div>
                        <div class="col-7"><?= nl2br(htmlspecialchars($order['customer_address'] ?? 'N/A')) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-info text-white">
            <h6 class="mb-0">
                <i class="fas fa-list me-2"></i>
                Order Items (<?= $order_items->num_rows ?> items)
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0">Product</th>
                            <th class="border-0 text-center">Quantity</th>
                            <th class="border-0 text-end">Price</th>
                            <th class="border-0 text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_items = 0;
                        while ($item = $order_items->fetch_assoc()): 
                            $total_items += $item['quantity'];
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <img src="../img/Products/<?= htmlspecialchars($item['product_image'] ?? 'default.jpg') ?>" 
                                             alt="<?= htmlspecialchars($item['product_name']) ?>"
                                             class="rounded" 
                                             style="width: 50px; height: 50px; object-fit: cover;">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-0"><?= htmlspecialchars($item['product_name']) ?></h6>
                                        <small class="text-muted">SKU: <?= htmlspecialchars($item['product_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary"><?= $item['quantity'] ?></span>
                            </td>
                            <td class="text-end">₱<?= number_format($item['price'], 2) ?></td>
                            <td class="text-end fw-bold">₱<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Order Summary -->
    <div class="row mt-3">
        <div class="col-md-6 offset-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted mb-3">
                        <i class="fas fa-calculator me-2"></i>
                        Order Summary
                    </h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Items (<?= $total_items ?>):</span>
                        <span>₱<?= number_format($order['total_amount'], 2) ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total:</span>
                        <span class="text-primary">₱<?= number_format($order['total_amount'], 2) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>


</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
        <i class="fas fa-times me-2"></i>Close
    </button>
    <button type="button" class="btn btn-primary" onclick="printOrder(<?= $order['id'] ?>)">
        <i class="fas fa-print me-2"></i>Print
    </button>
</div>

<script>
function printOrder(orderId) {
    window.open('print-order.php?id=' + orderId, '_blank', 'width=800,height=600');
}

function getStatusColor(status) {
    switch(status.toLowerCase()) {
        case 'pending': return 'warning';
        case 'processing': return 'info';
        case 'shipped': return 'primary';
        case 'delivered': return 'success';
        case 'cancelled': return 'danger';
        default: return 'secondary';
    }
}

function getPaymentColor(method) {
    switch(method.toLowerCase()) {
        case 'cod': return 'success';
        case 'gcash': return 'primary';
        case 'paypal': return 'info';
        default: return 'secondary';
    }
}
</script>

<?php
$mysql->close();
?> 