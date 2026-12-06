<?php 
include('inc/config.php');

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];

include('inc/userheader.php'); 
?>

<body>
  <div class="container-fluid p-0">
    <section class="hero min-vh-100 d-flex align-items-center text-center">
      <div class="container">
        <div class="row">
          <div class="col-12">
            <h1 class="fw-bold display-1">Welcome to S3A3 Hardware Supply</h1>
            <h5 class="text-dark mt-3 mb-4">Your trusted partner for all construction needs</h5>
            <a href="user/product.php" class="btn px-5 btn-primary">Shop Now</a>
          </div>
        </div>
      </div>
    </section>
  </div>

  <?php include('inc/footer.php'); ?>
</body>
</html>

