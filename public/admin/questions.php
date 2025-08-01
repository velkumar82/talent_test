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
    error_log("Unauthorized access to questions.php: admin_id=" . ($_SESSION['admin_id'] ?? 'none'), 3, '../../app.log');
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
        $question_id = filter_input(INPUT_POST, 'question_id', FILTER_VALIDATE_INT);
        if ($question_id === false || $question_id <= 0) {
            error_log("Invalid question ID: $question_id", 3, '../../app.log');
            echo json_encode(['error' => 'Invalid question ID']);
            exit;
        }

        // Delete question
        $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $stmt->close();

        if ($affected_rows === 0) {
            error_log("Question not found for deletion: id=$question_id", 3, '../../app.log');
            echo json_encode(['error' => 'Question not found']);
            exit;
        }

        error_log("Deleted question: id=$question_id, admin_id=" . ADMIN_ID, 3, '../../app.log');
        echo json_encode(['message' => 'Question deleted successfully']);
    } catch (Exception $e) {
        error_log("Error deleting question: " . $e->getMessage(), 3, '../../app.log');
        echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
} else {
    // Fetch all questions
    try {
        $result = $conn->query("SELECT id, question_text, option_a, option_b, option_c, option_d, correct_option FROM questions");
        $questions = [];
        while ($row = $result->fetch_assoc()) {
            $questions[] = $row;
        }
        error_log("Fetched " . count($questions) . " questions for admin_id=" . ADMIN_ID, 3, '../../app.log');
    } catch (Exception $e) {
        error_log("Error fetching questions: " . $e->getMessage(), 3, '../../app.log');
        die("Error fetching questions: " . $e->getMessage());
    }

    // Verify template exists
    if (!file_exists('../../templates/questions.html')) {
        error_log("Template not found at ../../templates/questions.html", 3, '../../app.log');
        die("Error: Template file 'questions.html' not found.");
    }
    include '../../templates/questions.html';
}

$conn->close();
?>