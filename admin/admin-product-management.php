<?php 
require('../inc/config.php');

if (!isset($_SESSION['admin_user'])) {
    header("Location: admin-login.php");
    exit();
}

// Define variables for success and failure messages
$success_message = "";
$error_message = "";

// Handle Add Product
if (isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $category_id = $_POST['category_id']; // existing category
    $newcategory = $_POST['new_category']; // new category name
    $description = $_POST['description'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];

    // Validate required fields
    if (empty($name) || empty($price) || empty($quantity)) {
        $error_message = "Please fill in all required fields (Name, Price, Quantity).";
    } elseif (empty($category_id) && empty($newcategory)) {
        $error_message = "Please select a category or create a new one.";
    } else {
        // Handle adding new category if provided
        if (!empty($newcategory)) {
            // Check if category already exists
            $stmt = $mysql->prepare("SELECT id FROM categories WHERE name = ?");
            $stmt->bind_param("s", $newcategory);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                // Category already exists, use existing ID
                $category = $result->fetch_assoc();
                $category_id = $category['id'];
            } else {
                // Insert new category into the database
                $stmt = $mysql->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->bind_param("s", $newcategory);
                $stmt->execute();
                // Get the ID of the newly inserted category
                $category_id = $mysql->insert_id;
            }
        }
        // Handle image upload for product
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $image = time() . '_' . basename($_FILES["image"]["name"]);
            $target_file = "../img/Products/" . $image;
            move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);
        }
        // Insert product into the products table
        $sql = "INSERT INTO products (name, category_id, description, price, quantity, image) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $mysql->prepare($sql);
        if ($stmt->bind_param("sisdis", $name, $category_id, $description, $price, $quantity, $image)) {
            if ($stmt->execute()) {
                header("Location: admin-product-management.php?success=add");
                exit();
            } else {
                $error_message = "Failed to add product. SQL Error: " . $stmt->error;
            }
        } else {
            $error_message = "Failed to prepare SQL statement! SQL Error: " . $mysql->error;
        }
    }
}

