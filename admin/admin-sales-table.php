<?php
require('../inc/config.php');

$search = $_GET['search'] ?? '';

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(id LIKE ? OR customer_name LIKE ? OR total_amount LIKE ? OR status LIKE ? OR payment_method LIKE ? OR created_at LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ssssss';
}

if (!empty($_GET['status'])) {
    $where[] = 'status = ?';
    $params[] = $_GET['status'];
    $types .= 's';
}

if (!empty($_GET['from'])) {
    $where[] = 'created_at >= ?';
    $params[] = $_GET['from'] . ' 00:00:00';
    $types .= 's';
}

if (!empty($_GET['to'])) {
    $where[] = 'created_at <= ?';
    $params[] = $_GET['to'] . ' 23:59:59';
    $types .= 's';
}

$sql = 'SELECT * FROM orders';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $mysql->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['customer_name']) ?></td>
        <td>
            <span class="status-badge status-<?= strtolower($row['status']) ?>">
                <?= ucfirst(htmlspecialchars($row['status'])) ?>
            </span>
        </td>
        <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
        <td>
            <button class="btn btn-sm btn-info view-details" data-order-id="<?= $row['id'] ?>">
                <i class="fas fa-eye me-1"></i>View
            </button>
        </td>
    </tr>
<?php endwhile; 

$stmt->close();
$mysql->close();
?> 