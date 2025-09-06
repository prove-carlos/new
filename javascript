// Main JavaScript for AgroCulture website

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl)
    });
    
    // Tab navigation for dashboard
    const navLinks = document.querySelectorAll('.nav-link[data-target]');
    if (navLinks.length > 0) {
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all links and content
                document.querySelectorAll('.nav-link[data-target]').forEach(l => l.classList.remove('active'));
                document.querySelectorAll('.dashboard-content').forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked link
                this.classList.add('active');
                
                // Show corresponding content
                const target = this.getAttribute('data-target');
                document.getElementById(`${target}-content`).classList.add('active');
            });
        });
    }
    
    // Edit user modal functionality
    const editUserButtons = document.querySelectorAll('.edit-user');
    if (editUserButtons.length > 0) {
        editUserButtons.forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('edit_user_id').value = this.getAttribute('data-id');
                document.getElementById('edit_name').value = this.getAttribute('data-name');
                document.getElementById('edit_username').value = this.getAttribute('data-username');
                document.getElementById('edit_email').value = this.getAttribute('data-email');
                document.getElementById('edit_role').value = this.getAttribute('data-role');
                document.getElementById('edit_location').value = this.getAttribute('data-location');
            });
        });
    }
    
    // Order status modal functionality
    const orderStatusButtons = document.querySelectorAll('[data-bs-target="#orderStatusModal"]');
    if (orderStatusButtons.length > 0) {
        orderStatusButtons.forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('order_id').value = this.getAttribute('data-orderid');
                document.getElementById('order_status').value = this.getAttribute('data-status');
            });
        });
    }
    
    // Product quantity controls
    const quantityControls = document.querySelectorAll('.quantity-control');
    if (quantityControls.length > 0) {
        quantityControls.forEach(control => {
            control.addEventListener('click', function() {
                const input = this.parentNode.querySelector('.quantity-input');
                let value = parseInt(input.value);
                
                if (this.classList.contains('quantity-up')) {
                    input.value = value + 1;
                } else if (this.classList.contains('quantity-down') && value > 1) {
                    input.value = value - 1;
                }
                
                // Trigger change event
                const event = new Event('change');
                input.dispatchEvent(event);
            });
        });
    }
    
    // Cart functionality
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    if (addToCartButtons.length > 0) {
        addToCartButtons.forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                const quantity = document.getElementById(`quantity-${productId}`) ? 
                                document.getElementById(`quantity-${productId}`).value : 1;
                
                // Add to cart logic
                addToCart(productId, quantity);
            });
        });
    }
    
    // Search functionality
    const searchForm = document.getElementById('search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const searchInput = document.getElementById('search-input');
            const searchTerm = searchInput.value.trim();
            
            if (searchTerm.length > 0) {
                window.location.href = `products.php?search=${encodeURIComponent(searchTerm)}`;
            }
        });
    }
});

// Cart functions
function addToCart(productId, quantity) {
    let cart = JSON.parse(localStorage.getItem('agroculture_cart')) || {};
    
    if (cart[productId]) {
        cart[productId] = parseInt(cart[productId]) + parseInt(quantity);
    } else {
        cart[productId] = parseInt(quantity);
    }
    
    localStorage.setItem('agroculture_cart', JSON.stringify(cart));
    
    // Show success message
    showAlert('Product added to cart successfully!', 'success');
    
    // Update cart count
    updateCartCount();
}

function updateCartCount() {
    const cart = JSON.parse(localStorage.getItem('agroculture_cart')) || {};
    let totalCount = 0;
    
    for (const productId in cart) {
        totalCount += parseInt(cart[productId]);
    }
    
    const cartCountElement = document.getElementById('cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = totalCount;
        if (totalCount > 0) {
            cartCountElement.classList.remove('d-none');
        } else {
            cartCountElement.classList.add('d-none');
        }
    }
}

function showAlert(message, type = 'info') {
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.style.position = 'fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    alertDiv.style.minWidth = '300px';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add to page
    document.body.appendChild(alertDiv);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.parentNode.removeChild(alertDiv);
        }
    }, 3000);
}

// Initialize cart count on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
});