// Handle product update
if (isset($_POST['update_product'])) {
    $id = $_POST['edit_product_id'];
    $name = $_POST['edit_name'];
    $category_id = $_POST['edit_category_id'];
    $price = $_POST['edit_price'];
    $description = $_POST['edit_description'];
    $set_quantity = isset($_POST['edit_quantity']) ? (int)$_POST['edit_quantity'] : 0;
    $add_quantity = isset($_POST['add_quantity']) && $_POST['add_quantity'] !== '' ? (int)$_POST['add_quantity'] : 0;
    $image = '';
    $image_sql = '';
    // Get current product info
    $stmt = $mysql->prepare("SELECT image, quantity FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $current_image = $product['image'];
    $current_quantity = (int)$product['quantity'];
    // Handle image upload
    if (isset($_FILES['edit_image']) && $_FILES['edit_image']['error'] == 0) {
        $image = time() . '_' . basename($_FILES["edit_image"]["name"]);
        $target_file = "../img/Products/" . $image;
        move_uploaded_file($_FILES["edit_image"]["tmp_name"], $target_file);
        $image_sql = ", image = ?";
    } else {
        $image = $current_image;
    }
    // Calculate new quantity
    if ($add_quantity > 0) {
        $new_quantity = $current_quantity + $add_quantity;
    } else {
        $new_quantity = $set_quantity;
    }
    // Update product
    $sql = "UPDATE products SET name = ?, category_id = ?, description = ?, price = ?, quantity = ?$image_sql WHERE id = ?";
    if ($image_sql) {
        $stmt = $mysql->prepare($sql);
        $stmt->bind_param("sisdssi", $name, $category_id, $description, $price, $new_quantity, $image, $id);
    } else {
        $stmt = $mysql->prepare($sql);
        $stmt->bind_param("sisdis", $name, $category_id, $description, $price, $new_quantity, $id);
    }
    if ($stmt->execute()) {
        header("Location: admin-product-management.php?success=edit");
        exit();
    } else {
        $error_message = "Failed to update product. Please try again!";
    }
}

require('../inc/links.php');
include('../inc/adminheader.php');

     // Define variables for success and failure messages
        $success_message = "";
        $error_message = "";

// Handle Add Product
        if (isset($_POST['add_product'])) {
            $name = $_POST['name'];
            $category_id = $_POST['category_id']; // existing category
            $newcategory = $_POST['new_category']; // new category name
            $description = $_POST['description'];
            $price = $_POST['price'];
            $quantity = $_POST['quantity'];

            // Validate required fields
            if (empty($name) || empty($price) || empty($quantity)) {
                $error_message = "Please fill in all required fields (Name, Price, Quantity).";
            } elseif (empty($category_id) && empty($newcategory)) {
                $error_message = "Please select a category or create a new one.";
            } else {
                // Handle adding new category if provided
                if (!empty($newcategory)) {
                    // Check if category already exists
                    $stmt = $mysql->prepare("SELECT id FROM categories WHERE name = ?");
                    $stmt->bind_param("s", $newcategory);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        // Category already exists, use existing ID
                        $category = $result->fetch_assoc();
                        $category_id = $category['id'];
                    } else {
                        // Insert new category into the database
                        $stmt = $mysql->prepare("INSERT INTO categories (name) VALUES (?)");
                        $stmt->bind_param("s", $newcategory);
                        $stmt->execute();
                        
                        // Get the ID of the newly inserted category
                        $category_id = $mysql->insert_id;
                    }
                }

                // Handle image upload for product
                $image = '';
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $target_dir = "../img/Products/";
                    $image = time() . '_' . basename($_FILES["image"]["name"]);
                    $target_file = "../img/Products/" . $image;
                    move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);
                }
                
                // Insert product into the products table
                $sql = "INSERT INTO products (name, category_id, description, price, quantity, image) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $mysql->prepare($sql);
                if ($stmt->bind_param("sisdis", $name, $category_id, $description, $price, $quantity, $image)) {
                    if ($stmt->execute()) {
                        // Redirect to avoid form resubmission
                        header("Location: admin-product-management.php?success=add");
                        exit();
                    } else {
                        // Failure Message
                        $error_message = "Failed to add product. SQL Error: " . $stmt->error;
                    }
                } else {
                    // Failure Message
                    $error_message = "Failed to prepare SQL statement! SQL Error: " . $mysql->error;
                }
            }
        }

        // Handle product update
        if (isset($_POST['update_product'])) {
            $id = $_POST['edit_product_id'];
            $name = $_POST['edit_name'];
            $category_id = $_POST['edit_category_id'];
            $price = $_POST['edit_price'];
            $description = $_POST['edit_description'];
            $set_quantity = isset($_POST['edit_quantity']) ? (int)$_POST['edit_quantity'] : 0;
            $add_quantity = isset($_POST['add_quantity']) && $_POST['add_quantity'] !== '' ? (int)$_POST['add_quantity'] : 0;
            $image = '';
            $image_sql = '';

            // Get current product info
        $stmt = $mysql->prepare("SELECT image, quantity FROM products WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            $current_image = $product['image'];
            $current_quantity = (int)$product['quantity'];

            // Handle image upload
            if (isset($_FILES['edit_image']) && $_FILES['edit_image']['error'] == 0) {
                $image = time() . '_' . basename($_FILES["edit_image"]["name"]);
                $target_file = "../img/Products/" . $image;
                move_uploaded_file($_FILES["edit_image"]["tmp_name"], $target_file);
                $image_sql = ", image = ?";
            } else {
                $image = $current_image;
            }

            // Calculate new quantity
            if ($add_quantity > 0) {
                $new_quantity = $current_quantity + $add_quantity;
            } else {
                $new_quantity = $set_quantity;
            }

            // Update product
            $sql = "UPDATE products SET name = ?, category_id = ?, description = ?, price = ?, quantity = ?$image_sql WHERE id = ?";
            if ($image_sql) {
            $stmt = $mysql->prepare($sql);
                $stmt->bind_param("sisdssi", $name, $category_id, $description, $price, $new_quantity, $image, $id);
            } else {
            $stmt = $mysql->prepare($sql);
                $stmt->bind_param("sisdis", $name, $category_id, $description, $price, $new_quantity, $id);
            }
            if ($stmt->execute()) {
                header("Location: admin-product-management.php?success=edit");
                exit();
            } else {
                $error_message = "Failed to update product. Please try again!";
            }
        }

        // --- Analytics Queries ---
        $total_products = $mysql->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'] ?? 0;
$total_stock = $mysql->query("SELECT SUM(quantity) as stock FROM products")->fetch_assoc()['stock'] ?? 0;
$most_stocked = $mysql->query("SELECT name, quantity FROM products ORDER BY quantity DESC LIMIT 1")->fetch_assoc();
$recent_product = $mysql->query("SELECT name, date_added FROM products ORDER BY date_added DESC LIMIT 1")->fetch_assoc();

?>
<div class="page-header text-center">
    <h1><i class="fas fa-boxes me-3"></i>Inventory</h1>
    <p>Manage your inventory, add new products, and track stock levels</p>
</div>

<div class="container">
    <div class="row mb-2">
        <div class="col-md-3">
            <div class="card mb-2 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column p-3">
                    <h6 class="card-title mb-2">
                        <i class="fas fa-boxes me-2"></i>Total Products
                    </h6>
                    <p class="card-text fs-5 fw-bold mt-auto mb-0"><?= $total_products ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card mb-2 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column p-3">
                    <h6 class="card-title mb-2">
                        <i class="fas fa-cubes me-2"></i>Total Stock
                    </h6>
                    <p class="card-text fs-5 fw-bold mt-auto mb-0"><?= $total_stock ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card mb-2 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column p-3">
                    <h6 class="card-title mb-2">
                        <i class="fas fa-star me-2"></i>Most Stocked
                    </h6>
                    <p class="card-text fs-6 mb-1"><?= $most_stocked ? $most_stocked['name'] : 'N/A' ?></p>
                    <small class="mt-auto"><?= $most_stocked ? $most_stocked['quantity'] . ' in stock' : '' ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card mb-2 h-100" style="background: linear-gradient(135deg, #003d7a 0%, #00509d 100%); color: white;">
                <div class="card-body d-flex flex-column p-3">
                    <h6 class="card-title mb-2">
                        <i class="fas fa-clock me-2"></i>Latest Added
                    </h6>
                    <p class="card-text fs-6 mb-1"><?= $recent_product ? $recent_product['name'] : 'N/A' ?></p>
                    <small class="mt-auto"><?= $recent_product ? $recent_product['date_added'] : '' ?></small>
                </div>
            </div>
        </div>
    </div>
    <form class="row g-2 mb-2" id="inventoryFilterForm" onsubmit="return false;">
        <div class="col-md-3">
            <input type="text" class="form-control" id="filterSearch" name="search" placeholder="Search...">
        </div>
        <div class="col-md-3">
            <button class="btn btn-success" id="openAddProductModal" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="fas fa-plus me-2"></i>Add New Product
            </button>
        </div>
    </form>
    <div class="table-responsive" style="min-height: 400px;">
        <table class="table table-bordered table-hover w-100">
            <thead class="table-light">
                <tr>
                    <th style="width: 20%;">Product</th>
                    <th style="width: 12%;">Category</th>
                    <th style="width: 25%;">Description</th>
                    <th style="width: 10%;">Price</th>
                    <th style="width: 10%;">Quantity</th>
                    <th style="width: 13%;">Date Added</th>
                    <th style="width: 10%;">Actions</th>
                </tr>
            </thead>
            <tbody id="inventoryTableBody">
                <!-- Table rows will be loaded here -->
            </tbody>
        </table>
    </div>
</div>

<!-- View Product Modal -->
<div class="modal fade" id="viewProductModal" tabindex="-1" aria-labelledby="viewProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewProductModalLabel">Product Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <img id="viewProductImage" src="" alt="Product Image" class="img-fluid rounded" style="max-width: 100%; height: auto;">
                    </div>
                    <div class="col-md-8">
                        <h4 id="viewProductName" class="mb-3"></h4>
                        <div class="row mb-2">
                            <div class="col-6">
                                <strong>Category:</strong>
                                <span id="viewProductCategory"></span>
                            </div>
                            <div class="col-6">
                                <strong>Price:</strong>
                                <span id="viewProductPrice"></span>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-6">
                                <strong>Quantity:</strong>
                                <span id="viewProductQuantity"></span>
                            </div>
                            <div class="col-6">
                                <strong>Date Added:</strong>
                                <span id="viewProductDate"></span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <strong>Description:</strong>
                            <p id="viewProductDescription" class="mt-2"></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

/* Modal improvements */
.modal-content {
    border: none;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 61, 122, 0.2);
}

.modal-header {
    background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
    color: white;
    border-radius: 15px 15px 0 0;
    border: none;
    padding: 20px 25px;
}

.modal-header .btn-close {
    filter: invert(1);
}

.modal-body {
    padding: 25px;
}

.modal-footer {
    border-top: 1px solid #e9ecef;
    padding: 20px 25px;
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

/* Edit modal sidebar */
#editProductModal .modal-sidebar {
    background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
    color: white;
}

#editProductModal .modal-title {
    color: white;
    font-weight: 600;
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
        .status-delivered {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        /* Status badge styling for product management */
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
        
        .status-cancelled {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        /* Remove custom quantity badge styling to use original Bootstrap colors */
        
        @media (max-width: 768px) {
            .analytics-card .card-text {
                font-size: 1.2rem;
            }
            .admin-header {
                padding: 1.2rem 0.5rem 1rem 0.5rem;
            }
        }
    </style>
<script>
// Input validation function
function validateNumber(input, fieldName) {
    let value = input.value;
    
    // Remove any non-numeric characters except decimal point
    value = value.replace(/[^0-9.]/g, '');
    
    // Prevent multiple decimal points
    const parts = value.split('.');
    if (parts.length > 2) {
        value = parts[0] + '.' + parts.slice(1).join('');
    }
    
    // Prevent scientific notation (e, E, +, -)
    if (value.includes('e') || value.includes('E') || value.includes('+') || value.includes('-')) {
        value = value.replace(/[eE+-]/g, '');
    }
    
    // Ensure it's not negative
    if (parseFloat(value) < 0) {
        value = '0';
    }
    
    // Update input value
    input.value = value;
    
    // For price fields, ensure proper decimal formatting
    if (fieldName.includes('price')) {
        const numValue = parseFloat(value);
        if (!isNaN(numValue)) {
            input.value = numValue.toFixed(2);
        }
    }
}

// Toggle new category input field
function toggleNewCategory(value) {
    const newCategoryInput = document.getElementById('newCategoryInput');
    if (value === 'new') {
        newCategoryInput.style.display = 'block';
        newCategoryInput.querySelector('input').focus();
    } else {
        newCategoryInput.style.display = 'none';
        newCategoryInput.querySelector('input').value = '';
    }
}

// Toggle new category input field for edit form
function toggleEditNewCategory(value) {
    const editNewCategoryInput = document.getElementById('editNewCategoryInput');
    if (value === 'new') {
        editNewCategoryInput.style.display = 'block';
        editNewCategoryInput.querySelector('input').focus();
    } else {
        editNewCategoryInput.style.display = 'none';
        editNewCategoryInput.querySelector('input').value = '';
    }
}

function loadInventoryTable() {
    var search = $('#filterSearch').val();
    
    // Show loading state
    $('#inventoryTableBody').html('<tr><td colspan="7" class="table-loading">Loading products...</td></tr>');
    
    $.get('admin-product-table.php', {
        search: search
    }, function(data) {
        $('#inventoryTableBody').html(data);
        // Re-attach event handlers after loading new data
        attachTableEventHandlers();
    }).fail(function() {
        $('#inventoryTableBody').html('<tr><td colspan="7" class="text-center text-danger">Failed to load products</td></tr>');
    });
}

function attachTableEventHandlers() {
    // Delete button handler
    $('.delete-product-btn').off('click').on('click', function() {
        var productId = $(this).data('id');
        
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
                $.post('admin-delete-product.php', {
                    product_id: productId,
                    delete_product: 1
                }, function(response) {
                    try {
                        var result = JSON.parse(response);
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: 'Product has been deleted.',
                                timer: 1200,
                                showConfirmButton: false,
                                position: 'center'
                            }).then(() => {
                                // Reload the entire page to update analytics
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Cannot Delete',
                                text: result.error || 'Product cannot be deleted.',
                                position: 'center'
                            });
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to delete product.',
                            position: 'center'
                        });
                    }
                }).fail(function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to delete product.',
                        position: 'center'
                    });
                });
      }
    });
  });

    // Edit button handler
    $('.edit-btn').off('click').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var category = $(this).data('category');
        var categoryid = $(this).data('categoryid');
        var price = $(this).data('price');
        var quantity = $(this).data('quantity');
        var description = $(this).data('description');
        var image = $(this).data('image');
        
        // Populate edit modal
        $('#edit_product_id').val(id);
        $('#edit_name').val(name);
        $('#edit_category_id').val(categoryid);
        $('#edit_price').val(price);
        $('#edit_quantity').val(quantity);
        $('#add_quantity').val('');
        $('#edit_description').val(description);
        $('#edit_image_preview').attr('src', image ? '../img/Products/' + image : '../assets/images/default-product.jpg');
        
        // Show edit modal using Bootstrap
        var editModal = new bootstrap.Modal(document.getElementById('editProductModal'));
        editModal.show();
    });

    // View button handler
    $('.view-product-btn').off('click').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var category = $(this).data('category');
        var price = $(this).data('price');
        var quantity = $(this).data('quantity');
        var description = $(this).data('description');
        var image = $(this).data('image');

        $('#viewProductImage').attr('src', image ? '../img/Products/' + image : '../img/Products/default-product.jpg');
        $('#viewProductName').text(name);
        $('#viewProductCategory').text(category);
        $('#viewProductPrice').text('₱' + parseFloat(price).toFixed(2));
        $('#viewProductQuantity').text(quantity);
        $('#viewProductDescription').text(description);

        var viewModal = new bootstrap.Modal(document.getElementById('viewProductModal'));
        viewModal.show();
    });
}

