<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

//check if admin is logged in
requireAdminLogin();

//get current page name
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OFA Admin Panel</title> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="admin-wrapper">
        <!-- sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h1>OFA</h1>
            </div>
            <div class="nav-menu">
                <ul> 
                    <li><a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a></li>
                    <li><a href="products.php" class="<?php echo ($current_page == 'products.php' || $current_page == 'add-product.php' || $current_page == 'edit-product.php') ? 'active' : ''; ?>">
                        <i class="fas fa-tshirt"></i> Products
                    </a></li>
                    <li><a href="categories.php" class="<?php echo ($current_page == 'categories.php') ? 'active' : ''; ?>">
                        <i class="fas fa-tags"></i> Categories
                    </a></li>
                   <!-- <li><a href="orders.php" class="<?php echo ($current_page == 'orders.php' || $current_page == 'view-order.php') ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i> Orders
                    </a></li>
                    <li><a href="customers.php" class="<?php echo ($current_page == 'customers.php' || $current_page == 'view-customer.php') ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> Customers -->
                    </a></li> 
                    <li><a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a></li>
                </ul>
            </div>
        </div>
        
        <!-- main Content -->
        <div class="main-content">
            <div class="header">
                <div class="page-title">
                    <?php
                    switch($current_page) {
                        case 'index.php':
                            echo 'Dashboard';
                            break;
                        case 'products.php':
                            echo 'Products';
                            break;
                        case 'add-product.php':
                            echo 'Add New Product';
                            break;
                        case 'edit-product.php':
                            echo 'Edit Product';
                            break;
                        case 'categories.php':
                            echo 'Categories';
                            break;
                        case 'orders.php':
                            echo 'Orders';
                            break;
                        case 'view-order.php':
                            echo 'Order Details';
                            break;
                        case 'customers.php':
                            echo 'Customers';
                            break;
                        case 'view-customer.php':
                            echo 'Customer Details';
                            break;
                        case 'profile.php':
                            echo 'Admin Profile';
                            break;
                        default:
                            echo 'OFA Admin Panel';
                    }
                    ?>
                </div>
                <div class="user-info">
                    <div class="admin-dropdown">
                        <button class="admin-dropbtn" id="admin-dropdown-toggle">
                            <i class="fas fa-user-circle"></i> <?php echo $_SESSION['admin_username']; ?> <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="admin-dropdown-content" id="admin-dropdown-menu">
                            <a href="profile.php"><i class="fas fa-user-edit"></i> Edit Profile</a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Content Container -->
            <div class="container"> 

<style>
/*admin dropdown styles */
.admin-dropdown {
    position: relative;
    display: inline-block;
}

.admin-dropbtn {
    background-color: var(--accent-color);
    color: white;
    padding: 10px 15px;
    font-size: 14px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
}

.admin-dropbtn i.fa-user-circle {
    font-size: 18px;
}

.admin-dropbtn i.fa-chevron-down {
    font-size: 12px;
    margin-left: 5px;
}

.admin-dropdown-content {
    display: none;
    position: absolute;
    right: 0;
    background-color: #f9f9f9;
    min-width: 200px;
    box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
    z-index: 1;
    border-radius: 4px;
    margin-top: 5px;
    overflow: hidden;
}

.admin-dropdown-content a {
    color: #333;
    padding: 12px 16px;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 10px;
}

.admin-dropdown-content a:hover {
    background-color: #f1f1f1;
}

.dropdown-divider {
    height: 1px;
    background-color: #e1e1e1;
    margin: 0;
}

/*show dropdown menu when it has the 'show' class */
.admin-dropdown-content.show {
    display: block;
}
</style>

<script>
//dropdown menu functionality
document.addEventListener('DOMContentLoaded', function() {
    const dropdownToggle = document.getElementById('admin-dropdown-toggle');
    const dropdownMenu = document.getElementById('admin-dropdown-menu');

    //toggle dropdown when button is clicked
    dropdownToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        dropdownMenu.classList.toggle('show');
    });

    //close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
            dropdownMenu.classList.remove('show');
        }
    });

    //prevent dropdown from closing when clicking inside it
    dropdownMenu.addEventListener('click', function(e) {
        //only stop propagation if not clicking on a link
        if (!e.target.closest('a')) {
            e.stopPropagation();
        }
    });
});
</script> 