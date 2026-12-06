<?php
$conn = require "./dbConnect.php";

$sql = "SELECT * FROM orders ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $orderTableBodyContent = "";
    

    while ($row = $result->fetch_assoc()) {
        $status = ucfirst(strtolower($row["status"]));
        $orderTableBodyContent .= '
            <tr>
                
                <td>' . $row["id"] . '</td>
                <td>' . htmlspecialchars($row["customer_name"]) . '</td>
                <td>Php ' . number_format($row["total_amount"], 2) . '</td>
                <td>' . $status . '</td>
                <td>' . $row["payment_method"] . '</td>
                <td>' . $row["created_at"] . '</td>
            </tr>
        ';
    
    }
    
    echo $orderTableBodyContent;
} else {
    echo '<tr><td colspan="8" class="text-center">No orders found</td></tr>';
}

$conn->close();
?>

