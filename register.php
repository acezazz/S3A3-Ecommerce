<?php
include('inc/config.php');

// Handle form submission via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
   

    $response = [
        'status' => 'error',
        'message' => ''
    ];

    // Sanitize and validate inputs
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password']; // Keep raw password 
    $contact = filter_input(INPUT_POST, 'contact', FILTER_SANITIZE_STRING);

    
    $errors = [];

   
    if (empty($username) || strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters long.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    // Contact number validation - must be exactly 11 digits
    if (empty($contact)) {
        $errors[] = "Contact number is required.";
    } elseif (!preg_match('/^[0-9]{11}$/', $contact)) {
        $errors[] = "Contact number must be exactly 11 digits (numbers only).";
    }
    // Check if username or email already exists
    if (empty($errors)) {
        try {
            // Check for existing username
            $stmt = $mysql->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = "Username already exists.";
            }
            $stmt->close();

            // Check for existing email
            $stmt = $mysql->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = "Email already registered.";
            }
            $stmt->close();
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Prepare SQL 
            $stmt = $mysql->prepare("INSERT INTO users (username, email, password, contact) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed_password, $contact);

            if ($stmt->execute()) {
                $response['status'] = 'success';
                $response['message'] = 'Registration Successful!';
            } else {
                $response['message'] = 'Registration Failed. Please try again.';
            }

            $stmt->close();
        } catch (Exception $e) {
            $response['message'] = "Registration error: " . $e->getMessage();
        }
    } else {
        // Combine error messages
        $response['message'] = implode("<br>", $errors);
    }

    // Send JSON response
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - S3A3 Construction Supply</title>
    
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
        
        .customer-register-header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1rem 0;
        }
        
        .customer-register-header .navbar-brand {
            color: white !important;
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .customer-register-header .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            transition: color 0.3s ease;
        }
        
        .customer-register-header .nav-link:hover {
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
            max-width: 800px;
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
        
        .invalid-feedback {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .was-validated .form-control:invalid {
            border-color: #dc3545;
        }
        
        .was-validated .form-control:valid {
            border-color: #28a745;
        }
    </style>
</head>
<body>
    <!-- Customer Registration Header -->
    <nav class="navbar navbar-expand-lg customer-register-header">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-building me-2"></i>S3A3 Construction Supply
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="login.php">
                    <i class="bi bi-person-circle me-1"></i>Login
                </a>
                <a class="nav-link" href="admin/admin-login.php">
                    <i class="bi bi-shield-lock me-1"></i>Admin Login
                </a>
            </div>
        </div>
    </nav>

    <!-- Registration Form -->
    <div class="container auth-container">
        <div class="card auth-card customer">
            <div class="card-header">
                <i class="fas fa-user-plus me-2"></i>Customer Registration Form
            </div>
            <div class="card-body">
                <form id="registrationForm" novalidate class="auth-form">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" placeholder="Enter your username" 
                                   class="form-control form-control-lg" required minlength="3">
                            <div class="invalid-feedback">
                                Please enter a valid username (at least 3 characters).
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" placeholder="Enter a valid email" 
                                   class="form-control form-control-lg" required>
                            <div class="invalid-feedback">
                                Please enter a valid email address.
                            </div>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" placeholder="Enter password (At least 8 chars long)" 
                                   class="form-control form-control-lg" required minlength="8">
                            <div class="invalid-feedback">
                                Password must be at least 8 characters long.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="contact" class="form-label">Contact</label>
                            <input type="tel" id="contact" name="contact" placeholder="Enter 11-digit contact number" 
                                   class="form-control form-control-lg" required pattern="[0-9]{11}" maxlength="11" minlength="11">
                            <div class="invalid-feedback">
                                Please enter exactly 11 digits for contact number.
                            </div>
                        </div>
                    </div>
                    <div class="text-center mt-5">
                        <button type="submit" id="submitBtn" class="btn auth-btn customer">
                            <i class="fas fa-user-plus me-2"></i>Create Account
                        </button>
                    </div>
                    <div class="text-center mt-4">
                        <a href="login.php" class="auth-link customer">
                            <i class="fas fa-sign-in-alt me-1"></i>Already have an account? Login
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap 5 JS (CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS (CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.5/dist/sweetalert2.all.min.js"></script>

    <script>
    $(document).ready(function() {
        // Bootstrap form validation
        var form = document.getElementById('registrationForm');
        
        $('#registrationForm').on('submit', function(e) {
            e.preventDefault();

            // Check Bootstrap form validity
            if (!form.checkValidity()) {
                e.stopPropagation();
                form.classList.add('was-validated');
                return;
            }

            // Prepare form data
            var formData = new FormData(this);
            formData.append('action', 'register');

            // AJAX submission
            $.ajax({
                url: '',  // Same page handles the request
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        Swal.fire({
                            position: "center",
                            icon: "success",
                            title: response.message,
                            showConfirmButton: false,
                            timer: 2500
                        }).then(() => {
                            window.location.href = 'login.php';
                        });
                    } else {
                        Swal.fire({
                            position: "center",
                            icon: "error",
                            title: "Registration Failed",
                            html: response.message,
                            timer: 3000
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        position: "center",
                        icon: "error",
                        title: "Error",
                        text: "An error occurred. Please try again.",
                        timer: 3000
                    });
                }
            });
        });

        // Contact number validation - only allow digits
        $('#contact').on('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
    </script>

</body>
</html>

<?php include('inc/footer.php'); ?>
