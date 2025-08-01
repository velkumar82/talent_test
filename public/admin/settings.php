<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set session to never expire (until browser closes)
ini_set('session.gc_maxlifetime', 0);
ini_set('session.cookie_lifetime', 0);

session_start();

// Verify vendor/autoload.php exists
if (!file_exists('../../vendor/autoload.php')) {
    error_log("Vendor autoload not found at ../../vendor/autoload.php", 3, '../../app.log');
    die("Error: Composer autoload not found. Run 'composer install' in the project root.");
}
require '../../vendor/autoload.php';

// Set JSON content type for POST responses
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
}

// Static admin ID
define('ADMIN_ID', 1);

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_id'] !== ADMIN_ID) {
    error_log("Unauthorized access to settings.php: admin_id=" . ($_SESSION['admin_id'] ?? 'none'), 3, '../../app.log');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode(['error' => 'Unauthorized access']);
    } else {
        header('Location: login.php');
    }
    exit;
}

// Database connection
$conn = new mysqli('localhost', 'root', '', 'talent_test');
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error, 3, '../../app.log');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode(['error' => 'Database connection failed']);
    } else {
        die("Database connection failed: " . $conn->connect_error);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT);
        $marks_per_question = filter_input(INPUT_POST, 'marks_per_question', FILTER_VALIDATE_INT);
        $concession_brackets = $_POST['concession_brackets'] ?? '';

        if ($duration === false || $duration <= 0) {
            error_log("Invalid duration: $duration", 3, '../../app.log');
            echo json_encode(['error' => 'Duration must be a positive integer']);
            exit;
        }
        if ($marks_per_question === false || $marks_per_question <= 0) {
            error_log("Invalid marks per question: $marks_per_question", 3, '../../app.log');
            echo json_encode(['error' => 'Marks per question must be a positive integer']);
            exit;
        }
        $decoded_brackets = json_decode($concession_brackets, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded_brackets)) {
            error_log("Invalid concession brackets: $concession_brackets", 3, '../../app.log');
            echo json_encode(['error' => 'Concession brackets must be a valid JSON array']);
            exit;
        }
        foreach ($decoded_brackets as $bracket) {
            if (!isset($bracket['min'], $bracket['max'], $bracket['concession']) ||
                !is_numeric($bracket['min']) || !is_numeric($bracket['max']) || !is_numeric($bracket['concession']) ||
                $bracket['min'] < 0 || $bracket['max'] <= $bracket['min']) {
                error_log("Invalid bracket format: " . json_encode($bracket), 3, '../../app.log');
                echo json_encode(['error' => 'Each bracket must have valid min, max, and concession values']);
                exit;
            }
        }

        // Update or insert settings
        $concession_brackets_json = json_encode($decoded_brackets);
        $stmt = $conn->prepare("REPLACE INTO exam_settings (id, duration, marks_per_question, concession_brackets) VALUES (1, ?, ?, ?)");
        $stmt->bind_param("iis", $duration, $marks_per_question, $concession_brackets_json);
        $stmt->execute();
        $stmt->close();

        error_log("Updated exam settings: duration=$duration, marks_per_question=$marks_per_question, admin_id=" . ADMIN_ID, 3, '../../app.log');
        echo json_encode(['message' => 'Settings updated successfully']);
    } catch (Exception $e) {
        error_log("Error updating settings: " . $e->getMessage(), 3, '../../app.log');
        echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
} else {
    // Fetch current settings
    try {
        $result = $conn->query("SELECT duration, marks_per_question, concession_brackets FROM exam_settings WHERE id = 1");
        $settings = $result->fetch_assoc();
        if (!$settings) {
            $settings = ['duration' => 60, 'marks_per_question' => 1, 'concession_brackets' => '[]'];
        }
        error_log("Fetched settings for admin_id=" . ADMIN_ID, 3, '../../app.log');
    } catch (Exception $e) {
        error_log("Error fetching settings: " . $e->getMessage(), 3, '../../app.log');
        die("Error fetching settings: " . $e->getMessage());
    }

    // Verify template exists
    if (!file_exists('../../templates/settings.html')) {
        error_log("Template not found at ../../templates/settings.html", 3, '../../app.log');
        die("Error: Template file 'settings.html' not found.");
    }
    include '../../templates/settings.html';
}

$conn->close();
?>