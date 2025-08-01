<?php
session_start();
// Set session to never expire (until browser closes)
ini_set('session.gc_maxlifetime', 0);
ini_set('session.cookie_lifetime', 0);
require '../../vendor/autoload.php';

// Database connection
$conn = new mysqli('localhost', 'root', '', 'talent_test');
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error, 3, '../../app.log');
    die("Database connection failed");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
    $password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_STRING);
    
    if (empty($username) || empty($password)) {
        error_log("Admin login failed: Username or password empty", 3, '../../app.log');
        $_SESSION['flash'] = ['message' => 'Username and password are required', 'type' => 'danger'];
    } else {
        try {
            $stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();
            $stmt->close();
            
            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                error_log("Admin login successful: username=$username, admin_id={$admin['id']}", 3, '../../app.log');
                header('Location: index.php');
                exit;
            } else {
                error_log("Admin login failed: Invalid credentials for username=$username", 3, '../../app.log');
                $_SESSION['flash'] = ['message' => 'Invalid username or password', 'type' => 'danger'];
            }
        } catch (Exception $e) {
            error_log("Error during admin login: " . $e->getMessage(), 3, '../../app.log');
            $_SESSION['flash'] = ['message' => 'Server error: ' . $e->getMessage(), 'type' => 'danger'];
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$conn->close();
include '../../templates/admin_login.html';
?>