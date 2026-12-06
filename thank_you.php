<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>S3A3 - Order Confirmation - Thank You!</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php 

session_start(); // Start the session

// Check if user is logged in, if not, redirect to login page
if (!isset($_SESSION['id'])) {  // Assuming user id is stored in session after login
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];  // Use user_id from session

?>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
            color: #333;
        }
        .container {
            max-width: 800px;
            margin: auto;
            background: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        h1 {
            color: #2c3e50;
        }
        .confirmation-message {
            font-size: 1.2em;
            margin: 20px 0;
        }
        .order-number {
            font-weight: bold;
            color: #2980b9;
        }
        .icon {
            font-size: 4em;
            color: #27ae60;
            margin-bottom: 20px;
        }
        .button {
            display: inline-block;
            background: #3498db;
            color: #fff;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }
        .button:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <i class="fas fa-check-circle icon" aria-hidden="true"></i>
        <h1>Thank You for Your Purchase!</h1>
        <p class="confirmation-message">Your order is being processed.</p>
        <p>Order Number: <span class="order-number"><?php echo isset($_GET['order_id']) ? htmlspecialchars($_GET['order_id']) : 'N/A'; ?></span></p>
        <a href="index.php" class="button">Continue</a>
    </div>
</body>
</html>