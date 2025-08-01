<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$answers = json_decode($_POST['answers'], true);

// Save $answers to DB if needed here (not shown, since score is not required)

unset($_SESSION['questions']); // Optional cleanup

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Exam Submitted</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body class='d-flex align-items-center justify-content-center vh-100 bg-light'>
    <div class='text-center'>
        <h1 class='text-success'>🎉 Congratulations!</h1>
        <p class='lead'>You have completed the Talent Test successfully.</p>
        <a href='index.php' class='btn btn-primary mt-3'>Back to Dashboard</a>
    </div>
</body>

</html>";
?>
