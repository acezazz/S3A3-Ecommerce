<?php
require('../inc/config.php');

$search = $_GET['search'] ?? '';

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
}

$sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY p.quantity DESC";

$stmt = $mysql->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

while ($product = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>
        <div class='d-flex align-items-center'>
            <img src='../img/Products/" . ($product['image'] ? htmlspecialchars($product['image']) : 'default-product.jpg') . "' 
                 alt='" . htmlspecialchars($product['name']) . "' 
                 class='me-2' 
                 style='width: 40px; height: 40px; object-fit: cover; border-radius: 4px;'>
            <div>
                <strong>" . htmlspecialchars($product['name']) . "</strong>
            </div>
        </div>
    </td>";
    echo "<td>" . htmlspecialchars($product['category_name']) . "</td>";
    echo "<td class='text-truncate' style='max-width:200px;'>" . htmlspecialchars($product['description']) . "</td>";
    echo "<td>₱" . htmlspecialchars($product['price']) . "</td>";
    echo "<td><span class='badge " . ($product['quantity'] > 0 ? 'bg-success' : 'bg-danger') . "'>" . htmlspecialchars($product['quantity']) . "</span></td>";
    echo "<td>" . htmlspecialchars($product['date_added']) . "</td>";
    echo "<td>
        <button type='button' class='btn btn-primary btn-sm edit-btn me-1'
            data-id='" . $product['id'] . "'
            data-name='" . htmlspecialchars($product['name'], ENT_QUOTES) . "'
            data-category='" . htmlspecialchars($product['category_name'], ENT_QUOTES) . "'
            data-categoryid='" . $product['category_id'] . "'
            data-price='" . $product['price'] . "'
            data-quantity='" . $product['quantity'] . "'
            data-description='" . htmlspecialchars($product['description'], ENT_QUOTES) . "'
            data-image='" . $product['image'] . "'
        ><i class='fas fa-edit me-1'></i>Edit</button>
        <button type='button' class='btn btn-outline-danger btn-sm delete-product-btn' data-id='" . $product['id'] . "'><i class='fas fa-trash me-1'></i>Delete</button>
    </td>";
    echo "</tr>";
}
$stmt->close();
$mysql->close(); 
?> 