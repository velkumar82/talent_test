<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../../vendor/autoload.php';
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextRun;

define('ADMIN_ID', 1);

if (!isset($_SESSION['admin_id']) || $_SESSION['admin_id'] !== ADMIN_ID) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$conn = new mysqli('localhost', 'root', '', 'talent_test');
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database error']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['error' => 'No valid file uploaded']);
        exit;
    }

    $file = $_FILES['file'];
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (strtolower($ext) !== 'docx') {
        echo json_encode(['error' => 'Only .docx files allowed']);
        exit;
    }

    // Save and load docx
    $uploadPath = '../../Uploads/' . uniqid('docx_') . '.docx';
    move_uploaded_file($file['tmp_name'], $uploadPath);
    try {
        $phpWord = IOFactory::load($uploadPath);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Invalid .docx format']);
        exit;
    }

    $questions = [];
    $current_question = [];

    foreach ($phpWord->getSections() as $section) {
        foreach ($section->getElements() as $element) {
            $text = '';

            if ($element instanceof Text) {
                $text = $element->getText();
            } elseif ($element instanceof TextRun) {
                foreach ($element->getElements() as $sub) {
                    if ($sub instanceof Text) {
                        $text .= $sub->getText() . ' ';
                    }
                }
                $text = trim($text);
            }

            $text = trim($text);
            if ($text === '') continue;

            if (preg_match('/^Q\./i', $text)) {
                if (!empty($current_question) && count($current_question['options']) === 4) {
                    $questions[] = $current_question;
                }
                $current_question = [
                    'question_text' => trim(substr($text, 2)),
                    'options' => [],
                    'correct_option' => ''
                ];
            } elseif (preg_match('/^[A-Da-d]\./', $text)) {
                $opt_letter = strtoupper($text[0]);
                $opt_text = trim(substr($text, 2));

                if (str_ends_with($opt_text, '*')) {
                    $opt_text = rtrim($opt_text, '*');
                    $current_question['correct_option'] = $opt_letter;
                }

                $current_question['options'][] = $opt_text;
            }
        }
    }

    if (!empty($current_question) && count($current_question['options']) === 4) {
        $questions[] = $current_question;
    }

    if (empty($questions)) {
        echo json_encode(['error' => 'No valid questions found']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO questions (question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($questions as $q) {
        $stmt->bind_param("ssssss", $q['question_text'], $q['options'][0], $q['options'][1], $q['options'][2], $q['options'][3], $q['correct_option']);
        $stmt->execute();
    }
    $stmt->close();

    unlink($uploadPath);
    echo json_encode(['message' => 'Uploaded successfully', 'questions_uploaded' => count($questions)]);
} else {
    include '../../templates/upload_questions.html';
}

$conn->close();
