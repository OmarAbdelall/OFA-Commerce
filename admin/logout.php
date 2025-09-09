<?php
//start the session
session_start();

//clear all session variables, make sure removes all variables stored in the session by assigning an empty array.
// cause not getting any conflict with the session variables.
$_SESSION = array();

//destroy the session
session_destroy();

//redirect to login page
header("Location: login.php");
exit();
?>