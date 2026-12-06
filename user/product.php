<?php
require_once '../inc/config.php';

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['id'];

// Handle add to cart action - MUST be before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = intval($_POST['quantity']);

    if ($quantity >= 1) {
        // Check if product has enough stock
        $stmt = $mysql->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        if ($product && $product['quantity'] >= $quantity) {
            // Check if product already in cart
            $stmt = $mysql->prepare("SELECT quantity FROM cart WHERE product_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $product_id, $user_id);
            $stmt->execute();
            $cart_result = $stmt->get_result();
            $cart_item = $cart_result->fetch_assoc();

            $total_requested = $quantity + ($cart_item ? $cart_item['quantity'] : 0);

            if ($product['quantity'] >= $total_requested) {
                if ($cart_item) {
                    // Update existing cart item
                    $stmt = $mysql->prepare("UPDATE cart SET quantity = quantity + ? WHERE product_id = ? AND user_id = ?");
                    $stmt->bind_param("iii", $quantity, $product_id, $user_id);
                } else {
                    // Add new cart item
                    $stmt = $mysql->prepare("INSERT INTO cart (product_id, quantity, user_id) VALUES (?, ?, ?)");
                    $stmt->bind_param("iii", $product_id, $quantity, $user_id);
                }
                $stmt->execute();
            }
        }
    }

    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Handle remove from cart action - MUST be before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_from_cart'])) {
    $cart_item_id = $_POST['cart_item_id'];

    $stmt = $mysql->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_item_id, $user_id);
    $stmt->execute();

    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

include('../inc/userheader.php');
?>

<link rel="stylesheet" href="../css/product.css">

