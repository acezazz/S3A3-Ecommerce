<?php
include('inc/defaultheader.php'); // Include your header
?>

    <link rel="stylesheet" href="css/auth-forms.css">

<div class="container auth-container">
    <?php
   session_start(); // Start the session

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

                // Success login message
                echo '<script type="text/javascript">
                        Swal.fire({
                            position: "center", 
                            icon: "success",
                            title: "Login Success! Redirecting to Admin Panel..",
                            showConfirmButton: false,
                            timer: 2500
                        });
                      </script>';
                echo '<meta http-equiv="refresh" content="3;url=admin-dashboard.php">'; // Redirect after 3 seconds
            } else {
                // Incorrect password message
                echo '<script type="text/javascript">
                        Swal.fire({
                            position: "center",
                            icon: "error",
                            text: "Incorrect password. Please try again.",
                            timer: 2500
                        });
                      </script>';
                echo '<meta http-equiv="refresh" content="1;url=admin-login.php">'; // Redirect back to login page
            }
        } else {
            // User doesn't exist
            echo '<script type="text/javascript">
                    Swal.fire({
                        position: "center",
                        icon: "error",
                        text: "Admin user not found. Please check your credentials.",
                        timer: 2500
                    });
                  </script>';
            echo '<meta http-equiv="refresh" content="1;url=admin-login.php">'; // Redirect back to login page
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
                    <a href="login.php" class="auth-link admin">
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

</body>
</html>

<?php include('inc/footer.php'); ?>
