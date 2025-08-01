<?php
session_start();
// Set session to never expire (until browser closes)
ini_set('session.gc_maxlifetime', 0);
ini_set('session.cookie_lifetime', 0);
require '../../vendor/autoload.php';

// Set JSON content type
header('Content-Type: application/json');

// Static admin ID
define('ADMIN_ID', 1);

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_id'] !== ADMIN_ID) {
    error_log("Unauthorized access to student-stats.php: admin_id=" . ($_SESSION['admin_id'] ?? 'none'), 3, '../../app.log');
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

// Database connection
$conn = new mysqli('localhost', 'root', '', 'talent_test');
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error, 3, '../../app.log');
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

try {
    // Fetch hourly registration counts
    $result = $conn->query("SELECT DATE_FORMAT(start_time, '%Y-%m-%d %H:00') AS hour, COUNT(*) AS count FROM students GROUP BY hour ORDER BY hour");
    $labels = [];
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $labels[] = $row['hour'];
        $data[] = (int)$row['count'];
    }
    
    error_log("Fetched " . count($labels) . " hourly stats for admin_id=" . ADMIN_ID, 3, '../../app.log');
    echo json_encode(['labels' => $labels, 'data' => $data]);
} catch (Exception $e) {
    error_log("Error fetching stats: " . $e->getMessage(), 3, '../../app.log');
    echo json_encode(['error' => 'Error fetching stats: ' . $e->getMessage()]);
}

$conn->close();
?>