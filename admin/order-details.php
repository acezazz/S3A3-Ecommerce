<?php
require_once '../inc/config.php';
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="alert alert-danger">Invalid order ID.</div>';
    exit;
}
$order_id = intval($_GET['id']);
// Fetch order info
$stmt = $mysql->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->bind_param('i', $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
if (!$order) {
    echo '<div class="alert alert-danger">Order not found.</div>';
    exit;
}
// Fetch order items
$stmt = $mysql->prepare('SELECT oi.quantity, oi.price, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?');
$stmt->bind_param('i', $order_id);
$stmt->execute();
$items = $stmt->get_result();
?>
<div>
    <div class="row">
        <div class="col-md-8">
            <h5>Order #<?= $order['id'] ?></h5>
            <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
            <p><strong>Address:</strong> <?= nl2br(htmlspecialchars($order['customer_address'])) ?></p>
            <p><strong>Payment Method:</strong> <?= ucfirst(htmlspecialchars($order['payment_method'])) ?></p>
            <p><strong>Status:</strong> 
                <span class="status-badge status-<?= $order['status'] ?>">
                    <?= ucfirst(htmlspecialchars($order['status'])) ?>
                </span>
            </p>
            <p><strong>Total Amount:</strong> ₱<?= number_format($order['total_amount'], 2) ?></p>
            <p><strong>Order Date:</strong> <?= date('M d, Y H:i', strtotime($order['created_at'])) ?></p>
        </div>
        <div class="col-md-4">
            <h6>Status Management</h6>
            <form method="POST" class="order-status-form mb-3" action="admin-dashboard.php">
                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                <input type="hidden" name="update_status" value="1">
                <select name="new_status" class="form-select mb-2">
                    <option value="Pending" <?= $order['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Processing" <?= $order['status'] == 'Processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="Shipped" <?= $order['status'] == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                    <option value="Delivered" <?= $order['status'] == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-save me-1"></i>Update Status
                </button>
            </form>
            
            <?php if ($order['status'] !== 'delivered'): ?>
                <h6>Upload Delivery Proof</h6>
                <form method="post" enctype="multipart/form-data" class="mb-3">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <input type="file" name="proof_image" required class="form-control form-control-sm mb-2">
                    <button type="submit" name="upload_proof" class="btn btn-success btn-sm">
                        <i class="fas fa-upload me-1"></i>Upload Proof
                    </button>
                </form>
            <?php endif; ?>
            
            <?php if (!empty($order['order_proof'])): ?>
                <h6>Delivery Proof</h6>
                <div class="mb-2">
                    <img src="../<?= htmlspecialchars($order['order_proof']) ?>" alt="Delivery Proof" class="img-fluid rounded" style="max-width: 200px; max-height: 150px; border: 2px solid #e9ecef;">
                </div>
                <a href="../<?= htmlspecialchars($order['order_proof']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-external-link-alt me-1"></i>View Full Size
                </a>
            <?php endif; ?>
            
            <hr>
            <button type="button" class="btn btn-danger btn-sm delete-order-btn" data-order-id="<?= $order['id'] ?>">
                <i class="fas fa-trash me-1"></i>Delete Order
            </button>
        </div>
    </div>
    
    <hr>
    <h6>Order Items</h6>
    <table class="table table-sm">
        <thead>
            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php $total = 0; while ($item = $items->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>₱<?= number_format($item['price'], 2) ?></td>
                    <td>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                </tr>
                <?php $total += $item['price'] * $item['quantity']; endwhile; ?>
        </tbody>
    </table>
    <div class="text-end">
        <strong>Total: ₱<?= number_format($total, 2) ?></strong>
    </div>
</div>

<style>
.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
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
</style>

<!-- Event handlers are now managed in admin-dashboard.php --> 