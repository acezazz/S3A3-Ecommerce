<?php
require('../third_party/fpdf186/fpdf.php');

class PDF extends FPDF {
    function SummarySection($summary) {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 12, $summary['company'], 0, 1, 'C');
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 8, 'Sales Report', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Generated: ' . $summary['generated'], 0, 1, 'C');
        $this->Cell(0, 6, 'Date Range: ' . $summary['date_range'], 0, 1, 'C');
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(50, 7, 'Total Sales:', 0, 0, 'L');
        $this->SetFont('Arial', '', 10);
        $this->Cell(40, 7, 'PHP ' . number_format($summary['total_sales'], 2), 0, 0, 'L');
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(35, 7, 'Total Orders:', 0, 0, 'L');
        $this->SetFont('Arial', '', 10);
        $this->Cell(20, 7, $summary['total_orders'], 0, 0, 'L');
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(30, 7, 'Items Sold:', 0, 0, 'L');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 7, $summary['total_items'], 0, 1, 'L');
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(40, 7, 'Best Seller:', 0, 0, 'L');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 7, $summary['best_seller']['name'] . ' (' . $summary['best_seller']['sold'] . ' sold)', 0, 1, 'L');
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(60, 7, 'Sales by Payment Method:', 0, 1, 'L');
        $this->SetFont('Arial', '', 10);
        foreach ($summary['payment_methods'] as $pm) {
            $this->Cell(0, 6, '  - ' . $pm['payment_method'] . ': ' . $pm['count'] . ' orders (PHP ' . number_format($pm['total'], 2) . ')', 0, 1, 'L');
        }
        $this->Ln(2);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(4);
    }
    function ImprovedTable($header, $data) {
        $this->SetFont('Arial', 'B', 10);
        $width = array(15, 40, 28, 28, 28, 32, 18); // Adjusted widths
        for($i = 0; $i < count($header); $i++) {
            $this->Cell($width[$i], 8, $header[$i], 1, 0, 'C');
        }
        $this->Ln();
        $this->SetFont('Arial', '', 10);
        foreach($data as $row) {
            $this->Cell($width[0], 8, $row["id"], 'LR');
            $this->Cell($width[1], 8, $row["customer_name"], 'LR');
            $this->Cell($width[2], 8, number_format($row["total_amount"], 2), 'LR');
            $this->Cell($width[3], 8, $row["status"], 'LR');
            $this->Cell($width[4], 8, $row["payment_method"], 'LR');
            // Format date to YYYY-MM-DD only
            $dateOnly = substr($row["created_at"], 0, 10);
            $this->Cell($width[5], 8, $dateOnly, 'LR');
            $this->Cell($width[6], 8, $row["num_items"], 'LR');
            $this->Ln();
        }
        $this->Cell(array_sum($width),0,'','T');
    }
}

function createPDF($pdfArray, $summary) {
    // Add number of items per order
    require_once './dbConnect.php';
    $conn = $conn ?? require './dbConnect.php';
    foreach ($pdfArray as &$row) {
        $oid = intval($row['id']);
        $q = $conn->query("SELECT SUM(quantity) as num FROM order_items WHERE order_id = $oid");
        $row['num_items'] = $q ? ($q->fetch_assoc()['num'] ?? 0) : 0;
    }
    unset($row);
    $pdf = new PDF();
    $header = array("ID", "Customer Name", "Total Amount", "Status", "Payment Method", "Date", "# Items");
    $fileName = "report_" . date("Y-m-j_h-i-s") . ".pdf";
    $filePath = "../exports/" . $fileName;
    $filePathToReturn = "./exports/" . $fileName;
    $pdf->SetFont("Arial", "", 10);
    $pdf->AddPage();
    $pdf->SummarySection($summary);
    $pdf->ImprovedTable($header, $pdfArray);
    $pdf->Output('F', $filePath);
    return $filePathToReturn;
}
?>