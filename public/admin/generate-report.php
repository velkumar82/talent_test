<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../../vendor/autoload.php';
use Dompdf\Dompdf;

// 1. Fetch student ID
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) die("Invalid ID");

// 2. Fetch report data via API
$res = @file_get_contents("http://localhost/Talent_Test/public/admin/generate-report-data.php?id=$id");
if (!$res) die("Failed to fetch student data.");

$data = json_decode($res, true);
if (isset($data['error'])) die("Error: " . $data['error']);

// 3. Assign data
$date = date('d-m-Y');
$name = htmlspecialchars($data['name']);
$mobile = htmlspecialchars($data['mobile']);
$score = (int) $data['score'];
$examDate = htmlspecialchars($data['exam_date']);
$concession = (int) $data['concession_percentage'];
$eligibleDepartments = $data['eligible_departments'] ?? [];

$institutionName = "Nadar Saraswathi College of Engineering and Technology";
$phone = "9095100235";
$email = "admissions@nscet.org";

// 4. Prepare department list
$departmentsList = '';
foreach ($eligibleDepartments as $dept) {
    $departmentsList .= "<li>" . htmlspecialchars($dept) . "</li>";
}

// 5. Load banner image from filesystem as base64
$bannerPath = realpath('../../assets/banner_nscet.png');
if (!$bannerPath || !file_exists($bannerPath)) {
    die("Banner image not found at: ../../assets/banner_nscet.png");
}
$bannerBase64 = base64_encode(file_get_contents($bannerPath));
$bannerSrc = 'data:image/png;base64,' . $bannerBase64;

// 6. Build HTML
$html = '<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: Arial, sans-serif; margin: 50px; font-size: 14px; line-height: 1.6; }
    .banner img { width: 100%; }
    h1 { text-align: center; color: ' . ($concession > 0 ? '#0d6efd' : '#dc3545') . '; font-size: 20px; margin-top: 20px; }
    ul { padding-left: 20px; margin-top: 0; }
    .signature { margin-top: 60px; }
    .info { margin-bottom: 10px; }
  </style>
</head>
<body>
  <div class="banner">
    <img src="' . $bannerSrc . '" alt="Institution Banner">
  </div>';

if ($concession > 0) {
  // ✅ Eligible content
  $html .= "
    <p class='info'><strong>Date:</strong> $date</p>
    <p><strong>To</strong><br>$name<br>Mobile: $mobile</p>
    <p>Dear $name,</p>
    <p>Greetings from $institutionName!</p>
    <p>After reviewing your score in the Talent Test conducted on <strong>$examDate</strong>
     you are <strong>provisionally eligible</strong> to apply for admission into the following departments:</p>
    <ul>$departmentsList</ul>
    <p>In recognition of your academic merit, you are eligible for a <strong>$concession% tuition fee concession</strong>.</p>
    <p>Please attach this letter with your admission application to claim the benefit.</p>";
} else {
  // ❌ Not eligible content
  $html .= "
    <p class='info'><strong>Date:</strong> $date</p>
    <p><strong>To</strong><br>$name<br>Mobile: $mobile</p>
    <p>Dear $name,</p>
    <p>Thank you for your interest in <strong>$institutionName</strong>.</p>
    <p>After reviewing your academic score  in the Talent Test conducted on <strong>$examDate</strong>, we regret to inform you that you are not eligible for a tuition fee concession.</p>
    <p>However, you may still apply for admission into the following departments under the general category:</p>
    <ul>$departmentsList</ul>
    <p>For assistance, reach us at <strong>$phone</strong> or <strong>$email</strong>.</p>";
}

$html .= "
    <p class='signature'>Best wishes,<br><strong>Admissions Cell</strong><br>$institutionName</p>
</body>
</html>";

// 7. Generate PDF
try {
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("Talent_Report_{$name}.pdf", ["Attachment" => false]);
} catch (Exception $e) {
    die("PDF Generation Error: " . $e->getMessage());
}
