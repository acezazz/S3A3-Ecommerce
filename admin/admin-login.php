<?php
include('../inc/config.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - S3A3 Construction Supply</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&family=Montserrat:wght@300;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Merienda&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/auth-forms.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
            min-height: 100vh;
            font-family: 'Roboto', sans-serif;
        }
        
        .admin-login-header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1rem 0;
        }
        
        .admin-login-header .navbar-brand {
            color: white !important;
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .admin-login-header .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            transition: color 0.3s ease;
        }
        
        .admin-login-header .nav-link:hover {
            color: #ffd60a !important;
        }
        
        .auth-container {
            min-height: calc(100vh - 100px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        
        .auth-card.admin {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 61, 122, 0.3);
            border-radius: 15px;
            overflow: hidden;
        }
        
        .auth-card.admin .card-header {
            background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
            color: white;
            border: none;
            padding: 1.5rem;
            text-align: center;
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .auth-btn.admin {
            background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 61, 122, 0.3);
        }
        
        .auth-btn.admin:hover {
            background: linear-gradient(135deg, #002a5a 0%, #003d7a 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 61, 122, 0.4);
            color: white;
        }
        
        .auth-link.admin {
            color: #003d7a;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .auth-link.admin:hover {
            color: #00509d;
        }
        
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #003d7a;
            box-shadow: 0 0 0 0.2rem rgba(0, 61, 122, 0.25);
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <!-- Admin Login Header -->
    <nav class="navbar navbar-expand-lg admin-login-header">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-building me-2"></i>S3A3 Construction Supply
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../login.php">
                    <i class="bi bi-person-circle me-1"></i>Customer Login
                </a>
                <a class="nav-link" href="../register.php">
                    <i class="bi bi-person-plus me-1"></i>Register
                </a>
            </div>
        </div>
    </nav>

<div class="container auth-container">
    <?php
    $login_message = '';
    $login_status = '';

    // Check if the form is submitted
    if (isset($_POST['submit'])) {
        $admin_user = $_POST['admin_user']; // Get the admin username
        $admin_password = $_POST['admin_password']; // Get the admin password

        // Check if the username exists in the database
        $check_admin = "SELECT * FROM `admins` WHERE `admin_user` = ?"; // Prepare query to check user
        $stmt = $mysql->prepare($check_admin);
        $stmt->bind_param("s", $admin_user); // Bind the admin username
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) { // If the user exists
            $user = $result->fetch_assoc(); // Fetch user data
            
            // Verify the password using password_verify
            if (password_verify($admin_password, $user['admin_password'])) { // Check if password matches
                $_SESSION['admin_user'] = $user['admin_user']; // Store session variables
                $login_status = 'success';
                $login_message = 'Login Success! Redirecting to Admin Panel..';
            } else {
                // Incorrect password message
                $login_status = 'error';
                $login_message = 'Incorrect password. Please try again.';
            }
        } else {
            // User doesn't exist
            $login_status = 'error';
            $login_message = 'Admin user not found. Please check your credentials.';
        }
        $stmt->close();
        $mysql->close();
    }
    ?>

    <div class="card auth-card admin">
        <div class="card-header">
            <i class="fas fa-user-shield me-2"></i>Admin Login
        </div>
        <div class="card-body">
            <form method="POST" class="auth-form">
                <div class="mb-4">
                    <label class="form-label">Admin Username</label>
                    <input type="text" name="admin_user" placeholder="Enter admin username" class="form-control form-control-lg" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Admin Password</label>
                    <input type="password" name="admin_password" placeholder="Enter admin password" class="form-control form-control-lg" required>
                </div>
                <div class="text-center mt-5">
                    <button type="submit" name="submit" class="btn auth-btn admin">
                        <i class="fas fa-sign-in-alt me-2"></i>Admin Login
                    </button>
                </div>
                <div class="text-center mt-4">
                    <a href="../login.php" class="auth-link admin">
                        <i class="fas fa-arrow-left me-1"></i>Back to Customer Login
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Include SweetAlert CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.2/dist/sweetalert2.all.min.js"></script>

<script>
<?php if ($login_status && $login_message): ?>
    Swal.fire({
        position: "center",
        icon: "<?= $login_status ?>",
        <?php if ($login_status === 'success'): ?>
        title: "<?= $login_message ?>",
        showConfirmButton: false,
        timer: 2500
        <?php else: ?>
        text: "<?= $login_message ?>",
        timer: 2500
        <?php endif; ?>
    }).then(() => {
        <?php if ($login_status === 'success'): ?>
        window.location.href = 'admin-dashboard.php';
        <?php endif; ?>
    });
<?php endif; ?>
</script>

</body>
</html>

<?php include('../inc/footer.php'); ?>
