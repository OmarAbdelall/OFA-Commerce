<?php
// Include any required files
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get featured products from database
$featuredProductsQuery = "SELECT p.*, 
    CASE 
        WHEN p.discount_type = 'percentage' AND p.discount_value > 0 AND (p.discount_end IS NULL OR p.discount_end >= CURDATE()) 
            THEN p.price - (p.price * p.discount_value / 100)
        WHEN p.discount_type = 'fixed' AND p.discount_value > 0 AND (p.discount_end IS NULL OR p.discount_end >= CURDATE()) 
            THEN p.price - p.discount_value
        ELSE p.price
    END as discounted_price,
    (p.discount_type IS NOT NULL AND p.discount_value > 0 AND (p.discount_end IS NULL OR p.discount_end >= CURDATE())) as has_discount
    FROM products p 
    ORDER BY p.product_id DESC 
    LIMIT 4";
    
$featuredResult = mysqli_query($conn, $featuredProductsQuery);
$featuredProducts = [];

if (mysqli_num_rows($featuredResult) > 0) {
    while ($row = mysqli_fetch_assoc($featuredResult)) {
        $featuredProducts[] = $row;
    }
}

// Get featured products for each category
$categoryProductsQuery = "SELECT p.*, c.category_name, c.category_id 
                         FROM products p 
                         JOIN categories c ON p.category_id = c.category_id 
                         WHERE p.image IS NOT NULL 
                         GROUP BY c.category_id 
                         ORDER BY p.product_id DESC";
                         
$categoryResult = mysqli_query($conn, $categoryProductsQuery);
$categoryProducts = [];