$(document).ready(function() {
    loadInventoryTable();
    $('#filterSearch').on('input', loadInventoryTable);
});
// Add Product Form AJAX submit
$('#addProductForm').on('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    $.ajax({
        url: 'admin-product-management.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(response) {
            console.log('Add Product Response:', response);
            try {
                var result = JSON.parse(response);
                console.log('Parsed Result:', result);
                if (result.success) {
                    // Close modal
                    var addModal = bootstrap.Modal.getInstance(document.getElementById('addProductModal'));
                    if (addModal) addModal.hide();
                    
                    // Show success alert and stay on page
Swal.fire({
  icon: 'success',
                        title: 'Product Added Successfully!',
                        text: 'The product has been added to your inventory.',
                        timer: 2000,
                        showConfirmButton: false,
                        position: 'center'
}).then(() => {
                        // Reload table after alert closes
                        loadInventoryTable();
                    });
                    
                    // Reset form
                    $('#addProductForm')[0].reset();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: result.error || 'Failed to add product.',
                        position: 'center'
                    });
                }
            } catch (e) {
                console.log('Parse Error:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to add product. Please try again.',
                    position: 'center'
                });
            }
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to add product. Please try again.'
            });
        }
    });
});

// Edit Product Form AJAX submit
$('#editProductForm').on('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    $.ajax({
        url: 'admin-product-management.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(response) {
            try {
                var result = JSON.parse(response);
                if (result.success) {
                    // Close modal
                    var editModal = bootstrap.Modal.getInstance(document.getElementById('editProductModal'));
                    if (editModal) editModal.hide();
                    // Show success alert
                    Swal.fire({
                        icon: 'success',
                        title: 'Product Updated!',
                        text: 'The product was updated successfully.',
                        timer: 1200,
                        showConfirmButton: false,
                        position: 'center'
                    });
                    // Reload table
                    loadInventoryTable();
                    // Reset form
                    $('#editProductForm')[0].reset();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: result.error || 'Failed to update product.',
                        position: 'center'
                    });
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to update product.',
                    position: 'center'
                });
            }
        },
        error: function() {
Swal.fire({
  icon: 'error',
  title: 'Error',
                text: 'Failed to update product. Please try again.'
            });
        }
    });
});

