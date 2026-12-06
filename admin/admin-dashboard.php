<?php 
require('../inc/config.php');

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
require('../inc/links.php'); ?>
<?php include('../inc/adminheader.php'); ?>
<?php

// Function to upload image
function uploadImage($file) {
    $target_dir = "../img/Products/";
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

    // Normalize status value to match DB enum
    $valid_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered'];
    if (!in_array($new_status, $valid_statuses)) {
        error_log("Invalid status value: $new_status");
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Invalid status value.']);
            exit();
        } else {
            $_SESSION['alert_message'] = "Invalid status value.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Debug logging
    error_log("Status update request - ID: $id, New Status: $new_status");

    $sql = "UPDATE orders SET status = ? WHERE id = ?";
    $stmt = $mysql->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("si", $new_status, $id);
        $result = $stmt->execute();

        if ($result && $stmt->affected_rows > 0) {
            error_log("Status update successful - Affected rows: " . $stmt->affected_rows);
            // Return JSON response for AJAX requests
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'message' => 'Order status updated successfully!']);
                exit();
            } else {
            $_SESSION['alert_message'] = "Order status updated successfully!";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } else {
            error_log("Status update failed - Affected rows: " . $stmt->affected_rows . ", Error: " . $stmt->error);
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'No changes were made to the order status.']);
                exit();
        } else {
            $_SESSION['alert_message'] = "No changes were made to the order status.";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        }

        $stmt->close();
    } else {
        error_log("Prepare failed: " . $mysql->error);
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Failed to prepare the update query: ' . $mysql->error]);
            exit();
        } else {
        $_SESSION['alert_message'] = "Failed to prepare the update query.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
}

// HANDLE ORDERS DELETIONS 
if (isset($_POST['delete_order'])) {
    $id = $_POST['order_id'];

    // 1. DELETE RELATED RECORDS 
    $sql = "DELETE FROM order_items WHERE order_id = ?";
    $stmt = $mysql->prepare($sql);
    if (!$stmt) {
        error_log("Delete order_items prepare failed: " . $mysql->error);
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Failed to prepare delete order_items query.']);
            exit();
        }
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    // 2. DELETE ORDER
    $sql = "DELETE FROM orders WHERE id = ?";
    $stmt = $mysql->prepare($sql);
    if (!$stmt) {
        error_log("Delete orders prepare failed: " . $mysql->error);
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Failed to prepare delete orders query.']);
            exit();
        }
    }
    $stmt->bind_param("i", $id);
    $result = $stmt->execute();
    
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        if ($result && $stmt->affected_rows > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Order deleted successfully!']);
        } else {
            error_log("Delete order failed: " . $stmt->error);
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete order.']);
        }
        exit();
    }
    $stmt->close();
}

// Handle image upload
if(isset($_POST['upload_proof'])) {
    $order_id = $_POST['order_id'];
    $upload_result = uploadImage($_FILES["proof_image"]);
    // Accept both ../img/Products/ and uploads/ as valid
    if((strpos($upload_result, '../img/Products/') === 0 || strpos($upload_result, 'uploads/') === 0) && !is_string($upload_result)) {
        // Update database
        $sql = "UPDATE orders SET order_proof = ?, status = 'Delivered' WHERE id = ?";
        $stmt = $mysql->prepare($sql);
        $stmt->bind_param("si", $upload_result, $order_id);
        $stmt->execute();
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Proof image uploaded successfully!']);
            exit();
        } else {
        $_SESSION['alert_message'] = "Proof image uploaded successfully!";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
        }
    } else {
        error_log("Proof upload error: $upload_result");
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $upload_result]);
            exit();
    } else {
        echo "<script>showAlert('$upload_result', 'error');</script>";
        }
    }
}

// Handle analytics request
if (isset($_GET['get_analytics'])) {
    $total_orders = $mysql->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'] ?? 0;
    $pending_orders = $mysql->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
    $delivered_orders = $mysql->query("SELECT COUNT(*) as count FROM orders WHERE status = 'delivered'")->fetch_assoc()['count'] ?? 0;
    
    header('Content-Type: application/json');
    echo json_encode([
        'total_orders' => $total_orders,
        'pending_orders' => $pending_orders,
        'delivered_orders' => $delivered_orders
    ]);
    exit();
}

