<?php
header('Content-Type: application/json');
require '../../vendor/autoload.php';

$conn = new mysqli('localhost', 'root', '', 'talent_test');
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

if (isset($_GET['all'])) {
    // 🔁 Return all attended students
    $students = [];
    $res = $conn->query("SELECT id, name, mobile, score, DATE_FORMAT(start_time, '%d-%m-%Y %H:%i') AS exam_date FROM students WHERE score IS NOT NULL ORDER BY id DESC");
    
    while ($row = $res->fetch_assoc()) {
        // Get current exam settings
        $settingRes = $conn->query("SELECT concession_brackets FROM exam_settings ORDER BY id DESC LIMIT 1");
        $settings = $settingRes->fetch_assoc();
        $brackets = json_decode($settings['concession_brackets'], true) ?? [];

        $score = (int)$row['score'];
        $concession = 0;
        $departments = ['EEE', 'Mechanical Engineering', 'Civil Engineering'];

        foreach ($brackets as $b) {
            if ($score >= $b['min'] && $score <= $b['max']) {
                $concession = $b['concession'];
                break;
            }
        }

        $row['concession_percentage'] = $concession;
        $row['eligible_departments'] = $departments;
        $students[] = $row;
    }

    echo json_encode($students);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

$id = intval($_GET['id']);

// Get student info
$stmt = $conn->prepare("SELECT id, name, mobile, score, DATE_FORMAT(start_time, '%d-%m-%Y %H:%i') AS exam_date FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    echo json_encode(['error' => 'Student not found']);
    exit;
}

// Get concession brackets
$res = $conn->query("SELECT concession_brackets FROM exam_settings ORDER BY id DESC LIMIT 1");
$settings = $res->fetch_assoc();
$brackets = json_decode($settings['concession_brackets'], true) ?? [];

$score = (int)$student['score'];
$concession = 0;
foreach ($brackets as $b) {
    if ($score >= $b['min'] && $score <= $b['max']) {
        $concession = $b['concession'];
        break;
    }
}

$departments = ['EEE', 'Mechanical Engineering', 'Civil Engineering'];

$student['concession_percentage'] = $concession;
$student['eligible_departments'] = $departments;

echo json_encode($student);
