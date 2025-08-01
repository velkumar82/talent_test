<?php
session_start();
require '../vendor/autoload.php';

// Check student login
if (!isset($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

// DB connection
$conn = new mysqli('localhost', 'root', 'hari', 'talent_test');
if ($conn->connect_error) {
    die("Database connection failed");
}

// Get exam duration
$result = $conn->query("SELECT duration FROM exam_settings ORDER BY id DESC LIMIT 1");
$duration = $result->fetch_assoc()['duration'] ?? 60;

// Fetch questions with subject
$questions = [];
$result = $conn->query("SELECT * FROM questions ORDER BY id ASC");
while ($row = $result->fetch_assoc()) {
    $questions[] = $row;
}

// Group by subject
$grouped = [];
foreach ($questions as $q) {
    $subject = $q['subject'] ?? 'General';
    $grouped[$subject][] = $q;
}

// Shuffle questions inside each subject
foreach ($grouped as &$qs) {
    shuffle($qs);
}
unset($qs); // break reference

// Shuffle subject order
$subjectKeys = array_keys($grouped);
shuffle($subjectKeys);

// Rebuild flat array of questions
$shuffled = [];
foreach ($subjectKeys as $subject) {
    foreach ($grouped[$subject] as $q) {
        $shuffled[] = $q;
    }
}

// Store for the test
$_SESSION['questions'] = $shuffled;
$_SESSION['duration'] = $duration;

$conn->close();
include '../templates/exam.html';
