<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Nadar Saraswathi College of Engineering & Technology - Login</title>
    <style>
        body { font-family: Arial, sans-serif; margin:0; padding:0; background: #f9f9f9;}
        .branding { display: flex; align-items: center; justify-content: center; gap: 32px; margin-top: 24px;}
        .branding img { height: 110px; object-fit: contain; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);}
        .info-block { text-align: center; margin-top: 20px;}
        .info-block h2 { margin-bottom: 5px; font-size: 1.2em; color: #343475;}
        .info-block h1 { margin-top: 0; margin-bottom: 12px; font-size: 2.2em; letter-spacing: 1px; color: #14255b; }
        .info-block .details { font-size: 1.05em; color: #2d3857;}
        .info-block .date { margin-top: 9px; font-size: 1em; color: #95580b; font-style: italic;}
        .form-container { background: #fff; padding: 30px 30px 15px 30px; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.12); width: 350px; margin: 32px auto 24px auto;}
        .form-container h3 { text-align: center; margin: 0 0 25px 0; }
        .form-group { margin-bottom: 20px;}
        label { display:block; margin-bottom: 7px; color: #222; font-weight: 600; }
        input[type="text"] { width: 100%; padding: 10px; font-size: 1em; border: 1px solid #bbb; border-radius: 4px;}
        .btn { background: #082d6c; color: #fff; border: none; padding: 10px 24px; border-radius: 4px; font-size: 1em; cursor: pointer;}
        .alert { padding: 10px 18px; border-radius: 6px; margin-bottom: 16px; }
        .alert-danger { background: #fce4e4; color: #9e1a1a; border: 1px solid #f5c5c5;}
        .alert-success { background: #e6fadc; color: #187133; border: 1px solid #95d6a5;}
    </style>
</head>
<body>
   <head>
    <style>
        .branding {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }
        .branding img {
            height: 80px; /* Adjust as needed */
        }
        .info-block {
            text-align: center;
            margin-top: 20px;
        }
        .details {
            font-size: 1.1em;
            margin-top: 10px;
        }
    </style>
</head>

<body>
    <div class="branding">
        <img src="../assets/College_logo.webp" alt="Nadar Saraswathi College Logo">
        <img src="../assets/naac.jpg" alt="NAAC Accredited A Grade">
    </div>
    <div class="info-block">
        <h2>Theni Melapettai Hindu Nadargal Uravinmurai</h2>
        <h1>NADAR SARASWATHI COLLEGE OF ENGINEERING &amp; TECHNOLOGY</h1>
        <div class="details">
            Approved by <b>AICTE, New Delhi</b> &amp; Affiliated to <b>Anna University, Chennai</b><br>
            Accredited by <b>NAAC with 'A' Grade</b> &nbsp;|&nbsp; An <b>ISO 9001:2015</b> Certified Institution<br>
            Vadapudupatti, Annanji (PO), Theni - 625531.
        </div>
    </div>
</body>
     
</html>

<?php
session_start();
require '../vendor/autoload.php';

// Database connection
$conn = new mysqli('localhost', 'root', '', 'talent_test');
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error, 3, '../app.log');
    die("Database connection failed");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $mobile = filter_input(INPUT_POST, 'mobile', FILTER_SANITIZE_STRING);
    
    if (empty($name) || empty($mobile)) {
        $_SESSION['flash'] = ['message' => 'Name and mobile are required', 'type' => 'danger'];
        error_log("Validation failed: Name or mobile empty", 3, '../app.log');
    } else {
        try {
            $session_id = bin2hex(random_bytes(16));
            $stmt = $conn->prepare("INSERT INTO students (name, mobile, session_id, start_time) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("sss", $name, $mobile, $session_id);
            if ($stmt->execute()) {
                $_SESSION['student_id'] = $conn->insert_id;
                error_log("Student registered: $name, ID: {$_SESSION['student_id']}", 3, '../app.log');
                $stmt->close();
                $conn->close();
                header('Location: exam.php');
                exit;
            } else {
                error_log("Failed to insert student: " . $stmt->error, 3, '../app.log');
                $_SESSION['flash'] = ['message' => 'Error registering student', 'type' => 'danger'];
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("Error registering student: " . $e->getMessage(), 3, '../app.log');
            $_SESSION['flash'] = ['message' => 'Server error: ' . $e->getMessage(), 'type' => 'danger'];
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$conn->close();
include '../templates/login.html';
?>