if (mysqli_num_rows($categoryResult) > 0) {
    while ($row = mysqli_fetch_assoc($categoryResult)) {
        $categoryProducts[$row['category_id']] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OFA - Minimal Fashion</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="favicon.ico">
</head>
<body>
    <!-- Page Transition Element -->
    <div class="page-transition"></div>
    
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-inner">
                <div class="logo">
                    <a href="index.php">
                        <img src="ofa.png" alt="OFA Logo" style="max-height: 60px; width: auto; filter: none;">
                    </a>
                </div>
                
                <div class="mobile-toggle">
                    <i class="fas fa-bars"></i>
                </div>
                
                <ul class="nav-menu">
                    <li class="nav-item"><a href="index.php" class="nav-link active">Home</a></li>
                    <li class="nav-item category-dropdown">
                        <span class="nav-link">Categories</span>
                        <a href="#" class="dropdown-toggle"><i class="fas fa-chevron-down"></i></a>
                        <div class="dropdown-menu">
                            <?php
                            // Get all categories
                            $categoriesQuery = "SELECT * FROM categories ORDER BY category_name";
                            $categoryResult = mysqli_query($conn, $categoriesQuery);
                            
                            if (mysqli_num_rows($categoryResult) > 0) {
                                while ($category = mysqli_fetch_assoc($categoryResult)) {
                                    echo '<div class="dropdown-item" data-category-id="' . $category['category_id'] . '">';
                                    echo '<a href="shop.php?category=' . $category['category_id'] . '" class="dropdown-link">' . $category['category_name'] . '</a>';
                                    echo '<div class="submenu">';
                                    
                                    // Get subcategories for this category
                                    $subcategoriesQuery = "SELECT * FROM subcategories WHERE category_id = " . $category['category_id'] . " ORDER BY subcategory_name";
                                    $subcategoryResult = mysqli_query($conn, $subcategoriesQuery);
                                    
                                    if (mysqli_num_rows($subcategoryResult) > 0) {
                                        while ($subcategory = mysqli_fetch_assoc($subcategoryResult)) {
                                            echo '<a href="shop.php?subcategory=' . $subcategory['subcategory_id'] . '" class="submenu-link">' . $subcategory['subcategory_name'] . '</a>';
                                        }
                                    } else {
                                        echo '<span class="no-submenu">No subcategories</span>';
                                    }
                                    
                                    echo '</div>';
                                    echo '</div>';
                                }
                            }
                            ?>
                        </div>
                    </li>
                    <li class="nav-item"><a href="about.php" class="nav-link">About</a></li>
                    <li class="nav-item"><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
                
                <div class="nav-icons">
                    <a href="search.php" class="nav-icon">
                        <i class="fas fa-search"></i>
                    </a>
                    <div class="profile-dropdown">
                        <i class="fas fa-user"></i>
                        <div class="dropdown-menu">
                            <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                                <a href="profile.php" class="dropdown-item">Profile</a>
                                <a href="logout.php" class="dropdown-item">Sign Out</a>
                            <?php else: ?>
                                <a href="login.php" class="dropdown-item">Login</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <a href="cart.php" class="nav-icon cart">
                        <i class="fas fa-shopping-bag"></i>
                        <span class="cart-count">0</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Minimal Fashion<br>Modern Style</h1>
                <p class="hero-subtitle">Discover our curated collection of timeless essentials. Clean lines, quality materials, and thoughtful design.</p>
                <a href="#featured-categories" class="btn btn-primary shop-now-btn">Shop Now</a>
            </div>
        </div>
        <div class="hero-image">
            <img src="assets/images/products/68092b3279822.jpg" alt="OFA Fashion Model">
        </div>
    </section>

    <!-- Featured Categories -->
    <section id="featured-categories" class="featured-categories">
        <div class="container">
            <div class="section-title text-center">
                <h2>Shop by Category</h2>
                <p class="subtitle">Find your perfect style in our curated collections</p>
            </div>
            
            <div class="categories-grid">
                <?php foreach ($categoryProducts as $category): ?>
                <div class="category-item">
                        <img src="<?php echo !empty($category['image']) ? $category['image'] : 'assets/images/no-image.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($category['category_name']); ?>" 
                             class="category-image">
                    <div class="category-content">
                            <h3 class="category-title"><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            <a href="shop.php?category=<?php echo $category['category_id']; ?>" class="category-link">Shop Collection</a>
                </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-products">
        <div class="container">
            <div class="section-title text-center">
                <h2>Featured Products</h2>
                <p class="subtitle">Our most popular and trending items</p>
            </div>
            
            <div class="products-grid">
                <?php if (count($featuredProducts) > 0): ?>
                    <?php foreach ($featuredProducts as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo !empty($product['image']) ? $product['image'] : 'assets/images/no-image.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     data-hover-src="<?php echo !empty($product['image']) ? $product['image'] : 'assets/images/no-image.jpg'; ?>">
                                <div class="product-overlay">
                                    <a href="product.php?id=<?php echo $product['product_id']; ?>" class="product-overlay-btn">Quick View</a>
                                </div>
                            </div>
                            <div class="product-info">
                                <h4 class="product-title"><a href="product.php?id=<?php echo $product['product_id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a></h4>
                                <div class="product-price <?php echo $product['has_discount'] ? 'sale' : ''; ?>">
                                    <?php if ($product['has_discount']): ?>
                                        <span class="old-price"><?php echo formatPrice($product['price']); ?></span>
                                        <?php echo formatPrice($product['discounted_price']); ?>
                                    <?php else: ?>
                                        <?php echo formatPrice($product['price']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Fallback products if no featured products found in database -->
                    <div class="product-card">
                        <div class="product-image">
                            <img src="assets/images/products/680cd4f757db8.jpg" alt="Minimalist T-Shirt" data-hover-src="assets/images/products/680cd4f757db8.jpg">
                            <div class="product-overlay">
                                <a href="product.php?id=1" class="product-overlay-btn">Quick View</a>
                            </div>
                        </div>
                        <div class="product-info">
                            <h4 class="product-title"><a href="product.php?id=1">Minimalist T-Shirt</a></h4>
                            <div class="product-price">$39.99</div>
                        </div>
                    </div>
                    
                    <div class="product-card">
                        <div class="product-image">
                            <img src="assets/images/products/680ce2f455723.jpg" alt="Designer Dress" data-hover-src="assets/images/products/680ce2f455723.jpg">
                            <div class="product-overlay">
                                <a href="product.php?id=2" class="product-overlay-btn">Quick View</a>
                            </div>
                        </div>
                        <div class="product-info">
                            <h4 class="product-title"><a href="product.php?id=2">Designer Dress</a></h4>
                            <div class="product-price sale">
                                <span class="old-price">$129.99</span>
                                $89.99
                            </div>
                        </div>
                    </div>
                    
                    <div class="product-card">
                        <div class="product-image">
                            <img src="assets/images/products/680ce32be8599.jpg" alt="Leather Jacket" data-hover-src="assets/images/products/680ce32be8599.jpg">
                            <div class="product-overlay">
                                <a href="product.php?id=3" class="product-overlay-btn">Quick View</a>
                            </div>
                        </div>
                        <div class="product-info">
                            <h4 class="product-title"><a href="product.php?id=3">Leather Jacket</a></h4>
                            <div class="product-price">$199.99</div>
                        </div>
                    </div>
                    
                    <div class="product-card">
                        <div class="product-image">
                            <img src="assets/images/products/680ce3002bd96.jpg" alt="Luxury Watch" data-hover-src="assets/images/products/680ce3002bd96.jpg">
                            <div class="product-overlay">
                                <a href="product.php?id=4" class="product-overlay-btn">Quick View</a>
                            </div>
                        </div>
                        <div class="product-info">
                            <h4 class="product-title"><a href="product.php?id=4">Luxury Watch</a></h4>
                            <div class="product-price">$299.99</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="text-center" style="margin-top: 5rem;">
                <a href="shop.php" class="btn btn-outline">View All Products</a>
            </div>
        </div>
    </section>

    <!-- Newsletter -->
    <section class="newsletter">
        <div class="container">
            <h2 class="newsletter-title">Stay Connected</h2>
            <p class="newsletter-subtitle">Subscribe to our newsletter for exclusive offers and style updates.</p>
            
            <form class="newsletter-form">
                <input type="email" class="newsletter-input" placeholder="Your email address">
                <button type="submit" class="newsletter-btn">Subscribe</button>
            </form>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-column">
                    <img src="ofa.png" alt="OFA Logo" style="height: 5rem; margin-bottom: 2rem; filter: brightness(10);">
                    <p>OFA provides premium fashion and lifestyle products with a focus on quality, sustainability, and timeless design.</p>
                    <ul class="footer-social">
                        <li><a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a></li>
                        <li><a href="#" class="social-link"><i class="fab fa-instagram"></i></a></li>
                        <li><a href="#" class="social-link"><i class="fab fa-twitter"></i></a></li>
                        <li><a href="#" class="social-link"><i class="fab fa-pinterest-p"></i></a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3 class="footer-title">Shop</h3>
                    <ul class="footer-links">
                        <li><a href="shop.php?category=men">Men's Collection</a></li>
                        <li><a href="shop.php?category=women">Women's Collection</a></li>
                        <li><a href="shop.php?category=accessories">Accessories</a></li>
                        <li><a href="shop.php?sale=1">Sale Items</a></li>
                        <li><a href="shop.php?new=1">New Arrivals</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3 class="footer-title">Information</h3>
                    <ul class="footer-links">
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="faq.php">FAQs</a></li>
                        <li><a href="terms.php">Terms & Conditions</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3 class="footer-title">Contact</h3>
                    <ul class="footer-contact">
                        <li>
                            <span class="footer-contact-icon"><i class="fas fa-map-marker-alt"></i></span>
                            <span>123 Fashion Street, Styleville, New York, 10001</span>
                        </li>
                        <li>
                            <span class="footer-contact-icon"><i class="fas fa-phone-alt"></i></span>
                            <span>+1 (555) 123-4567</span>
                        </li>
                        <li>
                            <span class="footer-contact-icon"><i class="fas fa-envelope"></i></span>
                            <span>info@ofafashion.com</span>
                        </li>
                        <li>
                            <span class="footer-contact-icon"><i class="fas fa-clock"></i></span>
                            <span>Monday-Friday: 9am - 6pm<br>Saturday: 10am - 4pm</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> OFA Fashion. All rights reserved. Designed with <i class="fas fa-heart"></i> for style enthusiasts.</p>
            </div>
        </div>
    </footer>

    <!-- Toast Notifications Container -->
    <div id="toast-container"></div>

    <!-- Scripts -->
    <script src="assets/js/main.js"></script>
</body>
</html> 