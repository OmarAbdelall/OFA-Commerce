x// Initialize cart from localStorage
let cart = JSON.parse(localStorage.getItem('cart')) || [];

// Update cart count
function updateCartCount() {
    const cartCount = document.getElementById('cart-count');
    if (cartCount) {
        const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
        cartCount.textContent = totalItems;
    }
}

// Add to cart function
function addToCart(id, name, price, image, quantity = 1) {
    const existingItem = cart.find(item => item.id === id);
    
    if (existingItem) {
        existingItem.quantity += quantity;
    } else {
        cart.push({
            id,
            name,
            price,
            image,
            quantity
        });
    }
    
    // Save to localStorage
    localStorage.setItem('cart', JSON.stringify(cart));
    
    // Update cart count
    updateCartCount();
    
    // Show notification
    showToast(`${name} added to cart!`, 'success');
}

// Remove from cart
function removeFromCart(id) {
    const itemIndex = cart.findIndex(item => item.id === id);
    
    if (itemIndex > -1) {
        const itemName = cart[itemIndex].name;
        cart.splice(itemIndex, 1);
        
        // Save to localStorage
        localStorage.setItem('cart', JSON.stringify(cart));
        
        // Update cart count
        updateCartCount();
        
        // Show notification
        showToast(`${itemName} removed from cart!`, 'warning');
        
        // Re-render cart if on cart page
        if (window.location.pathname.includes('cart.html')) {
            renderCart();
        }
    }
}

// Clear cart
function clearCart() {
    cart = [];
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
    showToast('Cart cleared!', 'info');
    
    // Re-render cart if on cart page
    if (window.location.pathname.includes('cart.html')) {
        renderCart();
    }
}

// Update item quantity
function updateQuantity(id, change) {
    const item = cart.find(item => item.id === id);
    
    if (item) {
        const newQuantity = item.quantity + change;
        
        if (newQuantity > 0) {
            item.quantity = newQuantity;
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            
            // Re-render cart if on cart page
            if (window.location.pathname.includes('cart.html')) {
                renderCart();
            }
            
            showToast(`${item.name} quantity updated!`, 'info');
        } else {
            removeFromCart(id);
        }
    }
}

// Render cart items
function renderCart() {
    const cartContainer = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');
    
    if (!cartContainer) return;
    
    if (cart.length === 0) {
        cartContainer.innerHTML = '<div class="empty-cart">Your cart is empty. <a href="index.html">Continue shopping</a></div>';
        cartTotal.textContent = '$0.00';
        document.getElementById('checkout-btn').disabled = true;
        return;
    }
    
    let total = 0;
    cartContainer.innerHTML = '';
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        
        const cartItemEl = document.createElement('div');
        cartItemEl.className = 'cart-item';
        cartItemEl.innerHTML = `
            <div class="cart-item-image">
                <img src="${item.image}" alt="${item.name}">
            </div>
            <div class="cart-item-details">
                <h3>${item.name}</h3>
                <p class="price">$${item.price.toFixed(2)}</p>
                <div class="quantity-controls">
                    <button class="quantity-btn decrease" data-id="${item.id}">-</button>
                    <span class="quantity">${item.quantity}</span>
                    <button class="quantity-btn increase" data-id="${item.id}">+</button>
                </div>
                <p class="item-total">Total: $${itemTotal.toFixed(2)}</p>
                <button class="remove-btn" data-id="${item.id}">Remove</button>
            </div>
        `;
        
        cartContainer.appendChild(cartItemEl);
    });
    
    // Update total
    cartTotal.textContent = `$${total.toFixed(2)}`;
    document.getElementById('checkout-btn').disabled = false;
    
    // Add event listeners
    document.querySelectorAll('.quantity-btn.increase').forEach(btn => {
        btn.addEventListener('click', () => updateQuantity(btn.dataset.id, 1));
    });
    
    document.querySelectorAll('.quantity-btn.decrease').forEach(btn => {
        btn.addEventListener('click', () => updateQuantity(btn.dataset.id, -1));
    });
    
    document.querySelectorAll('.remove-btn').forEach(btn => {
        btn.addEventListener('click', () => removeFromCart(btn.dataset.id));
    });
}

// Toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    
    // Check if toast container exists, create if not
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        document.body.appendChild(toastContainer);
    }
    
    toastContainer.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.classList.add('show');
    }, 10);
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
}

// Checkout function
function checkout() {
    if (cart.length === 0) {
        showToast('Your cart is empty!', 'error');
        return;
    }
    
    // In a real application, you would redirect to a checkout page
    // or handle payment processing here
    showToast('Processing your order...', 'info');
    
    setTimeout(() => {
        showToast('Order placed successfully!', 'success');
        clearCart();
        
        // Redirect to a thank you page or show a confirmation message
        setTimeout(() => {
            window.location.href = 'thank-you.html';
        }, 2000);
    }, 2000);
}

// Event listeners for cart page
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    
    // If on cart page, render cart
    if (window.location.pathname.includes('cart.html')) {
        renderCart();
        
        // Clear cart button
        const clearCartBtn = document.getElementById('clear-cart');
        if (clearCartBtn) {
            clearCartBtn.addEventListener('click', clearCart);
        }
        
        // Checkout button
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', checkout);
        }
    }
    
    // Add to cart buttons (on product page)
    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const product = this.closest('.product');
            if (product) {
                const id = this.dataset.id || product.dataset.id;
                const name = product.querySelector('.product-name').textContent;
                const price = parseFloat(product.querySelector('.product-price').textContent.replace('$', ''));
                const image = product.querySelector('img').src;
                
                addToCart(id, name, price, image);
            }
        });
    });
}); 