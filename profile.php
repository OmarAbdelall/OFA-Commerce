<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get user data using prepared statement
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid request";
        $message_type = "error";
    } else {
        // Handle profile update
        if (isset($_POST['update_profile'])) {
            $full_name = sanitize($_POST['full_name']);
            $phone = sanitize($_POST['phone']);
            
            $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
            $update_stmt->bind_param("ssi", $full_name, $phone, $user_id);
            
            if ($update_stmt->execute()) {
                $message = "Profile updated successfully";
                $message_type = "success";
                $user['full_name'] = $full_name;
                $user['phone'] = $phone;
            } else {
                $message = "Error updating profile";
                $message_type = "error";
            }
        }
        
        // Handle password change
        if (isset($_POST['change_password'])) {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (password_verify($current_password, $user['password'])) {
                if ($new_password === $confirm_password) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                    $update_stmt->bind_param("si", $hashed_password, $user_id);
                    
                    if ($update_stmt->execute()) {
                        $message = "Password changed successfully";
                        $message_type = "success";
                    } else {
                        $message = "Error changing password";
                        $message_type = "error";
                    }
                } else {
                    $message = "New passwords do not match";
                    $message_type = "error";
                }
            } else {
                $message = "Current password is incorrect";
                $message_type = "error";
            }
        }
        
        // Handle address operations
        if (isset($_POST['add_address'])) {
            $label = sanitize($_POST['label']);
            $street = sanitize($_POST['street']);
            $city = sanitize($_POST['city']);
            $postal_code = sanitize($_POST['postal_code']);
            $country = sanitize($_POST['country']);
            $is_default = isset($_POST['is_default']) ? 1 : 0;
            
            $insert_stmt = $conn->prepare("INSERT INTO addresses (user_id, label, street, city, postal_code, country, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if (!$insert_stmt) {
                $message = "Error preparing statement: " . $conn->error;
                $message_type = "error";
            } else {
                $insert_stmt->bind_param("isssssi", $user_id, $label, $street, $city, $postal_code, $country, $is_default);
                
                if ($insert_stmt->execute()) {
                    $message = "Address added successfully";
                    $message_type = "success";
                    // Redirect to the same page with addresses section active
                    header("Location: profile.php?section=addresses");
                    exit();
                } else {
                    $message = "Error adding address: " . $insert_stmt->error;
                    $message_type = "error";
                }
                $insert_stmt->close();
            }
        }
        
        if (isset($_POST['delete_address'])) {
            $address_id = (int)$_POST['address_id'];
            $delete_stmt = $conn->prepare("DELETE FROM addresses WHERE address_id = ? AND user_id = ?");
            $delete_stmt->bind_param("ii", $address_id, $user_id);
            
            if ($delete_stmt->execute()) {
                $message = "Address deleted successfully";
                $message_type = "success";
            } else {
                $message = "Error deleting address";
                $message_type = "error";
            }
        }
    }
}

// Get user's orders using prepared statement
$orders_stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$orders = [];
while ($row = $orders_result->fetch_assoc()) {
    $orders[] = $row;
}

