<?php
// Start the session (if not already started)
session_start();

// Include database connection
include('inc/userheader.php'); // Include your database connection

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit();
}

// Get the user ID from the session
$user_id = $_SESSION['id'];

// Prepare SQL to fetch the user's information
$sql = "SELECT username, email, contact FROM users WHERE id = ?";
$stmt = $mysql->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $username = mysqli_real_escape_string($mysql, $_POST['username']);
    $new_email = mysqli_real_escape_string($mysql, $_POST['email']);
    $new_contact = mysqli_real_escape_string($mysql, $_POST['contact']);
    $new_password = isset($_POST['password']) ? $_POST['password'] : null;

    // Start building the update query
    $update_sql = "UPDATE users SET username = ?, email = ?, contact = ?";
    $types = "ssi";
    $params = array($username, $new_email, $new_contact);

    // If a new password is provided, hash it and add to the update query
    if (!empty($new_password)) {
        $update_sql .= ", password = ?";
        $types .= "s";
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $params[] = $hashed_password;
    }

    // Finalizing the update query
    $update_sql .= " WHERE id = ?";
    $types .= "i";
    $params[] = $user_id;

    // Prepare the update statement
    $update_stmt = $mysql->prepare($update_sql);
    $update_stmt->bind_param($types, ...$params);
    
    if ($update_stmt->execute()) {
        $success_message = "Profile updated successfully!";
        $user['username'] = $username;
        $user['email'] = $new_email;
        $user['contact'] = $new_contact;
    } else {
        $error_message = "Error updating profile: " . $mysql->error;
    }

    $update_stmt->close();
}

$stmt->close();
?>


<!-- Main Content -->
<div class="container my-4">
    <div class="form-container">
        <h2 class="form-title">Profile Update</h2>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username"
                       value="<?php echo htmlspecialchars($user['username']); ?>">
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">New Password</label>
                <input type="password" class="form-control" id="password" name="password" 
                       placeholder="Leave blank to keep current password">
            </div>

            <div class="mb-3">
                <label for="contact" class="form-label">Contact Number</label>
                <input type="text" class="form-control" id="contact" name="contact" 
                       value="<?php echo htmlspecialchars($user['contact']); ?>" required>
            </div>

            <button type="submit" class="btn btn-primary px-5">Update Profile</button>
        </form>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