// Edit modal close functionality
$(document).on('click', '#closeEditModalFooter', function() {
    var editModal = bootstrap.Modal.getInstance(document.getElementById('editProductModal'));
    if (editModal) editModal.hide();
});

// Edit form submission with SweetAlert confirmation
$('#editProductForm').on('submit', function(e) {
    e.preventDefault();
    
    Swal.fire({
        title: 'Update Product?',
        text: "Are you sure you want to update this product?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, update it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            this.submit();
        }
    });
});
</script>
<?php include('../inc/footer.php'); ?>

<!-- SweetAlert for success messages -->
<?php if (isset($_GET['success'])): ?>
  <?php if ($_GET['success'] == 'add'): ?>
    <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Product added successfully!',
      confirmButtonText: 'OK'
    }).then(() => {
      window.location.href = 'admin-product-management.php';
    });
    </script>
  <?php endif; ?>
  <?php if ($_GET['success'] == 'edit'): ?>
    <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Product updated successfully!',
      confirmButtonText: 'OK'
    }).then(() => {
      window.location.href = 'admin-product-management.php';
    });
    </script>
  <?php endif; ?>
<?php endif; ?>
<!-- Add Product Modal (Improved) -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="addProductModalLabel">
          <i class="fas fa-plus-circle me-2"></i>Add New Product
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="addProductForm" method="post" enctype="multipart/form-data">
          <div class="row">
            <div class="col-md-6">
              <div class="mb-4">
                <label for="name" class="form-label">
                  <i class="fas fa-tag me-2"></i>Product Name
                </label>
                <input type="text" class="form-control" id="name" name="name" placeholder="Enter product name" required>
              </div>
              <div class="mb-4">
                <label for="category_id" class="form-label">
                  <i class="fas fa-folder me-2"></i>Category
                </label>
                <select class="form-select" id="category_id" name="category_id" onchange="toggleNewCategory(this.value)">
                  <option value="">Select Category</option>
                  <?php 
                  $catres = $mysql->query("SELECT * FROM categories"); 
                  while($cat = $catres->fetch_assoc()): 
                  ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                  <?php endwhile; ?>
                  <option value="new">+ Add New Category</option>
                </select>
                <div id="newCategoryInput" class="mt-2" style="display: none;">
                  <input type="text" class="form-control" name="new_category" placeholder="Enter new category name">
                </div>
              </div>
              <div class="mb-4">
                <label for="price" class="form-label">
                  <i class="fas fa-dollar-sign me-2"></i>Price
                </label>
                <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" placeholder="0.00" required oninput="validateNumber(this, 'price')">
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-4">
                <label for="quantity" class="form-label">
                  <i class="fas fa-cubes me-2"></i>Quantity
                </label>
                <input type="number" class="form-control" id="quantity" name="quantity" min="0" placeholder="0" required oninput="validateNumber(this, 'quantity')">
              </div>
              <div class="mb-4">
                <label for="image" class="form-label">
                  <i class="fas fa-image me-2"></i>Product Image
                </label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                <small class="form-text text-muted">Upload a product image (optional)</small>
              </div>
              <div class="mb-4">
                <label for="description" class="form-label">
                  <i class="fas fa-align-left me-2"></i>Description
                </label>
                <textarea class="form-control" id="description" name="description" rows="4" placeholder="Enter product description"></textarea>
              </div>
            </div>
          </div>
          <div class="text-center mt-4">
            <button type="submit" class="btn btn-primary btn-lg px-5" name="add_product">
              <i class="fas fa-plus me-2"></i>Add Product
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
    <!-- Edit Product Modal (Improved) -->
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editProductModalLabel">
              <i class="fas fa-edit me-2"></i>Edit Product
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6 text-center">
                <div class="image-preview-container p-4">
                  <img id="edit_image_preview" src="" alt="Current Image" class="img-fluid rounded shadow" style="max-width:250px; max-height:250px; border:3px solid #e9ecef;">
                  <p class="text-muted mt-3 mb-0">
                    <i class="fas fa-image me-1"></i>Current Product Image
                  </p>
                </div>
              </div>
              <div class="col-md-6">
                <form id="editProductForm" method="POST" enctype="multipart/form-data">
                  <input type="hidden" name="edit_product_id" id="edit_product_id">
                  
                  <div class="row">
                    <div class="col-md-6">
                      <div class="mb-4">
                        <label class="form-label">
                          <i class="fas fa-tag me-2"></i>Product Name
                        </label>
                        <input type="text" name="edit_name" id="edit_name" class="form-control" placeholder="Enter product name" required>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="mb-4">
                        <label class="form-label">
                          <i class="fas fa-folder me-2"></i>Category
                        </label>
                        <select name="edit_category_id" id="edit_category_id" class="form-select" required onchange="toggleEditNewCategory(this.value)">
                          <option value="">Select a category</option>
                          <?php 
                          $categories = $mysql->query("SELECT * FROM categories");
                          while($category = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                          <?php endwhile; ?>
                          <option value="new">+ Add New Category</option>
                        </select>
                        <div id="editNewCategoryInput" class="mt-2" style="display: none;">
                          <input type="text" class="form-control" name="edit_new_category" placeholder="Enter new category name">
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="row">
                    <div class="col-md-6">
                      <div class="mb-4">
                        <label class="form-label">
                          <i class="fas fa-dollar-sign me-2"></i>Price (₱)
                        </label>
                        <input type="number" name="edit_price" id="edit_price" step="0.01" min="0" class="form-control" placeholder="0.00" required oninput="validateNumber(this, 'edit_price')">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="mb-4">
                        <label class="form-label">
                          <i class="fas fa-cubes me-2"></i>Set Quantity
                        </label>
                        <input type="number" name="edit_quantity" id="edit_quantity" min="0" class="form-control" placeholder="0" required oninput="validateNumber(this, 'edit_quantity')">
                      </div>
                    </div>
                  </div>
                  
                  <div class="mb-4">
                    <label class="form-label">
                      <i class="fas fa-plus-circle me-2"></i>Add to Quantity
                    </label>
                    <input type="number" name="add_quantity" id="add_quantity" min="0" class="form-control" placeholder="Enter additional quantity">
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle me-1"></i>Leave blank if not adding to stock
                    </small>
                  </div>
                  
                  <div class="mb-4">
                    <label class="form-label">
                      <i class="fas fa-align-left me-2"></i>Description
                    </label>
                    <textarea name="edit_description" id="edit_description" rows="3" class="form-control" placeholder="Enter product description"></textarea>
                  </div>
                  
                  <div class="mb-4">
                    <label class="form-label">
                      <i class="fas fa-image me-2"></i>Product Image
                    </label>
                    <input type="file" name="edit_image" id="edit_image" accept="image/*" class="form-control">
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle me-1"></i>Leave blank to keep current image
                    </small>
                  </div>

                  <div class="text-center mt-4">
                    <button type="button" class="btn btn-secondary btn-lg me-3" id="closeEditModalFooter">
                      <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" name="update_product" class="btn btn-primary btn-lg">
                      <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

