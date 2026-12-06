<?php
require_once 'inc/config.php';

$where = [];
$params = [];
if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $where[] = '(
        id LIKE ? OR
        customer_name LIKE ? OR
        total_amount LIKE ? OR
        status LIKE ? OR
        payment_method LIKE ? OR
        created_at LIKE ?
    )';
    for ($i = 0; $i < 6; $i++) {
        $params[] = $_GET['search'];
    }
}
if (!empty($_GET['status'])) {
    $where[] = 'status = ?';
    $params[] = $_GET['status'];
} else {
    $where[] = "status = 'Delivered'";
}
if (!empty($_GET['from'])) {
    $where[] = 'created_at >= ?';
    $params[] = $_GET['from'] . ' 00:00:00';
}
if (!empty($_GET['to'])) {
    $where[] = 'created_at <= ?';
    $params[] = $_GET['to'] . ' 23:59:59';
}
$sql = 'SELECT * FROM orders';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $mysql->prepare($sql);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['customer_name']) ?></td>
        <td>₱<?= number_format($row['total_amount'], 2) ?></td>
        <td><?= $row['status'] ?></td>
        <td><?= $row['payment_method'] ?></td>
        <td><?= $row['created_at'] ?></td>
        <td><button class="btn btn-sm btn-info view-details" data-order-id="<?= $row['id'] ?>">View</button></td>
    </tr>
<?php endwhile; ?> 