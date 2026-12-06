<?php
require "./createCSV.php";
require "./createPDF.php";
require "./createExcel.php";
$conn = require "./dbConnect.php";

// Get filters from POST (if any)
$from = isset($_POST['from']) ? $_POST['from'] : '';
$to = isset($_POST['to']) ? $_POST['to'] : '';
$status = isset($_POST['status']) ? $_POST['status'] : '';

$where = [];
if ($from) $where[] = "created_at >= '" . $conn->real_escape_string($from) . " 00:00:00'";
if ($to) $where[] = "created_at <= '" . $conn->real_escape_string($to) . " 23:59:59'";
if ($status) $where[] = "status = '" . $conn->real_escape_string($status) . "'";

$sql = "SELECT * FROM orders";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $resultArray = [];
    $orderIds = [];
    while($row = $result->fetch_assoc()) {
        $resultArray[] = $row;
        $orderIds[] = $row['id'];
    }
    // --- Summary Data ---
    $summary = [];
    $summary['company'] = 'S3A3 Construction Supply';
    $summary['generated'] = date('Y-m-d H:i:s');
    $summary['date_range'] = ($from || $to) ? (($from ? $from : '...') . ' to ' . ($to ? $to : '...')) : 'All Time';
    $summary['total_sales'] = 0;
    $summary['total_orders'] = count($resultArray);
    $summary['total_items'] = 0;
    $summary['best_seller'] = ['name' => 'N/A', 'sold' => 0];
    $summary['payment_methods'] = [];
    // Calculate totals
    foreach ($resultArray as $order) {
        $summary['total_sales'] += $order['total_amount'];
    }
    // Total items sold
    if ($orderIds) {
        $ids = implode(',', array_map('intval', $orderIds));
        $itemsQ = $conn->query("SELECT SUM(quantity) as items FROM order_items WHERE order_id IN ($ids)");
        $summary['total_items'] = $itemsQ->fetch_assoc()['items'] ?? 0;
        // Best seller
        $bsQ = $conn->query("SELECT p.name, SUM(oi.quantity) as sold FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id IN ($ids) GROUP BY oi.product_id ORDER BY sold DESC LIMIT 1");
        $bs = $bsQ->fetch_assoc();
        if ($bs) $summary['best_seller'] = $bs;
    }
    // Payment method breakdown
    $pmQ = $conn->query("SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total FROM orders" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " GROUP BY payment_method");
    while ($pm = $pmQ->fetch_assoc()) {
        $summary['payment_methods'][] = $pm;
    }
    if($_POST["fileType"] === "PDF") {
        $pdfFileName = createPDF($resultArray, $summary);
        echo $pdfFileName;
        return;
    }
    if($_POST["fileType"] === "CSV") {
        $csvFileName = createCSV($resultArray);
        echo $csvFileName;
        return;
    }
    if($_POST["fileType"] === "XLSX" || $_POST["fileType"] === "XLS") {
        $excelFileName = createExcel($resultArray, strtolower($_POST["fileType"]));
        echo $excelFileName;
        return;
    }
    echo "false";
} else {
    echo "false";
}
$conn->close();
?>