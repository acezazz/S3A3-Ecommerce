<?php 
session_start();

// Check if user is logged in, if not, redirect to login page
if (!isset($_SESSION['admin_user'])) {
    header("Location: admin-login.php");
    exit();
}

$alert_message = '';
if(isset($_SESSION['alert_message'])) {
    $alert_message = $_SESSION['alert_message'];
    unset($_SESSION['alert_message']);
}
require('inc/links.php'); ?>
<?php require('db_connect.php'); ?>
<?php include('inc/adminheader.php'); ?> 
<body class="bg-gray-100">
<?php

// Function to upload image
function uploadImage($file) {
    $target_dir = "uploads/";
    $target_file = $target_dir . basename($file["name"]);
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));

    // Check if image file is a actual image or fake image
    $check = getimagesize($file["tmp_name"]);
    if($check !== false) {
        $uploadOk = 1;
    } else {
        return "File is not an image.";
    }

    // Check file size
    if ($file["size"] > 500000) {
        return "Sorry, your file is too large.";
    }

    // Allow certain file formats
    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
    && $imageFileType != "gif" ) {
        return "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
    }

    // if everything is ok, try to upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return $target_file;
    } else {
        return "Sorry, there was an error uploading your file.";
    }
}

// HANDLE ORDERS UPDATES    
if (isset($_POST['update_status'])) {
    $id = $_POST['order_id'];
    $new_status = $_POST['new_status'];
    $sql = "UPDATE orders SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_status, $id);
    $stmt->execute();
}

// HANDLE ORDERS DELETIONS 
if (isset($_POST['delete_order'])) {
    $id = $_POST['order_id'];

    // 1. DELETE RELATED RECORDS 
    $sql = "DELETE FROM order_items WHERE order_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    // 2. DELETE ORDER
    $sql = "DELETE FROM orders WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Handle image upload
if(isset($_POST['upload_proof'])) {
    $order_id = $_POST['order_id'];
    $upload_result = uploadImage($_FILES["proof_image"]);
    if(strpos($upload_result, 'uploads/') === 0) {
        // Update database
        $sql = "UPDATE orders SET order_proof = ?, status = 'delivered' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $upload_result, $order_id);
        $stmt->execute();
        $_SESSION['alert_message'] = "Proof image uploaded successfully!";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } else {
        echo "<script>showAlert('$upload_result', 'error');</script>";
    }
}

// --- Analytics Queries ---
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'] ?? 0;
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$delivered_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'delivered'")->fetch_assoc()['count'] ?? 0;
$total_revenue = $conn->query("SELECT SUM(total_amount) as revenue FROM orders WHERE status = 'delivered'")->fetch_assoc()['revenue'] ?? 0;

?>

<style>
/* Footer fix */
body {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.container-fluid {
    flex: 1;
    max-width: 100%;
}

/* Full width table styling */
.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.table {
    width: 100% !important;
    margin-bottom: 0;
}

.table-responsive {
    min-height: 400px;
}

/* Ensure footer stays at bottom */
footer {
    margin-top: auto;
}

/* Loading state for table */
.table-loading {
    text-align: center;
    padding: 50px;
    color: #666;
}

.table-loading::after {
    content: "Loading...";
    font-style: italic;
}

/* Custom styling with #003d7a color */
.btn-success {
    background-color: #003d7a !important;
    border-color: #003d7a !important;
}

.btn-success:hover {
    background-color: #002a5a !important;
    border-color: #002a5a !important;
}

.btn-primary {
    background-color: #003d7a !important;
    border-color: #003d7a !important;
}

.btn-primary:hover {
    background-color: #002a5a !important;
    border-color: #002a5a !important;
}

/* Card styling */
.card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0, 61, 122, 0.1);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 61, 122, 0.15);
}

/* Table styling */
.table {
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 61, 122, 0.1);
}

.table thead th {
    background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
    color: white;
    border: none;
    font-weight: 600;
    padding: 15px 12px;
}

.table tbody tr:hover {
    background-color: rgba(0, 61, 122, 0.05);
}

/* Search input styling */
.form-control:focus {
    border-color: #003d7a;
    box-shadow: 0 0 0 0.2rem rgba(0, 61, 122, 0.25);
}

/* Form styling */
.form-label {
    color: #495057;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-control, .form-select {
    border-radius: 8px;
    border: 2px solid #e9ecef;
    padding: 12px 15px;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #003d7a;
    box-shadow: 0 0 0 0.2rem rgba(0, 61, 122, 0.25);
}

/* Badge styling */
.badge.bg-success {
    background-color: #003d7a !important;
}

/* Button improvements */
.btn {
    border-radius: 8px;
    padding: 10px 20px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 61, 122, 0.2);
}

/* Page header styling */
.page-header {
    background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
    color: white;
    padding: 30px 0;
    margin-bottom: 30px;
    border-radius: 0 0 20px 20px;
}

.page-header h1 {
    margin: 0;
    font-weight: 700;
    font-size: 2.5rem;
}

