<?php
require_once '../inc/config.php';
$from = isset($_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) ? $_GET['to'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$where = [];
$params = [];
if ($from) {
    $where[] = 'created_at >= ?';
    $params[] = $from . ' 00:00:00';
}
if ($to) {
    $where[] = 'created_at <= ?';
    $params[] = $to . ' 23:59:59';
}
if ($status) {
    $where[] = 'status = ?';
    $params[] = $status;
}
if ($search) {
    $where[] = '(
        id LIKE ? OR
        customer_name LIKE ? OR
        total_amount LIKE ? OR
        status LIKE ? OR
        payment_method LIKE ? OR
        created_at LIKE ?
    )';
    for ($i = 0; $i < 6; $i++) {
        $params[] = "%$search%";
    }
}
$sql = 'SELECT DATE(created_at) as date, SUM(total_amount) as total FROM orders';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' GROUP BY DATE(created_at) ORDER BY date ASC';
$stmt = $mysql->prepare($sql);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$labels = [];
$data = [];
while ($row = $result->fetch_assoc()) {
    $labels[] = $row['date'];
    $data[] = (float)$row['total'];
}
echo json_encode(['labels' => $labels, 'data' => $data]); 