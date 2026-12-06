// Toggle the sidebar visibility when clicking on the menu icon
document.getElementById('menuToggle').addEventListener('click', function() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
});

// Toggle the cart sidebar visibility
document.getElementById('cartIcon').addEventListener('click', function() {
    const cartSidebar = document.getElementById('cartSidebar');
    cartSidebar.classList.toggle('active');
});

// Close cart sidebar
document.getElementById('closeCart').addEventListener('click', function() {
    const cartSidebar = document.getElementById('cartSidebar');
    cartSidebar.classList.remove('active');
});

// Open the product modal when a product is clicked
function openProductModal(productId) {
    // Make an AJAX request to fetch product details (name, image, description, etc.)
    fetchProductDetails(productId);
}

// Close the product modal
function closeModal() {
    const modal = document.getElementById('productModal');
    modal.style.display = 'none';
}

// Fetch product details via AJAX and display them in the modal
function fetchProductDetails(productId) {
    fetch('getProductDetails.php?id=' + productId)  // Assuming this PHP file returns product details
    .then(response => response.json())
    .then(data => {
        if (data) {
            // Set product details in the modal
            document.getElementById('modalProductName').innerText = data.name;
            document.getElementById('modalProductImage').src = 'img/Products/' + data.image;
            document.getElementById('modalProductDescription').innerText = data.description;
            document.getElementById('modalProductPrice').innerText = '₱' + data.price.toFixed(2);
            document.getElementById('modalProductId').value = data.id;

            // Show the modal
            const modal = document.getElementById('productModal');
            modal.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error fetching product details:', error);
    });
}

// Close the modal when clicking outside of it
window.addEventListener('click', function(event) {
    const modal = document.getElementById('productModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});

// When the user presses the ESC key, close the modal
document.addEventListener('keydown', function(event) {
    const modal = document.getElementById('productModal');
    if (event.key === 'Escape') {
        modal.style.display = 'none';
    }
});

// Prevent form submission on adding to cart if quantity exceeds stock
document.getElementById('addToCartForm').addEventListener('submit', function(event) {
    const quantityInput = document.getElementById('quantity');
    const quantity = parseInt(quantityInput.value, 10);
    const productId = document.getElementById('modalProductId').value;

    // Fetch product stock for validation
    fetch('checkProductStock.php?id=' + productId)
    .then(response => response.json())
    .then(data => {
        if (quantity > data.stock) {
            event.preventDefault();  // Prevent form submission
            alert('Sorry, we only have ' + data.stock + ' units available in stock.');
        }
    })
    .catch(error => {
        console.error('Error checking product stock:', error);
    });
});