.page-header p {
    margin: 10px 0 0 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

/* Status badge styling */
.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending {
    background-color: #fef3c7;
    color: #92400e;
}

.status-processing {
    background-color: #dbeafe;
    color: #1e40af;
}

.status-shipped {
    background-color: #e0e7ff;
    color: #3730a3;
}

.status-delivered {
    background-color: #d1fae5;
    color: #065f46;
}
</style>

<div class="container-fluid mt-1 px-1">
    <!-- Page Header -->
    <div class="page-header text-center" style="margin-left: -1.5rem; margin-right: -1.5rem; border-radius: 10px;">
        <h1><i class="fas fa-shopping-cart me-3"></i>Orders Dashboard</h1>
        <p>Manage customer orders, track delivery status, and monitor sales</p>
    </div>

    <!-- Analytics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card mb-3 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">
                        <i class="fas fa-shopping-cart me-2"></i>Total Orders
                    </h5>
                    <p class="card-text fs-4 fw-bold mt-auto"><?= $total_orders ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-3 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">
                        <i class="fas fa-clock me-2"></i>Pending Orders
                    </h5>
                    <p class="card-text fs-4 fw-bold mt-auto"><?= $pending_orders ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-3 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">
                        <i class="fas fa-check-circle me-2"></i>Delivered Orders
                    </h5>
                    <p class="card-text fs-4 fw-bold mt-auto"><?= $delivered_orders ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Real-time Search and Filter Form -->
    <form class="row g-3 mb-3" id="orderSearchForm" onsubmit="return false;">
        <div class="col-md-6">
            <input type="text" class="form-control" id="orderSearchInput" name="search" placeholder="Search by Name or Address">
        </div>
        <div class="col-md-4">
            <select name="status" id="orderStatusFilter" class="form-select">
                <option value="">All Statuses</option>
                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                <option value="shipped" <?php echo $status_filter == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
            </select>
        </div>
    </form>

    <!-- Orders Table -->
    <div class="table-responsive" style="min-height: 400px;">
        <table class="table table-bordered table-hover w-100">
            <thead class="table-light">
                <tr>
                    <!-- <th style="width: 5%;">ID</th> -->
                    <th style="width: 14%;">Customer Name</th>
                    <th style="width: 18%;">Address</th>
                    <th style="width: 22%;">Items Ordered</th>
                    <th style="width: 8%;">Total</th>
                    <th style="width: 10%;">Payment Method</th>
                    <th style="width: 8%;">Status</th>
                    <th style="width: 10%;">Ordered At</th>
                    <th style="width: 7%;">Delivery Proof</th>
                    <th style="width: 7%;">Actions</th>
                </tr>
            </thead>
            <tbody id="ordersTableBody">
<?php
// PHP fallback for initial table load
require_once('db_connect.php');
$sql = "SELECT o.*, GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') AS items
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        GROUP BY o.id ORDER BY o.created_at DESC";
$result = $conn->query($sql);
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
<?php endwhile; ?>
</tbody>
        </table>
    </div>
</div>

<?php $conn->close(); ?>

<?php include('inc/footer.php'); ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function showAlert(message, type) {
    Swal.fire({
        icon: type === 'success' ? 'success' : 'error',
        title: type === 'success' ? 'Success!' : 'Error!',
        text: message,
        timer: 3000,
        showConfirmButton: false,
        position: 'top-end',
        toast: true
    });
}

<?php if($alert_message): ?>
showAlert('<?php echo addslashes($alert_message); ?>', 'success');
<?php endif; ?>

function loadOrdersTable() {
    var search = $('#orderSearchInput').val();
    var status = $('#orderStatusFilter').val();
    $('#ordersTableBody').html('<tr><td colspan="8" class="table-loading">Loading orders...</td></tr>');
    $.get('admin-orders-table.php', {
        search: search,
        status: status
    }, function(data) {
        $('#ordersTableBody').html(data);
        attachOrderTableHandlers();
    }).fail(function() {
        $('#ordersTableBody').html('<tr><td colspan="8" class="text-center text-danger">Failed to load orders</td></tr>');
    });
}
function attachOrderTableHandlers() {
    // Save (status update)
    $('.order-status-form').off('submit').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var formData = new FormData(this);
        if (form.find('button[name=update_status]').length) {
            $.ajax({
                url: 'admin-dashboard.php',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved!',
                        text: 'Order status updated.',
                        timer: 1200,
                        showConfirmButton: false,
                        position: 'center'
                    });
                    loadOrdersTable();
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to update order status.'
                    });
                }
            });
        }
    });
    // Delete
    $('.delete-btn').off('click').on('click', function() {
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            position: 'center'
        }).then((result) => {
            if (result.isConfirmed) {
                var formData = new FormData(form[0]);
                formData.append('delete_order', 1);
                $.ajax({
                    url: 'admin-dashboard.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function() {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Order has been deleted.',
                            timer: 1200,
                            showConfirmButton: false,
                            position: 'center'
                        });
                        loadOrdersTable();
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to delete order.'
                        });
                    }
                });
            }
        });
    });
}
$(document).ready(function() {
    loadOrdersTable();
    $('#orderSearchInput, #orderStatusFilter').on('input change', loadOrdersTable);
});
</script>
</body>
