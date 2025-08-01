<?php
session_start();

// If not logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard | Talent Test</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .card-link:hover {
      background-color: #f8f9fa;
      box-shadow: 0 0 8px rgba(0,0,0,0.1);
    }
    .card-icon {
      font-size: 2rem;
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-primary">
  <div class="container">
    <span class="navbar-brand">Talent Test Admin Dashboard</span>
    <span class="text-white">Logged in as <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></span>
  </div>
</nav>

<!-- MAIN CONTENT -->
<div class="container mt-4">
  <?php if ($flash): ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-dismissible fade show" role="alert">
      <?php echo htmlspecialchars($flash['message']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <h3 class="mb-4">Quick Actions</h3>
  <div class="row g-4">

    <div class="col-md-4">
      <a href="upload.php" class="text-decoration-none text-dark">
        <div class="card card-link p-3 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="card-icon mb-2">📤</div>
            <h5 class="card-title">Upload Questions</h5>
            <p class="card-text">Upload .docx file with formatted questions.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-4">
      <a href="questions.php" class="text-decoration-none text-dark">
        <div class="card card-link p-3 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="card-icon mb-2">📋</div>
            <h5 class="card-title">View Questions</h5>
            <p class="card-text">Manage, view, and delete uploaded questions.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-4">
      <a href="settings.php" class="text-decoration-none text-dark">
        <div class="card card-link p-3 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="card-icon mb-2">⚙️</div>
            <h5 class="card-title">Exam Settings</h5>
            <p class="card-text">Configure duration, marks, and concession rules.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-4">
      <a href="report.php" class="text-decoration-none text-dark">
        <div class="card card-link p-3 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="card-icon mb-2">📄</div>
            <h5 class="card-title">Generate Report</h5>
            <p class="card-text">Download result letters for students.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-4">
      <a href="logout.php" class="text-decoration-none text-dark">
        <div class="card card-link p-3 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="card-icon mb-2">🚪</div>
            <h5 class="card-title">Logout</h5>
            <p class="card-text">Securely sign out of the admin panel.</p>
          </div>
        </div>
      </a>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
