<?php
//start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

//database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ofa_clothing";

//create connection
$conn = mysqli_connect($servername, $username, $password, $dbname);

//check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

//set character set
mysqli_set_charset($conn, "utf8");

//base URL for the website
define('BASE_URL', 'http://localhost/OFA/');
define('ADMIN_URL', BASE_URL . 'admin/');
define('ASSETS_URL', BASE_URL . 'assets/');
?> 