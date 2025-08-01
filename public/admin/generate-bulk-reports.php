<?php
require('fpdf/fpdf.php');

// Database connection
$conn = new mysqli("localhost", "root", "", "talent_test");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// If form is submitted
if (isset($_POST['report_date'])) {
    $selectedDate = $_POST['report_date'];

    $stmt = $conn->prepare("SELECT name, mobile, score 
                        FROM students 
                        WHERE DATE(start_time) = ? AND completed = 1 
                        ORDER BY start_time");
    $stmt->bind_param("s", $selectedDate);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        die("No records found for selected date.");
    }

    // Generate PDF
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);
    // Logos
$pdf->Image('../assets/College_logo.jpg', 10, 10, 30); // Left logo
$pdf->Image('../assets/naac.jpg', 170, 10, 25);          // Right logo

// Move to next line
$pdf->SetY(15);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 7, 'Theni Melapettai Hindu Nadargal Uravinmurai', 0, 1, 'C');

$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, 'NADAR SARASWATHI COLLEGE OF ENGINEERING & TECHNOLOGY', 0, 1, 'C');

$pdf->SetFont('Arial', '', 10);
$pdf->MultiCell(0, 6,
    "Approved by AICTE, New Delhi & Affiliated to Anna University, Chennai\n" .
    "Accredited by NAAC with 'A' Grade | An ISO 9001:2015 Certified Institution\n" .
    "Vadapudupatti, Annanji (PO), Theni - 625531.",
    0, 'C'
);

// Space after header
$pdf->Ln(5);

// Horizontal line
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(5);


    // Header
    $pdf->SetFillColor(0, 102, 204);
    $pdf->SetTextColor(255);
    $pdf->Cell(0, 12, "Talent Test Report - " . date("d M Y", strtotime($selectedDate)), 0, 1, 'C', true);
    $pdf->Ln(5);

    // Table Header
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetFillColor(224, 235, 255);
    $pdf->SetTextColor(0);
    $pdf->Cell(10, 10, 'S.No', 1, 0, 'C', true);
    $pdf->Cell(55, 10, 'Name', 1, 0, 'C', true);
    $pdf->Cell(40, 10, 'Mobile', 1, 0, 'C', true);
    $pdf->Cell(20, 10, 'Score(50)', 1, 1, 'C', true);

    // Table Rows
    $pdf->SetFont('Arial', '', 12);
    $sno = 1;
    while ($row = $result->fetch_assoc()) {
        $pdf->Cell(10, 8, $sno++, 1);
        $pdf->Cell(55, 8, $row['name'], 1);
        $pdf->Cell(40, 8, $row['mobile'], 1);
        $pdf->Cell(35, 8, $row['exam_time'], 1);
        $pdf->Cell(20, 8, $row['score'], 1);
        $pdf->Ln();
    }

    $pdf->Output('D', "Talent_Report_" . $selectedDate . ".pdf");
    exit;
}
?>

<!-- Simple HTML form -->
<!DOCTYPE html>
<html>
<head>
  <title>Select Date - >NSCET - RISE 2025(Recognition of Intelligent Students Excellence)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container mt-5">
    <div class="card shadow">
      <div class="card-body">
        <h4 class="mb-4">Download Talent Test Report by Date</h4>
        <form method="POST">
          <div class="mb-3">
            <label for="report_date" class="form-label">Select Date:</label>
            <input type="date" name="report_date" id="report_date" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-primary">Download Report</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
