<?php
// Clean minimal update endpoint
while (ob_get_level()) ob_end_clean();

require_once __DIR__ . '/../../config/database.php';
session_start();

// Verify auth
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Not authenticated']));
}

// Get input
$report_id = intval($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$report_type = trim($_POST['report_type'] ?? '');
$description = trim($_POST['description'] ?? '');
$report_month = $_POST['report_month'] ?? null;

// Validate
if (!$report_id || !$title || !$report_type) {
    die(json_encode(['success' => false, 'message' => 'Missing required fields']));
}

$conn = getDBConnection();

// Get current report
$stmt = $conn->prepare("SELECT data, generated_by, status FROM reports WHERE id = ?");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    die(json_encode(['success' => false, 'message' => 'Report not found']));
}

$current = $result->fetch_assoc();
$stmt->close();

// Check permissions
if ($_SESSION['user_role'] === 'nutritionist') {
    if ($current['generated_by'] != $_SESSION['user_id']) {
        $conn->close();
        die(json_encode(['success' => false, 'message' => 'Permission denied']));
    }
    if ($current['status'] === 'approved') {
        $conn->close();
        die(json_encode(['success' => false, 'message' => 'Cannot edit approved report']));
    }
}

// Update data JSON
$dataArray = json_decode($current['data'], true) ?: [];
if ($report_month) {
    $dataArray['report_month'] = $report_month;
} else {
    unset($dataArray['report_month']);
}
$data = json_encode($dataArray);

// Update
$stmt = $conn->prepare("UPDATE reports SET title = ?, report_type = ?, description = ?, data = ? WHERE id = ?");
$stmt->bind_param("ssssi", $title, $report_type, $description, $data, $report_id);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    die(json_encode(['success' => true, 'message' => 'Report updated successfully']));
} else {
    $error = $stmt->error;
    $stmt->close();
    $conn->close();
    die(json_encode(['success' => false, 'message' => 'Update failed: ' . $error]));
}
