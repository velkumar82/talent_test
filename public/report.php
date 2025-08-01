<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

$studentId = $_SESSION['student_id'];
$conn = new mysqli('localhost', 'root', '', 'talent_test');

$student = $conn->query("SELECT * FROM students WHERE id = $studentId")->fetch_assoc();
$answers = $conn->query("SELECT sa.*, q.question_text, q.correct_option FROM student_answers sa JOIN questions q ON sa.question_id = q.id WHERE sa.student_id = $studentId");

$score = 0;
$total = 0;
$report = [];

while ($row = $answers->fetch_assoc()) {
    $total++;
    if ($row['is_correct']) $score++;
    $report[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
  <title>>NSCET - RISE 2025(Recognition of Intelligent Students Excellance)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <div class="container">
    <h2>Test Report</h2>
    <p><strong>Name:</strong> <?= htmlspecialchars($student['name']) ?></p>
    <p><strong>Mobile:</strong> <?= htmlspecialchars($student['mobile']) ?></p>
    <p><strong>Score:</strong> <?= "$score / $total" ?></p>

    <hr>

    <h4>Answers</h4>
    <table class="table table-bordered">
      <thead>
        <tr>
          <th>#</th>
          <th>Question</th>
          <th>Your Answer</th>
          <th>Correct Answer</th>
          <th>Result</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($report as $index => $row): ?>
          <tr class="<?= $row['is_correct'] ? 'table-success' : 'table-danger' ?>">
            <td><?= $index + 1 ?></td>
            <td><?= htmlspecialchars($row['question_text']) ?></td>
            <td><?= htmlspecialchars($row['selected_option']) ?></td>
            <td><?= htmlspecialchars($row['correct_option']) ?></td>
            <td><?= $row['is_correct'] ? 'Correct' : 'Wrong' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
