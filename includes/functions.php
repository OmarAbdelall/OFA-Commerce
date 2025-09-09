<?php
//include database connection
require_once 'config.php';



 // clean the user input data
function sanitize($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// upload the image, but check if it is an actuall image or not
function uploadImage($file) {
    $target_dir = "../assets/images/products/";
    
    //create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_name = basename($file["name"]);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    //generate unique filename
    $new_file_name = uniqid() . '.' . $file_ext;
    $target_file = $target_dir . $new_file_name;
    
    //check if file is an actual image
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        return false;
    }
    
    //check file size (5MB max)
    if ($file["size"] > 5000000) {
        return false;
    }
    
    //allow only certain file formats
    $allowed_types = ["jpg", "jpeg", "png", "gif"];
    if (!in_array($file_ext, $allowed_types)) {
        return false;
    }
    
    //upload the file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return "assets/images/products/" . $new_file_name;
    } else {
        return false;
    }
}
// get the xx
function getCategories() {
    global $conn;
    $categories = [];
    
    $sql = "SELECT * FROM categories ORDER BY category_name";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $categories[] = $row;
        }
    }
    
    return $categories;
}


function getSubcategoriesByCategory($category_id) {
    global $conn;
    $subcategories = [];
    
    $sql = "SELECT * FROM subcategories WHERE category_id = $category_id ORDER BY subcategory_name";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $subcategories[] = $row;
        }
    }
    
    return $subcategories;
}

function getAllSubcategories() {
    global $conn;
    $subcategories = [];
    
    $sql = "SELECT s.*, c.category_name FROM subcategories s 
            JOIN categories c ON s.category_id = c.category_id 
            ORDER BY c.category_name, s.subcategory_name";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $subcategories[] = $row;
        }
    }
    
    return $subcategories;
}


function getProductById($product_id) {
    global $conn;
    
    $sql = "SELECT p.*, c.category_name, s.subcategory_name 
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
            WHERE p.product_id = $product_id";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return null;
}


function getProductVariantsByProductId($product_id) {
    global $conn;
    $variants = [];
    
    $sql = "SELECT * FROM product_variants WHERE product_id = $product_id";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $variants[] = $row;
        }
    }
    
    return $variants;
}


function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}


function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}


function generateAlert($message, $type = 'info') {
    return '<div class="alert alert-' . $type . '">' . $message . '</div>';
}


function formatDate($date) {
    return date('M d, Y', strtotime($date));
}


function formatPrice($price) {
    return '$' . number_format($price, 2);
}
?> 