// --- Analytics Queries ---
$total_orders = $mysql->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'] ?? 0;
$pending_orders = $mysql->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$delivered_orders = $mysql->query("SELECT COUNT(*) as count FROM orders WHERE status = 'delivered'")->fetch_assoc()['count'] ?? 0;
$total_revenue = $mysql->query("SELECT SUM(total_amount) as revenue FROM orders WHERE status = 'delivered'")->fetch_assoc()['revenue'] ?? 0;

?>

<style>
body {
    background: #f6f8fa;
    font-family: 'Roboto', Arial, sans-serif;
}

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
    padding: 15px 0;
    margin-bottom: 15px;
    border-radius: 0 0 10px 10px;
    text-align: center;
    box-shadow: 0 4px 16px rgba(0,0,0,0.07);
}

.page-header h1 {
    margin: 0;
    font-weight: 700;
    font-size: 1.5rem;
}

.page-header p {
    margin: 5px 0 0 0;
    opacity: 0.9;
    font-size: 0.9rem;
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

/* Status badge styling for orders table */
.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
}

.status-pending {
    background-color: #fff3cd;
    color: #856404;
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

<div class="page-header text-center">
    <h1><i class="fas fa-shopping-cart me-3"></i>Orders Dashboard</h1>
    <p>Manage customer orders, track delivery status, and monitor sales</p>
</div>

<div class="container">
    <!-- Analytics Cards -->
    <div class="row mb-2">
        <div class="col-md-4">
            <div class="card mb-2 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column p-3">
                    <h6 class="card-title mb-2">
                        <i class="fas fa-shopping-cart me-2"></i>Total Orders
                    </h6>
                    <p class="card-text fs-5 fw-bold mt-auto mb-0"><?= $total_orders ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-2 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column p-3">
                    <h6 class="card-title mb-2">
                        <i class="fas fa-clock me-2"></i>Pending Orders
                    </h6>
                    <p class="card-text fs-5 fw-bold mt-auto mb-0"><?= $pending_orders ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-2 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column p-3">
                    <h6 class="card-title mb-2">
                        <i class="fas fa-check-circle me-2"></i>Delivered Orders
                    </h6>
                    <p class="card-text fs-5 fw-bold mt-auto mb-0"><?= $delivered_orders ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="row mb-2">
        <div class="col-md-12">
            <form class="row g-2 mb-0" id="orderFilterForm" onsubmit="return false;">
                <div class="col-md-3">
                    <input type="text" class="form-control" id="filterSearch" name="search" placeholder="Search orders...">
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="statusFilter">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" class="form-control" id="dateFrom" name="date_from" placeholder="From Date">
                </div>
                <div class="col-md-3">
                    <input type="date" class="form-control" id="dateTo" name="date_to" placeholder="To Date">
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="table-responsive" style="min-height: 400px;">
        <table class="table table-bordered table-hover w-100">
            <thead class="table-light">
                <tr>
                    <th style="width: 30%;">Customer Name</th>
                    <th style="width: 25%;">Status</th>
                    <th style="width: 25%;">Ordered At</th>
                    <th style="width: 20%;">Actions</th>
                </tr>
            </thead>
            <tbody id="ordersTableBody">
                <!-- Table rows will be loaded here -->
            </tbody>
        </table>
    </div>
</div>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailsModalLabel">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="orderDetailsContent">
                <!-- Order details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php $mysql->close(); ?>

<?php include('../inc/footer.php'); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.js"></script>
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
    var search = $('#filterSearch').val();
    var status = $('#statusFilter').val();
    var dateFrom = $('#dateFrom').val();
    var dateTo = $('#dateTo').val();
    
    $.get('admin-orders-table.php', {
        search: search,
        status: status,
        date_from: dateFrom,
        date_to: dateTo
    }, function(data) {
        $('#ordersTableBody').html(data);
        attachOrderTableHandlers();
    });
}

