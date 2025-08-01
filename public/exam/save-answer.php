<?php
session_start();
require '../../vendor/autoload.php';

// Set JSON content type
header('Content-Type: application/json');

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    error_log("Unauthorized access to save-answer.php: No student_id in session", 3, '../../app.log');
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

// Database connection
$conn = new mysqli('localhost', 'root', 'hari', 'talent_test');
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error, 3, '../../app.log');
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

try {
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    $question_id = filter_input(INPUT_POST, 'question_id', FILTER_VALIDATE_INT);
    $selected_option = filter_input(INPUT_POST, 'selected_option', FILTER_SANITIZE_STRING);

    // Validate inputs
    if (!$student_id || !$question_id || !in_array($selected_option, ['A', 'B', 'C', 'D'])) {
        error_log("Invalid input: student_id=$student_id, question_id=$question_id, selected_option=$selected_option", 3, '../../app.log');
        echo json_encode(['error' => 'Invalid input data']);
        exit;
    }

    // Verify student_id matches session
    if ($student_id !== $_SESSION['student_id']) {
        error_log("Mismatched student_id: $student_id, session: {$_SESSION['student_id']}", 3, '../../app.log');
        echo json_encode(['error' => 'Unauthorized student ID']);
        exit;
    }

    // Insert or update answer
    $stmt = $conn->prepare("INSERT INTO answers (student_id, question_id, selected_option) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE selected_option = ?");
    $stmt->bind_param("iiss", $student_id, $question_id, $selected_option, $selected_option);
    if ($stmt->execute()) {
        error_log("Answer saved: student_id=$student_id, question_id=$question_id, option=$selected_option", 3, '../../app.log');
        echo json_encode(['status' => 'success']);
    } else {
        error_log("Failed to save answer: " . $stmt->error, 3, '../../app.log');
        echo json_encode(['error' => 'Failed to save answer']);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Error saving answer: " . $e->getMessage(), 3, '../../app.log');
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

$conn->close();
?>