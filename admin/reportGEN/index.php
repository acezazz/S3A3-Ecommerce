<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report Export</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body {
            background: #f6f8fa;
            font-family: 'Roboto', Arial, sans-serif;
        }
        .admin-header {
            color: #fff;
            background: #003d7a;
            border-radius: 0 0 18px 18px;
            padding: 2rem 1rem 1.5rem 1rem;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        }
        .admin-btn {
            background: #003d7a;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .admin-btn:hover {
            background: #002b57;
            color: #fff;
        }
        .card, .filter-card {
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
        }
        .filter-card {
            padding: 1.5rem 1rem;
            margin-bottom: 1.5rem;
        }
        .filter-card .form-label {
            color: #003d7a;
            font-weight: 600;
        }
        .preview-table th {
            background: #003d7a;
            color: #fff;
        }
        .preview-table td, .preview-table th {
            vertical-align: middle;
        }
        .btn:focus, .form-control:focus, .form-select:focus {
            box-shadow: 0 0 0 0.2rem rgba(0,61,122,0.15) !important;
            border-color: #003d7a !important;
        }
        @media (max-width: 768px) {
            .admin-header {
                padding: 1.2rem 0.5rem 1rem 0.5rem;
            }
        }
    </style>
</head>
<body class="container py-4">
    <div class="d-flex align-items-center mb-2">
        <a href="../admin-sales.php" class="btn admin-btn me-3">&larr; Back to Sales</a>
        <div class="admin-header flex-grow-1 mb-0">
            <h1 class="mb-0">Sales Report Export</h1>
            <p class="mb-0">Export your sales data with custom date filters</p>
        </div>
    </div>
    <div class="card shadow-sm mb-4 filter-card">
        <div class="card-body">
            <form id="reportFilterForm" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="dateRangeSelect" class="form-label">Date Range</label>
                    <select class="form-select" id="dateRangeSelect">
                        <option value="all">All Time</option>
                        <option value="week">This Week</option>
                        <option value="month">This Month</option>
                        <option value="year">This Year</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="fromDate" class="form-label">Starting Date</label>
                    <input type="date" class="form-control" id="fromDate" name="from" disabled>
                </div>
                <div class="col-md-3">
                    <label for="toDate" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="toDate" name="to" disabled>
                </div>
                <div class="col-md-2">
                    <label for="fileType" class="form-label">File Type</label>
                    <select class="form-select" id="fileType" required>
                        <option value="PDF">PDF</option>
                        <option value="XLSX">XLSX</option>
                        <option value="XLS">XLS</option>
                        <option value="CSV">CSV</option>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn admin-btn" id="generateReportBtn">Generate</button>
                </div>
            </form>
        </div>
    </div>
    <div id="reportMessage"></div>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="mb-3" style="color:#003d7a; font-weight:600;">Preview</h5>
            <div class="table-responsive">
                <table class="table table-bordered preview-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer Name</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Payment Method</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="previewTableBody">
                        <tr><td colspan="6" class="text-center text-muted">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div id="downloadSection" class="text-center mb-4" style="display:none;">
        <a href="#" id="downloadLink" class="btn admin-btn" download>Download Report</a>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script>
    function getDateRange(range) {
        const today = new Date();
        let from = '';
        let to = '';
        if (range === 'week') {
            const first = today.getDate() - today.getDay() + 1;
            const last = first + 6;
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
        return {from, to};
    }
    function loadPreviewTable() {
        let range = $('#dateRangeSelect').val();
        let from = $('#fromDate').val();
        let to = $('#toDate').val();
        if (range !== 'custom') {
            const dates = getDateRange(range);
            from = dates.from;
            to = dates.to;
        }
        $.get('php/getOrders.php', {
            from: from,
            to: to
        }, function(data) {
            $('#previewTableBody').html(data);
        });
    }
    $(document).ready(function() {
        loadPreviewTable();
        $('#dateRangeSelect').on('change', function() {
            const range = $(this).val();
            if (range === 'custom') {
                $('#fromDate, #toDate').prop('disabled', false);
            } else {
                $('#fromDate, #toDate').prop('disabled', true);
                const dates = getDateRange(range);
                $('#fromDate').val(dates.from);
                $('#toDate').val(dates.to);
            }
            loadPreviewTable();
        });
        $('#fromDate, #toDate').on('change', loadPreviewTable);
        $('#reportFilterForm').on('submit', function(e) {
            e.preventDefault();
            $('#reportMessage').html('');
            $('#downloadSection').hide();
            let fileType = $('#fileType').val();
            let range = $('#dateRangeSelect').val();
            let from = $('#fromDate').val();
            let to = $('#toDate').val();
            if (range !== 'custom') {
                const dates = getDateRange(range);
                from = dates.from;
                to = dates.to;
            }
            $.post('php/createReport.php', {
                fileType: fileType,
                from: from,
                to: to
            }, function(response, status) {
                if (status === 'success' && response !== 'false') {
                    $('#downloadLink').attr('href', response);
                    $('#downloadSection').show();
                } else {
                    $('#reportMessage').html('<div class="alert alert-danger">No data found for the selected range.</div>');
                }
            });
        });
    });
    </script>
</body>
</html>