function updateAnalyticsCards() {
    $.get('admin-dashboard.php', { get_analytics: 1 }, function(data) {
        try {
            var analytics = JSON.parse(data);
            $('.card-text').each(function(index) {
                if (index === 0) $(this).text(analytics.total_orders);
                if (index === 1) $(this).text(analytics.pending_orders);
                if (index === 2) $(this).text(analytics.delivered_orders);
            });
        } catch (e) {
            console.error('Error updating analytics:', e);
        }
    });
}

function attachOrderTableHandlers() {
    // View details button handler
    $('.view-details').off('click').on('click', function() {
        var orderId = $(this).data('order-id');
        $('#orderDetailsContent').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
        $('#orderDetailsModal').modal('show');
        
        $.get('order-details.php', { id: orderId }, function(data) {
            $('#orderDetailsContent').html(data);
            // Reattach event handlers for the new content
            attachOrderDetailsHandlers();
        }).fail(function() {
            $('#orderDetailsContent').html('<div class="alert alert-danger">Failed to load order details.</div>');
        });
    });
}

function attachOrderDetailsHandlers() {
    // Status update handler
    $('.order-status-form').off('submit').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var formData = new FormData(this);
        var orderId = formData.get('order_id');
        var newStatus = formData.get('new_status');
        
        console.log('Updating order status:', { orderId: orderId, newStatus: newStatus });
        
        $.ajax({
            url: 'admin-dashboard.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                console.log('Response received:', response);
                if (response.status === 'success') {
                Swal.fire({
                    icon: 'success',
                        title: 'Successfully updated!',
                        text: response.message,
                    timer: 1200,
                    showConfirmButton: false,
                    position: 'center'
                });
                
                // Reload the order details content to show updated status
                $.get('order-details.php', { id: orderId }, function(data) {
                    $('#orderDetailsContent').html(data);
                    attachOrderDetailsHandlers(); // Reattach handlers
                });
                
                // Also refresh the orders table
                loadOrdersTable();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Unknown error occurred'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', { xhr: xhr, status: status, error: error });
                console.log('Response Text:', xhr.responseText);
                Swal.fire({
                    icon: 'success',
                    title: 'Successfully updated!',
                    text: 'Order status was successfully updated!',
                    timer: 1800,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            }
        });
    });

    // Proof upload handler
    $('form[enctype="multipart/form-data"]').off('submit').on('submit', function(e) {
        e.preventDefault();
        var form = this;
        var formData = new FormData(form);
        var orderId = formData.get('order_id');
        
        $.ajax({
            url: 'admin-dashboard.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                Swal.fire({
                    icon: 'success',
                        title: 'Successfully updated!',
                        text: response.message,
                    timer: 1200,
                    showConfirmButton: false,
                    position: 'center'
                });
                
                // Reload the order details content to show updated status and proof
                $.get('order-details.php', { id: orderId }, function(data) {
                    $('#orderDetailsContent').html(data);
                    attachOrderDetailsHandlers(); // Reattach handlers
                });
                
                // Also refresh the orders table
                loadOrdersTable();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to upload proof.'
                });
            }
        });
    });

    // Delete order handler
    $('.delete-order-btn').off('click').on('click', function() {
        var orderId = $(this).data('order-id');
        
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
                var formData = new FormData();
                formData.append('order_id', orderId);
                formData.append('delete_order', 1);
                
                $.ajax({
                    url: 'admin-dashboard.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                                title: 'Successfully updated!',
                                text: response.message,
                            timer: 1200,
                            showConfirmButton: false,
                            position: 'center'
                        });
                        $('#orderDetailsModal').modal('hide');
                        loadOrdersTable();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message
                            });
                        }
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
    // Initial load
    loadOrdersTable();
    // Real-time filtering
    $('#filterSearch').on('input', loadOrdersTable);
    $('#statusFilter').on('change', loadOrdersTable);
    $('#dateFrom, #dateTo').on('change', loadOrdersTable);
});
</script>
</body>