<style>
    body {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        font-family: 'Roboto', sans-serif;
    }
    
    .page-header {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        padding: 0.5rem 0.5rem;
        margin-bottom: 1rem;
        border-radius: 0 0 8px 8px;
        min-height: unset;
    }
    .page-header h4, .page-header h5, .page-header h1 {
        margin-bottom: 0.2rem;
        font-size: 1.25rem;
        font-weight: 600;
    }
    .page-header small {
        font-size: 0.9rem;
    }
    
    .page-header .form-control,
    .page-header .form-select {
        border: none;
        border-radius: 6px;
        padding: 8px 12px;
        font-size: 0.85rem;
    }
    
    .page-header .btn {
        border-radius: 6px;
        padding: 8px 12px;
        font-size: 0.85rem;
    }
    
    .page-header .input-group {
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    
    .page-header .form-select {
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
</style>

<?php
// Get categories for sidebar
$categories_result = $mysql->query("SELECT * FROM categories ORDER BY id");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Get products based on selected category
$category_id = isset($_GET['category']) ? $_GET['category'] : 'all';

if ($category_id === 'all') {
    // Get all products
    $products_result = $mysql->query("SELECT * FROM products ORDER BY name");
    $products = $products_result->fetch_all(MYSQLI_ASSOC);
    $current_category = ['name' => 'All Items'];
} else {
    // Get products for specific category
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
}

// Get cart items
$cart_items_result = $mysql->query("SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = $user_id");
$cart_items = $cart_items_result->fetch_all(MYSQLI_ASSOC);

// Calculate cart total
$cart_total = array_reduce($cart_items, function($carry, $item) {
    return $carry + ($item['price'] * $item['quantity']);
}, 0);

// Get cart items count
$cart_count = array_reduce($cart_items, function($carry, $item) {
    return $carry + $item['quantity'];
}, 0);


?>

<div class="cart-icon" id="cartIcon">
    <i class="fas fa-shopping-cart"></i>
    <span class="cart-count"><?php echo $cart_count; ?></span>
</div>

<div class="container">
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-th-large me-2"></i>Categories</h2>
        </div>
        <nav>
            <a href="../index.php" class="nav-link home-link">
                <i class="fas fa-home"></i>
                <span>Return Home</span>
            </a>
            <div class="nav-divider"></div>
            <a href="?category=all" 
               class="nav-link <?php echo ($category_id === 'all') ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i>
                <span>All Items</span>
            </a>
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
        <!-- Small Header -->
        <div class="mb-3">
            <h5 class="fw-bold text-success mb-1">
                <i class="fas fa-boxes me-2"></i>Products
            </h5>
            <small class="text-muted">Browse our construction supplies</small>
        </div>
        
        <!-- Search Controls -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex gap-2">
                <div class="input-group" style="width: 250px;">
                    <input type="text" id="searchInput" placeholder="Search products..." class="form-control">
                    <button type="button" id="clearSearch" class="btn btn-outline-secondary" title="Clear search">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <select id="stockFilter" class="form-select" style="width: 130px;">
                    <option value="">All Stock</option>
                    <option value="in-stock">In Stock</option>
                    <option value="low-stock">Low Stock</option>
                    <option value="out-of-stock">Out of Stock</option>
                </select>
                <select id="sortSelect" class="form-select" style="width: 160px;">
                    <option value="name">Sort by Name</option>
                    <option value="price-low">Price: Low to High</option>
                    <option value="price-high">Price: High to Low</option>
                    <option value="stock">Sort by Stock</option>
                </select>
            </div>
        </div>

        <!-- Product Count -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="text-muted">
                <i class="fas fa-boxes me-2"></i>
                <span class="fw-bold"><?php echo count($products); ?></span> products available
            </div>
            <div class="text-muted small">
                Showing all products in <strong><?php echo $current_category['name']; ?></strong>
            </div>
        </div>

        <div class="products-grid" id="productsGrid">
            <?php foreach($products as $product): ?>
                <div class="product-card" data-product-id="<?php echo $product['id']; ?>" 
                     data-name="<?php echo strtolower($product['name']); ?>"
                     data-price="<?php echo $product['price']; ?>"
                     data-stock="<?php echo $product['quantity']; ?>">
                    <div class="product-image-container">
                        <img src="../img/Products/<?php echo $product['image']; ?>" 
                             alt="<?php echo $product['name']; ?>" 
                             class="product-image">
                        <?php if ($product['quantity'] <= 5 && $product['quantity'] > 0): ?>
                            <div class="stock-warning">Low Stock</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <div class="product-name"><?php echo $product['name']; ?></div>
                        <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                        <div class="product-stock">
                            <span class="stock-badge <?php echo ($product['quantity'] > 0) ? 'in-stock' : 'out-of-stock'; ?>">
                                <i class="fas <?php echo ($product['quantity'] > 0) ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                <?php echo ($product['quantity'] > 0) ? 'In Stock: ' . $product['quantity'] : 'Out of Stock'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- No products found message -->
        <div id="noProductsMessage" class="no-products" style="display: none;">
            <i class="fas fa-search"></i>
            <h3>No products found</h3>
            <p>Try adjusting your search or filter criteria</p>
        </div>
    </div>
</div>

<!-- Product Modal -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div class="modal-header">
            <h2 id="modalProductName"></h2>
        </div>
        <div class="modal-body">
            <div class="modal-image-container">
                <img id="modalProductImage" src="" alt="" class="modal-product-image">
            </div>
            <div class="modal-details">
                <div class="modal-price" id="modalProductPrice"></div>
                <div class="modal-stock" id="modalProductStock"></div>
                <div class="modal-description" id="modalProductDescription"></div>
                <form id="addToCartForm" method="POST" class="add-to-cart-form">
                    <input type="hidden" name="product_id" id="modalProductId">
                    <div class="quantity-container">
                        <label for="quantity">Quantity:</label>
                        <div class="quantity-controls">
                            <button type="button" class="qty-btn minus" id="qtyMinus">-</button>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" class="quantity-input">
                            <button type="button" class="qty-btn plus" id="qtyPlus">+</button>
                        </div>
                    </div>
                    <button type="submit" name="add_to_cart" id="addToCartBtn" class="add-to-cart-btn">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Sidebar Cart -->
<div id="cartSidebar" class="cart-sidebar">
    <div class="cart-header">
        <h3><i class="fas fa-shopping-cart"></i> Your Cart</h3>
        <span class="close" id="closeCart">&times;</span>
    </div>
    <div class="cart-items" id="cartItemsContainer">
        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-basket"></i>
                <p>Your cart is empty</p>
            </div>
        <?php else: ?>
            <?php foreach($cart_items as $item): ?>
                <div class="cart-item" data-cart-item-id="<?php echo $item['id']; ?>" data-product-id="<?php echo $item['product_id']; ?>">
                    <img src="../img/Products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="cart-item-image">
                    <div class="cart-item-details">
                        <div class="cart-item-name"><?php echo $item['name']; ?></div>
                        <div class="cart-item-price">₱<?php echo number_format($item['price'], 2); ?></div>
                        <div class="cart-item-quantity">
                            <button type="button" class="cart-qty-btn minus">-</button>
                            <span class="cart-qty-value"><?php echo $item['quantity']; ?></span>
                            <button type="button" class="cart-qty-btn plus">+</button>
                        </div>
                    </div>
                    <button type="button" class="cart-item-remove" title="Remove Item">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="cart-footer">
        <div class="cart-total" id="cartTotal">
            Total: ₱<?php echo number_format($cart_total, 2); ?>
        </div>
        <div class="cart-actions">
            <?php if (empty($cart_items)): ?>
                <a href="#" class="checkout-button disabled" tabindex="-1" aria-disabled="true" style="pointer-events: none; opacity: 0.6;" title="Add items to cart to proceed">
                    <i class="fas fa-credit-card"></i> Proceed to Checkout
                </a>
            <?php else: ?>
                <a href="checkout.php" class="checkout-button">
                    <i class="fas fa-credit-card"></i> Proceed to Checkout
                </a>
            <?php endif; ?>
            <button type="button" id="removeAllBtn" class="remove-all-button">
                <i class="fas fa-trash"></i> Remove All
            </button>
        </div>
    </div>
</div>

<!-- Loading Spinner -->
<div id="loadingSpinner" class="loading-spinner">
    <div class="spinner"></div>
    <p>Loading...</p>
</div>

<!----- FUNCTIONALITIES------> 
<script>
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
        const searchInput = document.getElementById('searchInput');
        const clearSearch = document.getElementById('clearSearch');
        const stockFilter = document.getElementById('stockFilter');
        const sortSelect = document.getElementById('sortSelect');
        const productsGrid = document.getElementById('productsGrid');
        const noProductsMessage = document.getElementById('noProductsMessage');
        const qtyMinus = document.getElementById('qtyMinus');
        const qtyPlus = document.getElementById('qtyPlus');

        // Enhanced search and filter functionality
        function filterProducts() {
            try {
                const searchTerm = searchInput.value.toLowerCase();
                const stockFilterValue = stockFilter.value;
                const productCards = document.querySelectorAll('.product-card');
                let visibleCount = 0;

                productCards.forEach(card => {
                    const productName = card.getAttribute('data-name') || '';
                    const productPrice = card.getAttribute('data-price') || '0';
                    const productStock = parseInt(card.getAttribute('data-stock')) || 0;
                    
                    let showCard = true;

                    // Search filter
                    if (searchTerm) {
                        const matchesSearch = productName.includes(searchTerm) || 
                                            productPrice.includes(searchTerm) ||
                                            productStock.toString().includes(searchTerm);
                        if (!matchesSearch) {
                            showCard = false;
                        }
                    }

                    // Stock filter
                    if (stockFilterValue && showCard) {
                        switch(stockFilterValue) {
                            case 'in-stock':
                                if (productStock <= 0) showCard = false;
                                break;
                            case 'low-stock':
                                if (productStock > 5 || productStock <= 0) showCard = false;
                                break;
                            case 'out-of-stock':
                                if (productStock > 0) showCard = false;
                                break;
                        }
                    }

                    card.style.display = showCard ? 'block' : 'none';
                    if (showCard) visibleCount++;
                });

                // Show/hide no products message
                if (visibleCount === 0) {
                    noProductsMessage.style.display = 'block';
                } else {
                    noProductsMessage.style.display = 'none';
                }

                // Show/hide clear search button
                if (clearSearch) {
                    clearSearch.style.display = searchTerm ? 'inline-block' : 'none';
                }
            } catch (error) {
                console.error('Error in filterProducts:', error);
            }
        }

        // Search functionality
        if (searchInput) {
            searchInput.addEventListener('input', filterProducts);
        }

        // Clear search functionality
        if (clearSearch) {
            clearSearch.addEventListener('click', function() {
                if (searchInput) {
                    searchInput.value = '';
                    filterProducts();
                    searchInput.focus();
                    // Hide the clear button
                    clearSearch.style.display = 'none';
                }
            });
        }

        // Stock filter functionality
        if (stockFilter) {
            stockFilter.addEventListener('change', filterProducts);
        }

        // Sort functionality
        if (sortSelect) {
            sortSelect.addEventListener('change', function() {
                try {
                    const sortBy = this.value;
                    const productCards = Array.from(document.querySelectorAll('.product-card'));
                    
                    productCards.sort((a, b) => {
                        const nameA = a.getAttribute('data-name') || '';
                        const nameB = b.getAttribute('data-name') || '';
                        const priceA = parseFloat(a.getAttribute('data-price')) || 0;
                        const priceB = parseFloat(b.getAttribute('data-price')) || 0;
                        const stockA = parseFloat(a.getAttribute('data-stock')) || 0;
                        const stockB = parseFloat(b.getAttribute('data-stock')) || 0;
                        
                        switch(sortBy) {
                            case 'name':
                                return nameA.localeCompare(nameB);
                            case 'price-low':
                                return priceA - priceB;
                            case 'price-high':
                                return priceB - priceA;
                            case 'stock':
                                return stockB - stockA;
                            default:
                                return 0;
                        }
                    });

                    // Reorder the grid
                    if (productsGrid) {
                        productCards.forEach(card => {
                            productsGrid.appendChild(card);
                        });
                    }
                } catch (error) {
                    console.error('Error in sort functionality:', error);
                }
            });
        }

        // Quantity controls in modal
        qtyMinus.addEventListener('click', function() {
            const currentValue = parseInt(quantityInput.value);
            if (currentValue > 1) {
                quantityInput.value = currentValue - 1;
            }
        });

        qtyPlus.addEventListener('click', function() {
            const currentValue = parseInt(quantityInput.value);
            const maxValue = parseInt(quantityInput.max);
            if (currentValue < maxValue) {
                quantityInput.value = currentValue + 1;
            }
        });

        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
            }
        });

        // Product modal functionality
        if (productCards.length > 0) {
            productCards.forEach(card => {
                card.addEventListener('click', (e) => {
                    try {
                        // Don't open modal if clicking on view details button
                        if (e.target.closest('.view-details-btn')) {
                            return;
                        }

                        const productId = card.getAttribute('data-product-id');
                        const productNameElement = card.querySelector('.product-name');
                        const productImageElement = card.querySelector('.product-image');
                        const productPriceElement = card.querySelector('.product-price');
                        const productStockElement = card.querySelector('.stock-badge');

                        if (!productNameElement || !productImageElement || !productPriceElement || !productStockElement) {
                            console.error('Required product elements not found');
                            return;
                        }

                        const productName = productNameElement.textContent;
                        const productImage = productImageElement.src;
                        const productPrice = productPriceElement.textContent;
                        const productStock = productStockElement.textContent;

                        if (modalProductName) modalProductName.textContent = productName;
                        if (modalProductImage) {
                            modalProductImage.src = productImage;
                            modalProductImage.alt = productName;
                        }
                        if (modalProductPrice) modalProductPrice.textContent = productPrice;
                        if (modalProductStock) modalProductStock.textContent = productStock;
                        if (modalProductId) modalProductId.value = productId;

                        // Enable/disable add to cart button based on stock
                        if (addToCartBtn && quantityInput) {
                            if (productStock.includes('Out of Stock')) {
                                addToCartBtn.disabled = true;
                                addToCartBtn.textContent = 'Out of Stock';
                                addToCartBtn.classList.add('disabled');
                                quantityInput.disabled = true;
                            } else {
                                addToCartBtn.disabled = false;
                                addToCartBtn.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                                addToCartBtn.classList.remove('disabled');
                                quantityInput.disabled = false;
                                
                                // Set max quantity based on available stock
                                const stockMatch = productStock.match(/\d+/);
                                if (stockMatch) {
                                    const stockNumber = parseInt(stockMatch[0]);
                                    quantityInput.max = stockNumber;
                                    quantityInput.min = 1;
                                    quantityInput.value = 1;
                                }
                            }
                        }

                        if (modal) {
                            modal.style.display = "block";
                            document.body.style.overflow = 'hidden'; // Prevent background scrolling
                        }
                    } catch (error) {
                        console.error('Error opening product modal:', error);
                    }
                });
            });
        }

        if (closeBtn && modal) {
            closeBtn.onclick = () => {
                try {
                    modal.style.display = "none";
                    document.body.style.overflow = 'auto'; // Restore scrolling
                } catch (error) {
                    console.error('Error closing modal:', error);
                }
            };
        }

        if (modal) {
            window.onclick = (event) => {
                try {
                    if (event.target == modal) {
                        modal.style.display = "none";
                        document.body.style.overflow = 'auto';
                    }
                } catch (error) {
                    console.error('Error closing modal on outside click:', error);
                }
            };
        }

        // Prevent negative or zero quantity in input
        if (quantityInput) {
            quantityInput.addEventListener('input', function() {
                try {
                    if (this.value < 1) {
                        this.value = 1;
                    }
                    if (parseInt(this.value) > parseInt(this.max)) {
                        this.value = this.max;
                    }
                } catch (error) {
                    console.error('Error in quantity input validation:', error);
                }
            });
        }

        // Cart sidebar functionality
        if (cartIcon && cartSidebar) {
            cartIcon.addEventListener('click', () => {
                try {
                    cartSidebar.classList.add('active');
                } catch (error) {
                    console.error('Error opening cart sidebar:', error);
                }
            });
        }

        if (closeCart && cartSidebar) {
            closeCart.addEventListener('click', () => {
                try {
                    cartSidebar.classList.remove('active');
                } catch (error) {
                    console.error('Error closing cart sidebar:', error);
                }
            });
        }

        // Close cart sidebar when clicking outside
        if (cartSidebar && cartIcon) {
            document.addEventListener('click', (e) => {
                try {
                    if (!cartSidebar.contains(e.target) && !cartIcon.contains(e.target)) {
                        cartSidebar.classList.remove('active');
                    }
                } catch (error) {
                    console.error('Error closing cart sidebar on outside click:', error);
                }
            });
        }

        // --- AJAX Cart Functionality ---
        function updateCartSidebar(html) {
            try {
                // Replace cart items and total
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                const cartContainer = document.getElementById('cartItemsContainer');
                const cartTotal = document.getElementById('cartTotal');
                
                if (cartContainer && doc.getElementById('cartItemsContainer')) {
                    cartContainer.innerHTML = doc.getElementById('cartItemsContainer').innerHTML;
                }
                
                if (cartTotal && doc.getElementById('cartTotal')) {
                    cartTotal.innerHTML = doc.getElementById('cartTotal').innerHTML;
                }
            } catch (error) {
                console.error('Error updating cart sidebar:', error);
            }
        }

        // Delegate events for plus, minus, remove, remove all
        const cartSidebarElement = document.getElementById('cartSidebar');
        if (cartSidebarElement) {
            cartSidebarElement.addEventListener('click', function(e) {
                try {
                    const cartItem = e.target.closest('.cart-item');
                    if (!cartItem) return;

                    const cartItemId = cartItem.getAttribute('data-cart-item-id');
                    if (!cartItemId) return;

                    if (e.target.classList.contains('plus')) {
                        // Increase quantity
                        fetch('cart_actions.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=increase&cart_item_id=${cartItemId}`
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                updateCartSidebar(data.cart_html);
                                // Update cart count
                                const cartCount = document.querySelector('.cart-count');
                                if (cartCount) cartCount.textContent = data.cart_count;
                            } else {
                                console.error('Error:', data.message);
                            }
                        })
                        .catch(error => console.error('Error increasing quantity:', error));
                    } else if (e.target.classList.contains('minus')) {
                        // Decrease quantity
                        fetch('cart_actions.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=decrease&cart_item_id=${cartItemId}`
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                updateCartSidebar(data.cart_html);
                                // Update cart count
                                const cartCount = document.querySelector('.cart-count');
                                if (cartCount) cartCount.textContent = data.cart_count;
                            } else {
                                console.error('Error:', data.message);
                            }
                        })
                        .catch(error => console.error('Error decreasing quantity:', error));
                    } else if (e.target.classList.contains('cart-item-remove') || e.target.closest('.cart-item-remove')) {
                        // Remove item
                        fetch('cart_actions.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=remove&cart_item_id=${cartItemId}`
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                updateCartSidebar(data.cart_html);
                                // Update cart count
                                const cartCount = document.querySelector('.cart-count');
                                if (cartCount) cartCount.textContent = data.cart_count;
                            } else {
                                console.error('Error:', data.message);
                            }
                        })
                        .catch(error => console.error('Error removing item:', error));
                    }
                } catch (error) {
                    console.error('Error in cart item action:', error);
                }
            });
        }

        // Remove All button
        const removeAllBtn = document.getElementById('removeAllBtn');
        if (removeAllBtn) {
            removeAllBtn.addEventListener('click', function() {
                try {
                    fetch('cart_actions.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=remove_all'
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            updateCartSidebar(data.cart_html);
                            // Update cart count
                            const cartCount = document.querySelector('.cart-count');
                            if (cartCount) cartCount.textContent = data.cart_count;
                        } else {
                            console.error('Error:', data.message);
                        }
                    })
                    .catch(error => console.error('Error removing all items:', error));
                } catch (error) {
                    console.error('Error in remove all button:', error);
                }
            });
        }

        // Add loading animation for better UX
        function showLoading() {
            try {
                const loadingSpinner = document.getElementById('loadingSpinner');
                if (loadingSpinner) {
                    loadingSpinner.style.display = 'flex';
                }
            } catch (error) {
                console.error('Error showing loading:', error);
            }
        }

        function hideLoading() {
            try {
                const loadingSpinner = document.getElementById('loadingSpinner');
                if (loadingSpinner) {
                    loadingSpinner.style.display = 'none';
                }
            } catch (error) {
                console.error('Error hiding loading:', error);
            }
        }

        // Show loading on page load
        window.addEventListener('load', function() {
            try {
                hideLoading();
            } catch (error) {
                console.error('Error on page load:', error);
            }
        });
    </script>

</body>
</html>
