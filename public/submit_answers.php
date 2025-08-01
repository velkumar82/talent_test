<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$rawData = file_get_contents('php://input');
$submittedAnswers = json_decode($rawData, true);

if (!is_array($submittedAnswers)) {
    echo json_encode(['error' => 'No answers received']);
    exit;
}

$conn = new mysqli('localhost', 'root', '', 'talent_test');
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Fetch correct answers from DB
$questionIds = array_keys($submittedAnswers);
$inClause = implode(',', array_map('intval', $questionIds));
$query = "SELECT id, correct_option FROM questions WHERE id IN ($inClause)";
$result = $conn->query($query);

$correctAnswers = [];
while ($row = $result->fetch_assoc()) {
    $correctAnswers[$row['id']] = strtoupper($row['correct_option']); // A/B/C/D
}

// Fetch marks per question
$settingResult = $conn->query("SELECT marks_per_question FROM exam_settings ORDER BY id DESC LIMIT 1");
$marksPerQuestion = 1; // default
if ($row = $settingResult->fetch_assoc()) {
    $marksPerQuestion = (int)$row['marks_per_question'];
}

// Calculate score
$score = 0;
foreach ($submittedAnswers as $qid => $selected) {
    if (isset($correctAnswers[$qid]) && strtoupper($selected) === $correctAnswers[$qid]) {
        $score += $marksPerQuestion;
    }
}

// Save results
$studentId = $_SESSION['student_id'];
$stmt = $conn->prepare("UPDATE students SET answers = ?, score = ?, completed = 1 WHERE id = ?");
$answersJson = json_encode($submittedAnswers);
$stmt->bind_param("sii", $answersJson, $score, $studentId);
$stmt->execute();

echo json_encode(['message' => 'Submission saved', 'score' => $score]);
$conn->close();
