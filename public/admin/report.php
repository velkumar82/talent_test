<?php
session_start();

// Only allow admin (assuming admin ID = 1)
define('ADMIN_ID', 1);

if (!isset($_SESSION['admin_id']) || $_SESSION['admin_id'] !== ADMIN_ID) {
    header('Location: login.php');
    exit;
}

// Just load the HTML interface
$template = __DIR__ . '/../../templates/report.html';
if (!file_exists($template)) {
    die("Report interface not found.");
}

include $template;
