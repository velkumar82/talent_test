<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set session to never expire (until browser closes)
ini_set('session.gc_maxlifetime', 0);
ini_set('session.cookie_lifetime', 0);

session_start();

// Autoloader check
$autoloadPath = __DIR__ . '/../../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    error_log("Vendor autoload not found at $autoloadPath", 3, '../../app.log');
    die("Error: Composer autoload not found. Run 'composer install' in the project root.");
}
require $autoloadPath;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextRun;

// Set JSON response
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
}

// Static Admin ID
define('ADMIN_ID', 1);

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_id'] !== ADMIN_ID) {
    error_log("Unauthorized access to upload.php: admin_id=" . ($_SESSION['admin_id'] ?? 'none'), 3, '../../app.log');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode(['error' => 'Unauthorized access']);
    } else {
        header('Location: login.php');
    }
    exit;
}

// DB connection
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
        // Check upload
        if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
            echo json_encode(['error' => 'No file uploaded']);
            exit;
        }
        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['error' => 'File upload error: ' . $file['error']]);
            exit;
        }
        if (!str_ends_with(strtolower($file['name']), '.docx')) {
            echo json_encode(['error' => 'Only .docx files allowed']);
            exit;
        }

        // Validate ZIP
        $zip = new ZipArchive();
        if ($zip->open($file['tmp_name'], ZipArchive::CHECKCONS) !== true) {
            echo json_encode(['error' => 'Invalid .docx file structure']);
            exit;
        }
        $zip->close();

        // Save to Uploads
        $uploads_dir = __DIR__ . '/../../Uploads';
        if (!is_dir($uploads_dir)) {
            mkdir($uploads_dir, 0755, true);
        }
        $tmp_file = tempnam($uploads_dir, 'docx_');
        if (!move_uploaded_file($file['tmp_name'], $tmp_file)) {
            echo json_encode(['error' => 'Could not save file']);
            exit;
        }

        // Parse docx
        $phpWord = IOFactory::load($tmp_file);
        $questions = [];
        $current_question = [];

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $text = '';

                if ($element instanceof Text) {
                    $text = $element->getText();
                } elseif ($element instanceof TextRun) {
                    foreach ($element->getElements() as $subElement) {
                        if ($subElement instanceof Text) {
                            $text .= $subElement->getText() . ' ';
                        }
                    }
                    $text = trim($text);
                }

                $text = trim($text);
                if ($text === '') continue;

                if (str_starts_with($text, 'Q.')) {
                    if ($current_question && count($current_question['options']) === 4) {
                        $questions[] = $current_question;
                    }
                    $current_question = [
                        'question_text' => trim(substr($text, 2)),
                        'options' => [],
                        'correct_option' => ''
                    ];
                } elseif (preg_match('/^[A-D]\./', $text)) {
                    $option_letter = substr($text, 0, 1);
                    $option_text = trim(substr($text, 2));

                    if (str_ends_with($option_text, '*')) {
                        $option_text = rtrim($option_text, '*');
                        $current_question['correct_option'] = $option_letter;
                    }

                    $current_question['options'][] = $option_text;
                }
            }
        }

        // Push last question
        if ($current_question && count($current_question['options']) === 4) {
            $questions[] = $current_question;
        }

        // Final validation
        if (empty($questions)) {
            echo json_encode(['error' => 'No valid questions found in the file']);
            exit;
        }

        // Save to DB
        $stmt = $conn->prepare("INSERT INTO questions (question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($questions as $q) {
            $stmt->bind_param(
                "ssssss",
                $q['question_text'],
                $q['options'][0],
                $q['options'][1],
                $q['options'][2],
                $q['options'][3],
                $q['correct_option']
            );
            $stmt->execute();
        }
        $stmt->close();

        unlink($tmp_file); // Clean temp file

        echo json_encode(['message' => 'Uploaded successfully', 'questions_uploaded' => count($questions)]);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Unexpected error: ' . $e->getMessage()]);
    }
} else {
    $template = __DIR__ . '/../../templates/upload_questions.html';
    if (!file_exists($template)) {
        die("Error: upload_questions.html not found.");
    }
    include $template;
}

$conn->close();
?>
