<?php 
require_once __DIR__ . '/config.php'; 
require_once __DIR__ . '/session_security.php';
initSecureSession();

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

// Check session timeout
if (!checkSessionTimeout()) {
    header("Location: ../login.php?timeout=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>S3A3 Construction Supply</title>

<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&family=Montserrat:wght@300;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Merienda&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.min.css">

<!-- Custom CSS -->
<link rel="stylesheet" href="../css/styles.css">
<link rel="stylesheet" href="../css/login.css">

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.all.min.js"></script>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark py-2" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
    <div class="container">
      <a class="navbar-brand fw-bold fs-5" href="../index.php">
        <i class="bi bi-tools me-2"></i>S3A3 Construction Supply
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <a class="nav-link py-2" href="../user/product.php">
              <i class="bi bi-cart3 me-1"></i>Products
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link py-2" href="../user/user_panel.php">
              <i class="bi bi-person-circle me-1"></i>My Orders
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link py-2" href="../user/user_edit.php">
              <i class="bi bi-gear me-1"></i>Account
            </a>
          </li>
          <li class="nav-item">
            <form method="POST" action="../logout.php" class="d-inline">
              <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
              <button type="submit" class="nav-link btn btn-link text-white py-2">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
              </button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  </nav>