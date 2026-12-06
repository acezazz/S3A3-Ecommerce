<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Categories</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/product.css">
</head>
<body>

<?php
require_once 'inc/config.php';

session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];

// Get categories for sidebar
$categories_result = $mysql->query("SELECT * FROM categories ORDER BY id");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Get products based on selected category
$category_id = isset($_GET['category']) ? $_GET['category'] : 1;
$stmt = $mysql->prepare("SELECT * FROM products WHERE category_id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$products_result = $stmt->get_result();
$products = $products_result->fetch_all(MYSQLI_ASSOC);

// Get current category name
$stmt = $mysql->prepare("SELECT name FROM categories WHERE id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$current_category_result = $stmt->get_result();
$current_category = $current_category_result->fetch_assoc();

// Get cart items
$cart_items_result = $mysql->query("SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id");
$cart_items = $cart_items_result->fetch_all(MYSQLI_ASSOC);

// Calculate cart total
$cart_total = array_reduce($cart_items, function($carry, $item) {
    return $carry + ($item['price'] * $item['quantity']);
}, 0);

// Get cart items count
$cart_count = array_reduce($cart_items, function($carry, $item) {
    return $carry + $item['quantity'];
}, 0);

// Handle add to cart action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = intval($_POST['quantity']);

    if ($quantity < 1) {
        $error_message = "Invalid quantity. Please enter a positive number.";
    } else {
        // Check if product has enough stock
        $stmt = $mysql->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        if ($product && $product['quantity'] >= $quantity) {
            // Check if product already in cart
            $stmt = $mysql->prepare("SELECT quantity FROM cart WHERE product_id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $cart_result = $stmt->get_result();
            $cart_item = $cart_result->fetch_assoc();

            $total_requested = $quantity + ($cart_item ? $cart_item['quantity'] : 0);

            if ($product['quantity'] >= $total_requested) {
                if ($cart_item) {
                    // Update existing cart item
                    $stmt = $mysql->prepare("UPDATE cart SET quantity = quantity + ? WHERE product_id = ?");
                    $stmt->bind_param("ii", $quantity, $product_id);
                } else {
                    // Add new cart item
                    $stmt = $mysql->prepare("INSERT INTO cart (product_id, quantity) VALUES (?, ?)");
                    $stmt->bind_param("ii", $product_id, $quantity);
                }
                $stmt->execute();
            } else {
                $error_message = "Not enough stock available. Available: " . $product['quantity'] . ", Requested: " . $total_requested;
            }
        } else {
            $error_message = "Not enough stock available. Available: " . ($product ? $product['quantity'] : 0) . ", Requested: " . $quantity;
        }
    }

    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Handle remove from cart action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_from_cart'])) {
    $cart_item_id = $_POST['cart_item_id'];

    $stmt = $mysql->prepare("DELETE FROM cart WHERE id = ?");
    $stmt->bind_param("i", $cart_item_id);
    $stmt->execute();

    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}
?>

<!-- Menu Sidebar -->
<div class="menu-toggle" id="menuToggle">
    <i class="fas fa-bars"></i>
</div>

<div class="cart-icon" id="cartIcon">
    <i class="fas fa-shopping-cart"></i>
    <span class="cart-count"><?php echo $cart_count; ?></span>
</div>

<div class="container">
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>Product Categories</h2>
        </div>
        <nav>
            <?php foreach($categories as $category): ?>
                <a href="?category=<?php echo $category['id']; ?>" 
                   class="nav-link <?php echo ($category_id == $category['id']) ? 'active' : ''; ?>">
                    <i class="fas fa-box"></i>
                    <span><?php echo $category['name']; ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- Product Display -->
    <div class="main-content">
        <h1><?php echo $current_category['name']; ?></h1>
        <div class="products-grid">
            <?php foreach($products as $product): ?>
                <div class="product-card" data-product-id="<?php echo $product['id']; ?>">
                    <img src="img/Products/<?php echo $product['image']; ?>" 
                         alt="<?php echo $product['name']; ?>" 
                         class="product-image">
                    <div class="product-info">
                        <div class="product-name"><?php echo $product['name']; ?></div>
                        <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                        <div class="product-stock">
                            <span class="stock-badge <?php echo ($product['quantity'] > 0) ? 'in-stock' : 'out-of-stock'; ?>">
                                <?php echo ($product['quantity'] > 0) ? 'In Stock: ' . $product['quantity'] : 'Out of Stock'; ?>
                            </span>
                        </div>
                        <p class="text-align-right">Click to view details</p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Product Modal -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2 id="modalProductName"></h2>
        <img id="modalProductImage" src="" alt="" style="max-width: 100%; height: auto;">
        <p id="modalProductDescription"></p>
        <p id="modalProductPrice"></p>
        <p id="modalProductStock"></p>
        <form id="addToCartForm" method="POST">
            <input type="hidden" name="product_id" id="modalProductId">
            <label for="quantity">Quantity:</label>
            <input type="number" id="quantity" name="quantity" value="1" min="1">
            <button type="submit" name="add_to_cart" id="addToCartBtn">Add to Cart</button>
        </form>
    </div>
</div>

<!-- Sidebar Cart, Checked-Out, Return -->
<div id="cartSidebar" class="cart-sidebar">
    <div class="cart-header">
        Your Cart
        <span class="close" id="closeCart">&times;</span>
    </div>
    <div class="cart-items">
        <?php foreach($cart_items as $item): ?>
            <div class="cart-item">
                <img src="img/Products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="cart-item-image">
                <div class="cart-item-details">
                    <div class="cart-item-name"><?php echo $item['name']; ?></div>
                    <div class="cart-item-price">₱<?php echo number_format($item['price'], 2); ?></div>
                    <div class="cart-item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                </div>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="cart_item_id" value="<?php echo $item['id']; ?>">
                    <button type="submit" name="remove_from_cart" class="cart-item-remove">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="cart-total">
        Total: ₱<?php echo number_format($cart_total, 2); ?>
    </div>
    <div class="cart-actions">
        <a href="checkout.php" class="checkout-button">Proceed to Checkout</a>
    </div>
    <div class="cart-actions">
        <a href="index.php" class="checkout-button">Return Home</a>
    </div>
</div>

<!----- FUNCTIONALITIES------> 
<script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const modal = document.getElementById('productModal');
        const closeBtn = document.getElementsByClassName('close')[0];
        const productCards = document.querySelectorAll('.product-card');
        const modalProductName = document.getElementById('modalProductName');
        const modalProductImage = document.getElementById('modalProductImage');
        const modalProductDescription = document.getElementById('modalProductDescription');
        const modalProductPrice = document.getElementById('modalProductPrice');
        const modalProductStock = document.getElementById('modalProductStock');
        const modalProductId = document.getElementById('modalProductId');
        const quantityInput = document.getElementById('quantity');
        const addToCartBtn = document.getElementById('addToCartBtn');
        const cartIcon = document.getElementById('cartIcon');
        const cartSidebar = document.getElementById('cartSidebar');
        const closeCart = document.getElementById('closeCart');

        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });

        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
            }
        });

        // Product modal functionality
        productCards.forEach(card => {
            card.addEventListener('click', () => {
                const productId = card.getAttribute('data-product-id');
                const productName = card.querySelector('.product-name').textContent;
                const productImage = card.querySelector('.product-image').src;
                const productPrice = card.querySelector('.product-price').textContent;
                const productStock = card.querySelector('.stock-badge').textContent;

                modalProductName.textContent = productName;
                modalProductImage.src = productImage;
                modalProductImage.alt = productName;
                modalProductPrice.textContent = productPrice;
                modalProductStock.textContent = productStock;
                modalProductId.value = productId;

                // Enable/disable add to cart button based on stock
                if (productStock.includes('Out of Stock')) {
                    addToCartBtn.disabled = true;
                    addToCartBtn.textContent = 'Out of Stock';
                    quantityInput.disabled = true;
                } else {
                    addToCartBtn.disabled = false;
                    addToCartBtn.textContent = 'Add to Cart';
                    quantityInput.disabled = false;
                    
                    // Set max quantity based on available stock (no hard limit)
                    const stockNumber = parseInt(productStock.match(/\d+/)[0]);
                    quantityInput.max = stockNumber;
                    quantityInput.min = 1;
                    quantityInput.value = 1;
                }

                modal.style.display = "block";
            });
        });

        closeBtn.onclick = () => {
            modal.style.display = "none";
        };

        window.onclick = (event) => {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        };

        // Prevent negative or zero quantity in input
        quantityInput.addEventListener('input', function() {
            if (this.value < 1) {
                this.value = 1;
            }
            if (parseInt(this.value) > parseInt(this.max)) {
                this.value = this.max;
            }
        });

        // Cart sidebar functionality
        cartIcon.addEventListener('click', () => {
            cartSidebar.classList.add('active');
        });

        closeCart.addEventListener('click', () => {
            cartSidebar.classList.remove('active');
        });

        // Close cart sidebar when clicking outside
        document.addEventListener('click', (e) => {
            if (!cartSidebar.contains(e.target) && !cartIcon.contains(e.target)) {
                cartSidebar.classList.remove('active');
            }
        });
    </script>

</body>
</html>
