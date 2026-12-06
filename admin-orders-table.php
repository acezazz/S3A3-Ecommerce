<?php
require_once('db_connect.php');
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$sql = "SELECT o.*, GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') AS items
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE 1=1";
$params = [];
$param_types = '';
if (!empty($search_query)) {
    $sql .= " AND (o.customer_name LIKE ? OR o.customer_address LIKE ?)";
    $search_param = "%{$search_query}%";
    $params[] = &$search_param;
    $params[] = &$search_param;
    $param_types .= 'ss';
}
if (!empty($status_filter)) {
    $sql .= " AND o.status = ?";
    $params[] = &$status_filter;
    $param_types .= 's';
}
$sql .= " GROUP BY o.id ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    array_unshift($params, $param_types);
    call_user_func_array([$stmt, 'bind_param'], $params);
}
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($row['customer_name']) ?></td>
    <td><?= htmlspecialchars($row['customer_address']) ?></td>
    <td class="fw-bold"><?= htmlspecialchars($row['items']) ?></td>
    <td class="text-center fw-bold">₱<?= htmlspecialchars($row['total_amount']) ?></td>
    <td class="text-center"><?= htmlspecialchars($row['payment_method']) ?></td>
    <td class="text-center">
        <span class="status-badge status-<?= $row['status'] ?>">
            <?= htmlspecialchars($row['status']) ?>
        </span>
    </td>
    <td class="text-center">
        <?= date('Y-m-d H:i', strtotime($row['created_at'])) ?>
    </td>
    <td class="text-center">
        <?php if ($row['status'] === 'delivered' && isset($row['order_proof'])): ?>
            <a href="<?= htmlspecialchars($row['order_proof']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-eye me-1"></i>View
            </a>
        <?php elseif ($row['status'] !== 'delivered'): ?>
            <form method="post" enctype="multipart/form-data" class="d-inline">
                <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                <input type="file" name="proof_image" required class="form-control form-control-sm mb-1" style="width: 120px;">
                <button type="submit" name="upload_proof" class="btn btn-sm btn-success">
                    <i class="fas fa-upload me-1"></i>Upload
                </button>
            </form>
        <?php else: ?>
            <span class="text-muted">N/A</span>
        <?php endif; ?>
    </td>
    <td class="text-center">
        <form method="POST" class="d-inline order-status-form">
            <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
            <?php if ($row['status'] == 'pending'): ?>
                <select name="new_status" class="form-select form-select-sm mb-1" style="width: 100px;" disabled>
                    <option value="pending" selected>Pending</option>
                </select>
            <?php else: ?>
                <select name="new_status" class="form-select form-select-sm mb-1" style="width: 100px;">
                    <option value="pending" <?= $row['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="processing" <?= $row['status'] == 'processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="shipped" <?= $row['status'] == 'shipped' ? 'selected' : '' ?>>Shipped</option>
                    <option value="delivered" <?= $row['status'] == 'delivered' ? 'selected' : '' ?>>Delivered</option>
                </select>
            <?php endif; ?>
            <div class="d-flex gap-1">
                <button type="submit" name="update_status" class="btn btn-sm btn-primary save-btn">
                    <i class="fas fa-save"></i>
                </button>
                <button type="submit" name="delete_order" class="btn btn-sm btn-danger delete-btn" onclick="return false;">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </form>
    </td>
</tr>
<?php endwhile; $conn->close(); ?> 