<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Log logout activity if user is logged in
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit();
?>
