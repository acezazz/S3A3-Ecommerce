<?php include('config.php'); ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>S3A3 Construction Supply</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&family=Montserrat:wght@300;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">    
<link href="https://fonts.googleapis.com/css2?family=Merienda&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="../css/styles.css">

<style>
/* Admin Header Styles */
.navbar {
    box-shadow: 0 2px 10px rgba(0, 61, 122, 0.2);
    padding: 15px 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    background: linear-gradient(135deg, #003d7a 0%, #00509d 100%) !important;
}

.navbar-brand {
    font-size: 1.5rem;
    font-weight: 700;
    transition: all 0.3s ease;
    color: white !important;
}

.navbar-brand:hover {
    transform: scale(1.05);
    color: #ffd60a !important;
}

.navbar-nav .nav-link {
    font-weight: 500;
    padding: 8px 16px !important;
    margin: 0 5px;
    border-radius: 8px;
    transition: all 0.3s ease;
    position: relative;
    color: white !important;
    font-size: 16px;
}

.navbar-nav .nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1);
    transform: translateY(-2px);
    color: #ffd60a !important;
}

.navbar-nav .nav-link.active {
    background-color: rgba(255, 255, 255, 0.2);
    font-weight: 600;
}

.navbar-toggler {
    border: 2px solid rgba(255, 255, 255, 0.5);
    padding: 4px 8px;
}

.navbar-toggler:focus {
    box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
}

.navbar-toggler-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.8%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
}

/* Admin specific styles */
.navbar-nav .nav-link i {
    margin-right: 5px;
}

/* Responsive adjustments */
@media (max-width: 991.98px) {
    .navbar-nav {
        text-align: center;
        margin-top: 15px;
    }
    
    .navbar-nav .nav-link {
        margin: 5px 0;
        padding: 12px 20px !important;
    }
}

/* Ensure proper spacing */
.container-fluid {
    padding-left: 1rem;
    padding-right: 1rem;
}

/* Fix navbar collapse */
.navbar-collapse {
    justify-content: flex-end;
}

/* Admin dashboard specific */
body {
    background-color: #f8f9fa;
    font-family: 'Roboto', sans-serif;
}

/* Ensure text colors are visible */
.text-white {
    color: white !important;
}

.fw-bold {
    font-weight: bold !important;
}
</style>


<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.min.css">

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.all.min.js"></script>


</head>

<body>
  <nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">
      <a class="navbar-brand text-white fw-bold">
        <i class="fas fa-building me-2"></i>S3A3 Construction Supply
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <a class="nav-link text-white" href="admin-product-management.php">
              <i class="fas fa-boxes me-1"></i>Inventory
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-white" href="admin-dashboard.php">
              <i class="fas fa-chart-line me-1"></i>Order Dashboard
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-white" href="admin-sales.php">
              <i class="fas fa-chart-bar me-1"></i>Sales Report
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-white" href="../logout.php">
              <i class="fas fa-sign-out-alt me-1"></i>Logout
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>
</body>
