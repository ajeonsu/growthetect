<?php
// Suppress all errors and warnings that might be output
error_reporting(0);
ini_set('display_errors', 0);

// Start output buffering immediately
ob_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

requireAuth();

// Clear everything and start fresh
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

// Remove any whitespace that might have been output
ob_clean();

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'generate') {
        // Generate report
        $title = $_POST['title'] ?? '';
        $report_type = $_POST['report_type'] ?? '';
        $description = $_POST['description'] ?? '';
        $report_month = $_POST['report_month'] ?? null;
        $pdf_file = $_POST['pdf_file'] ?? null;
        $data = $_POST['data'] ?? '{}';
        $status = $_SESSION['user_role'] === 'nutritionist' ? 'pending' : 'draft';
        $user_id = $_SESSION['user_id'];
        
        // Add report_month to data JSON
        $dataArray = json_decode($data, true);
        if ($report_month) {
            $dataArray['report_month'] = $report_month;
        }
        $data = json_encode($dataArray);
        
        $stmt = $conn->prepare("INSERT INTO reports (title, report_type, description, data, pdf_file, status, generated_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssi", $title, $report_type, $description, $data, $pdf_file, $status, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Report generated successfully', 'report_id' => $stmt->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
        }
        $stmt->close();
        
    } elseif ($action === 'approve' || $action === 'reject') {
        // Approve or reject report (administrator/principal only)
        if ($_SESSION['user_role'] !== 'administrator' && $_SESSION['user_role'] !== 'principal') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            exit;
        }
        
        $report_id = $_POST['report_id'] ?? '';
        $notes = $_POST['notes'] ?? '';
        $user_id = $_SESSION['user_id'];
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $stmt = $conn->prepare("UPDATE reports SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_notes = ? WHERE id = ?");
        $stmt->bind_param("sisi", $status, $user_id, $notes, $report_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Report ' . $status . ' successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
        }
        $stmt->close();
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get single report by ID
    if (isset($_GET['id'])) {
        $report_id = $_GET['id'];
        $sql = "SELECT r.*, 
                u1.name as generated_by_name,
                u2.name as reviewed_by_name
                FROM reports r
                LEFT JOIN users u1 ON r.generated_by = u1.id
                LEFT JOIN users u2 ON r.reviewed_by = u2.id
                WHERE r.id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $row['data'] = json_decode($row['data'], true);
            echo json_encode(['success' => true, 'report' => $row]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Report not found']);
        }
        $stmt->close();
        exit;
    }
    
    // Get reports list
    $status = $_GET['status'] ?? '';
    $type = $_GET['type'] ?? '';
    
    $sql = "SELECT r.*, 
            u1.name as generated_by_name,
            u2.name as reviewed_by_name
            FROM reports r
            LEFT JOIN users u1 ON r.generated_by = u1.id
            LEFT JOIN users u2 ON r.reviewed_by = u2.id
            WHERE 1=1";
    $params = [];
    $types = '';
    
    if ($status) {
        $sql .= " AND r.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if ($type) {
        $sql .= " AND r.report_type = ?";
        $params[] = $type;
        $types .= 's';
    }
    
    // Filter based on user role
    if ($_SESSION['user_role'] === 'nutritionist') {
        $sql .= " AND r.generated_by = ?";
        $params[] = $_SESSION['user_id'];
        $types .= 'i';
    }
    
    $sql .= " ORDER BY r.generated_at DESC";
    
    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $row['data'] = json_decode($row['data'], true);
        $reports[] = $row;
    }
    
    echo json_encode(['success' => true, 'reports' => $reports]);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // Delete report
    parse_str(file_get_contents("php://input"), $_DELETE);
    $report_id = $_GET['id'] ?? $_DELETE['id'] ?? '';
    
    if (!$report_id) {
        echo json_encode(['success' => false, 'message' => 'Report ID is required']);
        exit;
    }
    
    // Check if report belongs to current user (nutritionist only can delete their own reports)
    if ($_SESSION['user_role'] === 'nutritionist') {
        $stmt = $conn->prepare("DELETE FROM reports WHERE id = ? AND generated_by = ?");
        $stmt->bind_param("ii", $report_id, $_SESSION['user_id']);
    } else {
        // Principal can delete any report
        $stmt = $conn->prepare("DELETE FROM reports WHERE id = ?");
        $stmt->bind_param("i", $report_id);
    }
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Report deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Report not found or you do not have permission to delete it']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
    }
    $stmt->close();
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT' || (isset($_POST['action']) && $_POST['action'] === 'update')) {
    // Clean all buffers
    while (ob_get_level()) { ob_end_clean(); }
    
    // Update report
    $report_id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $report_type = trim($_POST['report_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $report_month = $_POST['report_month'] ?? null;
    
    if (!$report_id) {
        die(json_encode(['success' => false, 'message' => 'Report ID is required']));
    }
    
    if (empty($title)) {
        die(json_encode(['success' => false, 'message' => 'Report title is required']));
    }
    
    if (empty($report_type)) {
        die(json_encode(['success' => false, 'message' => 'Report type is required']));
    }
    
    // Get current report data
    $checkStmt = $conn->prepare("SELECT data, generated_by, status FROM reports WHERE id = ?");
    $checkStmt->bind_param("i", $report_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        $checkStmt->close();
        die(json_encode(['success' => false, 'message' => 'Report not found']));
    }
    
    $currentReport = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // Check permissions
    if ($_SESSION['user_role'] === 'nutritionist') {
        if ($currentReport['generated_by'] != $_SESSION['user_id']) {
            die(json_encode(['success' => false, 'message' => 'You do not have permission to edit this report']));
        }
        
        if ($currentReport['status'] === 'approved') {
            die(json_encode(['success' => false, 'message' => 'Cannot edit an approved report']));
        }
    }
    
    // Update report_month in data field
    $dataArray = json_decode($currentReport['data'], true) ?: [];
    if ($report_month) {
        $dataArray['report_month'] = $report_month;
    } else {
        unset($dataArray['report_month']);
    }
    $data = json_encode($dataArray);
    
    // Update the report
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
        die(json_encode(['success' => false, 'message' => 'Database error: ' . $error]));
    }
}

$conn->close();