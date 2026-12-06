<?php
require('inc/links.php');
require('db_connect.php');
include('inc/userheader.php'); 

session_start();
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];

$sql = "SELECT o.*, 
               GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') AS items,
               o.order_proof
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE u.id = ? 
        GROUP BY o.id
        ORDER BY o.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Panel - My Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
    <div class="min-h-screen bg-gray-100">
        <div class="py-8">
            <h1 class="text-3xl font-bold mb-6 text-center">My Orders</h1>
            
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <?php if ($result->num_rows == 0): ?>
                    <div class="bg-white p-6 rounded-lg shadow text-center">
                        <p class="text-gray-600">You haven't placed any orders yet.</p>
                    </div>
                <?php else: ?>
                    <div class="bg-white rounded-lg shadow overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items Ordered</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Method</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ordered At</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Delivery Proof</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($row['id']); ?></td>
                                        <td class="px-3 py-4 text-sm"><?php echo htmlspecialchars($row['items']); ?></td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm">₱<?php echo htmlspecialchars($row['total_amount']); ?></td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($row['payment_method']); ?></td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                <?php echo match($row['status']) {
                                                    'Pending' => 'bg-red-100 text-red-800',
                                                    'Processing' => 'bg-yellow-100 text-yellow-800',
                                                    'Shipped' => 'bg-blue-100 text-blue-800',
                                                    'Delivered' => 'bg-green-100 text-green-800',
                                                    default => 'bg-gray-100 text-gray-800'
                                                }; ?>">
                                                <?php echo htmlspecialchars($row['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm">
                                            <?php echo date('Y-m-d H:i:s', strtotime($row['created_at'])); ?>
                                        </td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm">
                                            <?php if ($row['status'] === 'Delivered' && $row['order_proof']): ?>
                                                <a href="<?php echo htmlspecialchars($row['order_proof']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800">View Proof</a>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm">
                                            <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded mr-2 edit-user" data-user-id="<?php echo htmlspecialchars($user_id); ?>">
                                                Edit Info
                                            </button>
                                            <?php if ($row['status'] === 'Pending' || $row['status'] === 'Processing'): ?>
                                                <button class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded cancel-order" data-order-id="<?php echo htmlspecialchars($row['id']); ?>">
                                                    Cancel Order
                                                </button>
                                            <?php else: ?>
                                                <span class="text-gray-500">
                                                    <?php
                                                    echo ($row['status'] === 'Shipped' || $row['status'] === 'Delivered') 
                                                        ? "Cannot cancel (" . htmlspecialchars($row['status']) . ")" 
                                                        : "";
                                                    ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Edit User Info
        document.querySelectorAll('.edit-user').forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                window.location.href = `user_edit.php?id=${userId}`;
            });
        });

        // Cancel Order
document.querySelectorAll('.cancel-order').forEach(button => {
    button.addEventListener('click', function() {
        const orderId = this.getAttribute('data-order-id');
        
        // SweetAlert Confirmation
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, cancel it!"
        }).then((result) => {
            if (result.isConfirmed) {
                // Proceed with cancellation after user confirms
                fetch('cancel_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `order_id=${orderId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Success Message
                        Swal.fire({
                            title: "Cancelled!",
                            text: "The order has been cancelled successfully.",
                            icon: "success"
                        });

                        // Remove the row from the table
                        this.closest('tr').remove();
                    } else {
                        // Failure Message
                        Swal.fire({
                            title: "Error!",
                            text: "Failed to cancel order: " + data.message,
                            icon: "error"
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        title: "Error!",
                        text: "An error occurred while cancelling the order.",
                        icon: "error"
                    });
                });
            }
        });
    });
});

    });
    </script>
</body>
</html>

<?php 
$stmt->close();
$conn->close(); 
include('inc/footer.php'); 
?>

