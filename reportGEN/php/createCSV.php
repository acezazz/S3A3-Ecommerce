<?php
function createCSV($csvArray) {
    require_once './dbConnect.php';
    $conn = $conn ?? require './dbConnect.php';
    // Add number of items per order and format date
    foreach ($csvArray as &$row) {
        $oid = intval($row['id']);
        $q = $conn->query("SELECT SUM(quantity) as num FROM order_items WHERE order_id = $oid");
        $row['num_items'] = $q ? ($q->fetch_assoc()['num'] ?? 0) : 0;
        $row['created_at'] = substr($row['created_at'], 0, 10); // Date only
    }
    unset($row);
    $fileName = "report_" . date("Y-m-j_h-i-s") . ".csv";
    $file = fopen("../exports/" . $fileName, "w");
    $header = array("ID", "Customer Name", "Total Amount (PHP)", "Status", "Payment Method", "Date", "# Items");
    fputcsv($file, $header);
    foreach($csvArray as $row) {
        fputcsv($file, [
            $row['id'],
            $row['customer_name'],
            number_format($row['total_amount'], 2),
            $row['status'],
            $row['payment_method'],
            $row['created_at'],
            $row['num_items']
        ]);
    }
    fclose($file);
    return "./exports/" . $fileName;
}
?>