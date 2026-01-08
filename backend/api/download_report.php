<?php
// Download PDF report
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

requireAuth();

if (!isset($_GET['file'])) {
    die('No file specified');
}

$file = $_GET['file'];
$filepath = __DIR__ . '/../../uploads/reports/' . basename($file);

if (!file_exists($filepath)) {
    die('File not found');
}

// Get the HTML content
$html = file_get_contents($filepath);

// Set headers for download
header('Content-Type: text/html');
header('Content-Disposition: attachment; filename="' . basename($file, '.html') . '.html"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

// Output the file
echo $html;
exit;
?>
