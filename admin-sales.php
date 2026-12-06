<?php
session_start();
// Check if user is logged in, if not, redirect to login page
if (!isset($_SESSION['admin_user'])) {
    header('Location: admin-login.php');
    exit();
}
include 'inc/adminheader.php';
require_once 'inc/config.php';

// --- Analytics Queries ---
// Total sales amount
$total_sales = $mysql->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'Delivered'")->fetch_assoc()['total'] ?? 0;
// Total orders
$total_orders = $mysql->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Delivered'")->fetch_assoc()['count'] ?? 0;
// Total items sold
$total_items = $mysql->query("SELECT SUM(quantity) as items FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE status = 'Delivered')")->fetch_assoc()['items'] ?? 0;
// Best-selling product
$best_seller = $mysql->query("SELECT p.name, SUM(oi.quantity) as sold FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN orders o ON oi.order_id = o.id WHERE o.status = 'Delivered' GROUP BY oi.product_id ORDER BY sold DESC LIMIT 1")->fetch_assoc();
// Sales by payment method
$payment_methods = $mysql->query("SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total FROM orders WHERE status = 'Delivered' GROUP BY payment_method");

?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sales</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="/assets/js/package/dist/chart.umd.js"></script>
    <style>
        body {
            background: #f6f8fa;
            font-family: 'Roboto', Arial, sans-serif;
        }
        .admin-header {
            background: #003d7a;
            color: #fff;
            border-radius: 0 0 18px 18px;
            padding: 2rem 1rem 1.5rem 1rem;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        }
        .analytics-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            background: #fff;
        }
        .analytics-card .card-title {
            color: #003d7a;
            font-weight: 700;
        }
        .analytics-card .card-text {
            font-size: 1.7rem;
            font-weight: 600;
        }
        .filter-card {
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            padding: 1.5rem 1rem;
            margin-bottom: 1.5rem;
        }
        .filter-card .form-label {
            color: #003d7a;
            font-weight: 600;
        }
        .btn-primary, .admin-btn {
            background: #003d7a;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-primary:hover, .admin-btn:hover {
            background: #002b57;
            color: #fff;
        }
        .table thead th {
            background: #003d7a;
            color: #fff;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        .table tbody tr:hover {
            background: #eaf1fa;
        }
        .card {
            border-radius: 16px;
        }
        .modal-content {
            border-radius: 16px;
        }
        .view-details.btn-info {
            background: #003d7a;
            color: #fff;
            border: none;
            border-radius: 6px;
        }
        .view-details.btn-info:hover {
            background: #002b57;
        }
        #salesChart {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            margin-bottom: 2rem;
            padding: 1.5rem;
        }
        .empty-state {
            text-align: center;
            color: #888;
            font-size: 1.2rem;
            padding: 2rem 0;
        }
        @media (max-width: 768px) {
            .analytics-card .card-text {
                font-size: 1.2rem;
            }
            .admin-header {
                padding: 1.2rem 0.5rem 1rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header mb-4">
        <h1 class="mb-0"> Sales Dashboard</h1>
        <p class="mb-0">Manage and review sales with ease</p>
    </div>
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <canvas id="salesChart" height="80"></canvas>
            </div>
        </div>
        <div class="row mb-4 g-3">
            <div class="col-md-3 col-6">
                <div class="card analytics-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Sales</h5>
                        <p class="card-text">₱<?= number_format($total_sales, 2) ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card analytics-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Orders</h5>
                        <p class="card-text"><?= $total_orders ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card analytics-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Items Sold</h5>
                        <p class="card-text"><?= $total_items ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card analytics-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Best Seller</h5>
                        <p class="card-text mb-0"><?= $best_seller ? $best_seller['name'] : 'N/A' ?></p>
                        <small><?= $best_seller ? $best_seller['sold'] . ' sold' : '' ?></small>
                    </div>
                </div>
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-12">
                <div class="filter-card">
                    <form class="row g-3 mb-0" id="salesFilterForm" onsubmit="return false;">
                        <div class="col-md-2">
                            <label for="dateRangeSelect" class="form-label">Date Range</label>
                            <select class="form-select" id="dateRangeSelect">
                                <option value="all">All Time</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                                <option value="year">This Year</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="filterSearch" class="form-label">Search</label>
                            <input type="text" class="form-control" id="filterSearch" name="search" placeholder="Search...">
                        </div>
                        <div class="col-md-2">
                            <label for="filterStatus" class="form-label">Status</label>
                            <select class="form-select" id="filterStatus" name="status">
                                <option value="">All Statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="Processing">Processing</option>
                                <option value="Shipped">Shipped</option>
                                <option value="Delivered">Delivered</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="filterFrom" class="form-label">Starting Date</label>
                            <input type="date" class="form-control" id="filterFrom" name="from">
                        </div>
                        <div class="col-md-2">
                            <label for="filterTo" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="filterTo" name="to">
                        </div>
                        <div class="col-md-1 d-grid align-items-end">
                            <a href="reportGEN/index.php" class="btn btn-primary w-100">Create Report</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer Name</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Payment Method</th>
                        <th>Date</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody id="salesTableBody">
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
        <!-- Details will be loaded here -->
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.js"></script>
<script>
function loadSalesTable() {
    var search = $('#filterSearch').val();
    var status = $('#filterStatus').val();
    var from = $('#filterFrom').val();
    var to = $('#filterTo').val();
    $.get('admin-sales-table.php', {
        search: search,
        status: status,
        from: from,
        to: to
    }, function(data) {
        $('#salesTableBody').html(data);
    });
    // Update chart with same filters
    updateChart(search, status, from, to);
}

function setDateRange(range) {
    const today = new Date();
    let from = '';
    let to = '';
    if (range === 'week') {
        const first = today.getDate() - today.getDay() + 1; // Monday
        const last = first + 6; // Sunday
        const monday = new Date(today.setDate(first));
        const sunday = new Date(today.setDate(last));
        from = monday.toISOString().slice(0, 10);
        to = sunday.toISOString().slice(0, 10);
    } else if (range === 'month') {
        from = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().slice(0, 10);
        to = new Date(today.getFullYear(), today.getMonth() + 1, 0).toISOString().slice(0, 10);
    } else if (range === 'year') {
        from = new Date(today.getFullYear(), 0, 1).toISOString().slice(0, 10);
        to = new Date(today.getFullYear(), 11, 31).toISOString().slice(0, 10);
    } else if (range === 'all') {
        from = '';
        to = '';
    }
    $('#filterFrom').val(from);
    $('#filterTo').val(to);
    loadSalesTable();
}

$(document).ready(function() {
    // Initial load
    loadSalesTable();
    // Real-time filtering
    $('#filterSearch').on('input', loadSalesTable);
    $('#filterStatus').on('change', loadSalesTable);
    $('#filterFrom, #filterTo').on('change', loadSalesTable);
    // Date range dropdown
    $('#dateRangeSelect').on('change', function() {
        setDateRange($(this).val());
    });
});

$(document).on('click', '.view-details', function() {
    var orderId = $(this).data('order-id');
    $.get('order-details.php', {id: orderId}, function(data) {
        $('#orderDetailsContent').html(data);
        var modal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
        modal.show();
    });
});

// Global chart variable to store the chart instance
var salesChart = null;

function updateChart(search, status, from, to) {
    // Show loading state
    var canvas = document.getElementById('salesChart');
    var ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#f8f9fa';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#003d7a';
    ctx.font = '16px Arial';
    ctx.textAlign = 'center';
    ctx.fillText('Loading chart data...', canvas.width / 2, canvas.height / 2);
    
    // Build query parameters
    var params = {};
    if (search) params.search = search;
    if (status) params.status = status;
    if (from) params.from = from;
    if (to) params.to = to;
    
    // Create query string
    var queryString = Object.keys(params).map(key => key + '=' + encodeURIComponent(params[key])).join('&');
    var url = 'admin-sales-chart-data.php' + (queryString ? '?' + queryString : '');
    
    fetch(url)
        .then(response => response.json())
        .then(chartData => {
            var ctx = document.getElementById('salesChart').getContext('2d');
            
            // Destroy existing chart if it exists
            if (salesChart) {
                salesChart.destroy();
            }
            
            // Create new chart
            salesChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'Sales (PHP)',
                        data: chartData.data,
                        borderColor: '#003d7a',
                        backgroundColor: 'rgba(0,61,122,0.08)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3,
                        pointBackgroundColor: '#003d7a',
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: { mode: 'index', intersect: false }
                    },
                    scales: {
                        x: { title: { display: true, text: 'Date' } },
                        y: { title: { display: true, text: 'Sales (PHP)' }, beginAtZero: true }
                    }
                }
            });
        })
        .catch(error => {
            console.error('Error updating chart:', error);
            // Show error state
            var ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#f8f9fa';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#dc3545';
            ctx.font = '14px Arial';
            ctx.textAlign = 'center';
            ctx.fillText('Error loading chart data', canvas.width / 2, canvas.height / 2);
        });
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initial chart load with no filters
    updateChart('', '', '', '');
});
</script> 