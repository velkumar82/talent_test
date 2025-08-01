<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set session to never expire (until browser closes)
ini_set('session.gc_maxlifetime', 0);
ini_set('session.cookie_lifetime', 0);

session_start();

// Log logout action
$admin_id = $_SESSION['admin_id'] ?? 'unknown';
error_log("Admin logout: admin_id=$admin_id", 3, '../../app.log');

// Destroy session
session_unset();
session_destroy();

// Redirect to login page
header('Location: login.php');
exit;
?>