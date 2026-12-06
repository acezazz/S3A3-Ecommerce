<?php
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

function createExcel($csvArray, $excelFileType) {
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
    $fileName = "report_" . date("Y-m-j_h-i-s") . "." . $excelFileType;
    $filePath = "../exports/" . $fileName;
    $filePathToReturn = "./exports/" . $fileName;
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $header = array("ID", "Customer Name", "Total Amount (PHP)", "Status", "Payment Method", "Date", "# Items");
    $rowHeader = 1;
    $colHeader = 'A';
    foreach ($header as $h) {
        $sheet->setCellValue($colHeader . $rowHeader, $h);
        $colHeader++;
    }
    $row = 2;
    foreach ($csvArray as $csvLine) {
        $col = 'A';
        $sheet->setCellValue($col++, $row, $csvLine['id']);
        $sheet->setCellValue($col++, $row, $csvLine['customer_name']);
        $sheet->setCellValueExplicit($col++, $row, number_format($csvLine['total_amount'], 2), DataType::TYPE_STRING);
        $sheet->setCellValue($col++, $row, $csvLine['status']);
        $sheet->setCellValue($col++, $row, $csvLine['payment_method']);
        $sheet->setCellValue($col++, $row, $csvLine['created_at']);
        $sheet->setCellValue($col++, $row, $csvLine['num_items']);
        $row++;
    }
    $writer = new Xlsx($spreadsheet);
    $writer->save($filePath);
    return $filePathToReturn;
}
?>