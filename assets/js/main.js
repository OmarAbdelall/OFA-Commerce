/*
* OFA - Main JavaScript - Modern Minimalist Design
* ==============================================
*/

document.addEventListener('DOMContentLoaded', function() {
    // Header scroll effect - smoother transition
    const header = document.querySelector('.header');
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 30) { // Changed from 50 to 30 for quicker response
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });
    
    // Mobile menu toggle with smoother animation
    const mobileToggle = document.querySelector('.mobile-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            document.body.classList.toggle('no-scroll');
            
            // Toggle menu icon animation
            this.classList.toggle('active');
        });
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        if (navMenu && navMenu.classList.contains('active') && !navMenu.contains(event.target) && !mobileToggle.contains(event.target)) {
            navMenu.classList.remove('active');
            document.body.classList.remove('no-scroll');
            if (mobileToggle) {
                mobileToggle.classList.remove('active');
            }
        }
    });
    
    // Product image hover effect with smoother transition
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        const image = card.querySelector('.product-image img');
        const originalSrc = image.src;
        const hoverSrc = image.dataset.hoverSrc;
        
        if (hoverSrc) {
            // Preload hover image for smoother transition
            const preloadImage = new Image();
            preloadImage.src = hoverSrc;
            
            card.addEventListener('mouseenter', () => {
                image.style.opacity = '0';
                setTimeout(() => {
                    image.src = hoverSrc;
                    image.style.opacity = '1';
                }, 200);
            });
            
            card.addEventListener('mouseleave', () => {
                image.style.opacity = '0';
                setTimeout(() => {
                    image.src = originalSrc;
                    image.style.opacity = '1';
                }, 200);
            });
        }
    });
    
    // Smooth scroll for anchor links with header offset
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href').substring(1);
            if (!targetId) return; // Skip if empty href
            
            const targetElement = document.getElementById(targetId);
            
            if (targetElement) {
                // Get header height for offset
                const headerHeight = document.querySelector('.header').offsetHeight;
                const targetPosition = targetElement.getBoundingClientRect().top + window.scrollY;
                
                window.scrollTo({
                    top: targetPosition - headerHeight - 20, // Extra 20px padding
                    behavior: 'smooth'
                });
                
                // Close mobile menu if open
                if (navMenu && navMenu.classList.contains('active')) {
                    navMenu.classList.remove('active');
                    document.body.classList.remove('no-scroll');
                    if (mobileToggle) {
                        mobileToggle.classList.remove('active');
                    }
                }
            }
        });
    });
    
    // Shop Now button - FORCE SCROLL APPROACH
    const shopNowBtn = document.querySelector('.shop-now-btn');
    if (shopNowBtn) {
        shopNowBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get the target section
            const targetId = this.getAttribute('href').substring(1);
            
            // Force scroll the page to a fixed position 
            // This is a completely different approach from anything we've tried before
            const scrollToPosition = 850; // Set a fixed position to scroll to
            
            // Override the smooth scroll behavior temporarily
            document.documentElement.style.scrollBehavior = 'auto';
            
            // Force scroll to exact position
            window.scrollTo(0, scrollToPosition);
            
            // Reset the scroll behavior after a short delay
            setTimeout(() => {
                document.documentElement.style.scrollBehavior = 'smooth';
            }, 10);
        });
    }
    
    // Mobile dropdown menu handling
    if (window.innerWidth <= 768) {
        const categoryDropdown = document.querySelector('.category-dropdown > a');
        if (categoryDropdown) {
            categoryDropdown.addEventListener('click', function(e) {
                e.preventDefault();
                this.nextElementSibling.style.height = this.nextElementSibling.style.height === 'auto' ? '0' : 'auto';
            });
            
            const dropdownItems = document.querySelectorAll('.dropdown-item > a');
            dropdownItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const submenu = this.nextElementSibling;
                    submenu.style.height = submenu.style.height === 'auto' ? '0' : 'auto';
                });
            });
        }
    }
    
    // Initialize lazy loading for images
    if ('loading' in HTMLImageElement.prototype) {
        const lazyImages = document.querySelectorAll('img[loading="lazy"]');
        lazyImages.forEach(img => {
            img.src = img.dataset.src;
        });
    } else {
        // Fallback for browsers that don't support lazy loading
        const lazyScript = document.createElement('script');
        lazyScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js';
        document.body.appendChild(lazyScript);
    }
    
    // Newsletter form validation with modern micro-interactions
    const newsletterForm = document.querySelector('.newsletter-form');
    
    if (newsletterForm) {
        const emailInput = newsletterForm.querySelector('.newsletter-input');
        
        // Add focus effect
        if (emailInput) {
            emailInput.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            emailInput.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        }
        
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = emailInput.value.trim();
            
            if (!isValidEmail(email)) {
                showToast('Please enter a valid email address', 'error');
                emailInput.focus();
                return;
            }
            
            // Simulate form submission (replace with actual form submission)
            showToast('Thank you for subscribing!', 'success');
            emailInput.value = '';
        });
    }
    
    // Helper function to validate email
    function isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }
    
    // Modern toast notification system with subtle animation
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        
        document.body.appendChild(toast);
        
        // Show the toast with slight delay for better animation
        setTimeout(() => {
            toast.classList.add('show');
        }, 10);
        
        // Hide and remove the toast after 3 seconds
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 3000);
    }
    
    // Add to cart functionality with modern animation
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const productId = this.dataset.productId;
            const productName = this.dataset.productName;
            
            // Button press effect
            this.classList.add('clicked');
            setTimeout(() => {
                this.classList.remove('clicked');
            }, 300);
            
            // Simulate adding to cart (replace with actual cart logic)
            showToast(`${productName} added to cart!`, 'success');
            
            // Animation effect
            const cart = document.querySelector('.nav-icon.cart');
            if (cart) {
                cart.classList.add('pulse');
                setTimeout(() => {
                    cart.classList.remove('pulse');
                }, 1000);
            }
        });
    });
    
    // Add subtle hover effects to all interactive elements
    document.querySelectorAll('.btn, .nav-link, .product-card, .footer-links a').forEach(element => {
        element.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s ease';
        });
    });
});