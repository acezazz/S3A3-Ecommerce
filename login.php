<?php
include('inc/config.php');

if (isset($_SESSION['id'])) {
    header("Location: index.php");
    exit();
}

$login_message = '';
$login_status = '';

if (isset($_POST['submit'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Check if the username exists in the database
    $check_user = "SELECT * FROM users WHERE username = ?";
    $stmt = $mysql->prepare($check_user);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verify the password
        if (password_verify($password, $user['password'])) {
            // Login success
            $_SESSION['id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $login_status = 'success';
            $login_message = 'Login Success! Redirecting...';
        } else {
            // Incorrect password
            $login_status = 'error';
            $login_message = 'Login Failed! Check your credentials.';
        }
    } else {
        // Username not found
        $login_status = 'error';
        $login_message = 'Username not found! Please register.';
    }

    $stmt->close();
    $mysql->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - S3A3 Construction Supply</title>
    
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
    <link rel="stylesheet" href="css/auth-forms.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #003d7a 0%, #00509d 100%);
            min-height: 100vh;
            font-family: 'Roboto', sans-serif;
        }
        
        .customer-login-header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1rem 0;
        }
        
        .customer-login-header .navbar-brand {
            color: white !important;
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .customer-login-header .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            transition: color 0.3s ease;
        }
        
        .customer-login-header .nav-link:hover {
            color: #ffd60a !important;
        }
        
        .auth-container {
            min-height: calc(100vh - 100px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        
        .auth-card.customer {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 61, 122, 0.3);
            border-radius: 15px;
            overflow: hidden;
        }
        
        .auth-card.customer .card-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 1.5rem;
            text-align: center;
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .auth-btn.customer {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }
        
        .auth-btn.customer:hover {
            background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
            color: white;
        }
        
        .auth-link.customer {
            color: #28a745;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .auth-link.customer:hover {
            color: #20c997;
        }
        
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <!-- Customer Login Header -->
    <nav class="navbar navbar-expand-lg customer-login-header">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-building me-2"></i>S3A3 Construction Supply
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="register.php">
                    <i class="bi bi-person-plus me-1"></i>Register
                </a>
                <a class="nav-link" href="admin/admin-login.php">
                    <i class="bi bi-shield-lock me-1"></i>Admin Login
                </a>
            </div>
        </div>
    </nav>

<div class="container auth-container">
    <div class="card auth-card customer">
        <div class="card-header">
            <i class="fas fa-sign-in-alt me-2"></i>Customer Login
        </div>
        <div class="card-body">
            <form method="POST" class="auth-form">
                <div class="mb-4">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" placeholder="Enter username" class="form-control form-control-lg" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" placeholder="Enter password" class="form-control form-control-lg" required>
                </div>
                <div class="text-center mt-5">
                    <button type="submit" name="submit" class="btn auth-btn customer">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </button>
                </div>
                <div class="text-center mt-4">
                    <a href="register.php" class="auth-link customer">
                        <i class="fas fa-user-plus me-1"></i>Create New Account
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
        window.location.href = 'index.php';
        <?php endif; ?>
    });
<?php endif; ?>
</script>

</body>
</html>

<?php include('inc/footer.php'); ?>