// Get user's addresses using prepared statement
$addresses_stmt = $conn->prepare("SELECT * FROM addresses WHERE user_id = ?");
$addresses_stmt->bind_param("i", $user_id);
$addresses_stmt->execute();
$addresses_result = $addresses_stmt->get_result();
$addresses = [];
while ($row = $addresses_result->fetch_assoc()) {
    $addresses[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - OFA</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --deep-olive:rgb(61, 83, 57);
            --sage:rgb(151, 186, 141);
            --soft-white:rgb(245, 245, 245);
        }

        .profile-container {
            display: flex;
            min-height: calc(100vh - 80px);
            margin-top: 80px;
        }

        .sidebar {
            width: 300px;
            background-color: var(--soft-white);
            padding: 30px;
            border-right: 1px solid #eee;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 15px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--deep-olive);
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.2s ease;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: var(--deep-olive);
            color: white;
        }

        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .main-content {
            flex: 1;
            padding: 30px;
        }

        .profile-section {
            display: none;
        }

        .profile-section.active {
            display: block;
        }

        .section-title {
            font-size: 24px;
            color: var(--deep-olive);
            margin-bottom: 20px;
        }

        .info-card {
            background-color: white;
            padding: 20px;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .info-row {
            display: flex;
            margin-bottom: 15px;
        }

        .info-label {
            width: 150px;
            color: var(--deep-olive);
            font-weight: 500;
        }

        .info-value {
            flex: 1;
            color: #666;
        }

        .btn-edit {
            background-color: var(--deep-olive);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 3px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-edit:hover {
            background-color: var(--sage);
        }

        .order-list {
            list-style: none;
            padding: 0;
        }

        .order-item {
            background-color: white;
            padding: 20px;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 15px;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .order-date {
            color: #666;
        }

        .order-status {
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 14px;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }

        .address-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .address-card {
            background-color: white;
            padding: 20px;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .address-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }

        .password-form {
            max-width: 500px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--deep-olive);
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            overflow-y: auto;
            padding: 20px;
        }
        
        .modal-content {
            background-color: white;
            margin: 20px auto;
            padding: 20px;
            width: 90%;
            max-width: 500px;
            border-radius: 4px;
            position: relative;
            max-height: calc(100vh - 40px);
            overflow-y: auto;
        }
        
        .close {
            position: absolute;
            right: 20px;
            top: 10px;
            cursor: pointer;
            font-size: 24px;
            color: var(--deep-olive);
            z-index: 1;
        }

        .close:hover {
            color: var(--sage);
        }

        @media (max-height: 600px) {
            .modal-content {
                margin: 10px auto;
            }
        }

        .default-badge {
            display: inline-block;
            background-color: var(--sage);
            color: white;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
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
                    <li class="nav-item"><a href="index.php" class="nav-link">Home</a></li>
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

    <div class="profile-container">
        <div class="sidebar">
            <ul class="sidebar-menu">
                <li>
                    <a href="#profile-info" class="active">
                        <i class="fas fa-user"></i>
                        Profile Information
                    </a>
                </li>
                <li>
                    <a href="#order-history">
                        <i class="fas fa-history"></i>
                        Order History
                    </a>
                </li>
                <li>
                    <a href="#addresses">
                        <i class="fas fa-map-marker-alt"></i>
                        Addresses
                    </a>
                </li>
                <li>
                    <a href="#change-password">
                        <i class="fas fa-key"></i>
                        Change Password
                    </a>
                </li>
            </ul>
        </div>

        <div class="main-content">
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Profile Information Section -->
            <div id="profile-info" class="profile-section active">
                <h2 class="section-title">Profile Information</h2>
                <div class="info-card">
                    <div class="info-row">
                        <div class="info-label">Full Name:</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Email:</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                </div>
            </div>

            <!-- Order History Section -->
            <div id="order-history" class="profile-section">
                <h2 class="section-title">Order History</h2>
                <ul class="order-list">
                    <?php if (count($orders) > 0): ?>
                        <?php foreach ($orders as $order): ?>
                            <li class="order-item">
                                <div class="order-header">
                                    <div class="order-date"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></div>
                                    <div class="order-status status-<?php echo strtolower($order['status']); ?>">
                                        <?php echo $order['status']; ?>
                                    </div>
                                </div>
                                <div class="order-details">
                                    <div>Order #<?php echo $order['order_id']; ?></div>
                                    <div>Total: $<?php echo number_format($order['total'], 2); ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No orders found.</p>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Addresses Section -->
            <div id="addresses" class="profile-section">
                <h2 class="section-title">Addresses</h2>
                <div class="address-list">
                    <?php if (count($addresses) > 0): ?>
                        <?php foreach ($addresses as $address): ?>
                            <div class="address-card">
                                <h3><?php echo htmlspecialchars($address['label']); ?></h3>
                                <p><?php echo htmlspecialchars($address['street']); ?></p>
                                <p><?php echo htmlspecialchars($address['city'] . ', ' . $address['postal_code']); ?></p>
                                <p><?php echo htmlspecialchars($address['country']); ?></p>
                                <?php if ($address['is_default']): ?>
                                    <span class="default-badge">Default Address</span>
                                <?php endif; ?>
                                <div class="address-actions">
                                    <button class="btn-edit" onclick="editAddress(<?php echo $address['address_id']; ?>)">Edit</button>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="address_id" value="<?php echo $address['address_id']; ?>">
                                        <button type="submit" name="delete_address" class="btn-edit" style="background-color: #dc3545;" onclick="return confirm('Are you sure you want to delete this address?')">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="address-card" style="display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="showAddAddressModal()">
                        <i class="fas fa-plus" style="font-size: 24px; color: var(--sage);"></i>
                        <span style="margin-left: 10px; color: var(--sage);">Add New Address</span>
                    </div>
                </div>
            </div>

            <!-- Change Password Section -->
            <div id="change-password" class="profile-section">
                <h2 class="section-title">Change Password</h2>
                <form class="password-form" method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="form-group">
                        <label for="current-password">Current Password</label>
                        <input type="password" id="current-password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new-password">New Password</label>
                        <input type="password" id="new-password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm-password">Confirm New Password</label>
                        <input type="password" id="confirm-password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn-edit">Change Password</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Address Modal -->
    <div id="addAddressModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddAddressModal()">&times;</span>
            <h2>Add New Address</h2>
            <form method="POST" action="profile.php" id="addAddressForm">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="form-group">
                    <label for="label">Address Label (e.g., Home, Work)</label>
                    <input type="text" id="label" name="label" required>
                </div>
                <div class="form-group">
                    <label for="street">Street Address</label>
                    <input type="text" id="street" name="street" required>
                </div>
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" required>
                </div>
                <div class="form-group">
                    <label for="postal_code">Postal Code</label>
                    <input type="text" id="postal_code" name="postal_code" required>
                </div>
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" required>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_default" value="1">
                        Set as default address
                    </label>
                </div>
                <button type="submit" name="add_address" class="btn-edit">Add Address</button>
            </form>
        </div>
    </div>

    <script>
        // Handle sidebar navigation
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                
                // Remove active class from all links and sections
                document.querySelectorAll('.sidebar-menu a').forEach(a => a.classList.remove('active'));
                document.querySelectorAll('.profile-section').forEach(section => section.classList.remove('active'));
                
                // Add active class to clicked link
                link.classList.add('active');
                
                // Show corresponding section
                const targetId = link.getAttribute('href').substring(1);
                document.getElementById(targetId).classList.add('active');
            });
        });

        // Modal functions
        function showAddAddressModal() {
            document.getElementById('addAddressModal').style.display = 'block';
        }

        function closeAddAddressModal() {
            document.getElementById('addAddressModal').style.display = 'none';
        }

        function editAddress(addressId) {
            // Implement edit address functionality
            // You can create another modal for editing or redirect to a separate page
            alert('Edit address functionality to be implemented');
        }

        // Prevent modal from closing when clicking outside
        document.getElementById('addAddressModal').addEventListener('click', function(event) {
            if (event.target === this) {
                event.stopPropagation();
            }
        });

        // Check if we should show a specific section based on URL parameter
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const section = urlParams.get('section');
            if (section) {
                const sectionLink = document.querySelector(`a[href="#${section}"]`);
                if (sectionLink) {
                    sectionLink.click();
                }
            }
        });
    </script>
</body>
</html> 