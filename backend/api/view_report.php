<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

requireAuth();

// Helper function to normalize PDF file paths
function normalizePdfPath($pdfFile) {
    if (empty($pdfFile)) {
        return '';
    }
    
    // Remove any leading slashes for consistent processing
    $cleanPath = ltrim($pdfFile, '/');
    
    // If path already has 1/capstone/, just add leading /
    if (strpos($cleanPath, '1/capstone/') === 0) {
        return '/' . $cleanPath;
    }
    
    // If path starts with capstone/ (old format), replace with 1/capstone/
    if (strpos($cleanPath, 'capstone/') === 0) {
        return '/1/' . $cleanPath;
    }
    
    // If path is just uploads/reports/..., add 1/capstone/ prefix
    if (strpos($cleanPath, 'uploads/reports/') === 0) {
        return '/1/capstone/' . $cleanPath;
    }
    
    // Default: assume it's a relative path and add 1/capstone/ prefix
    return '/1/capstone/' . $cleanPath;
}

if (!isset($_GET['id'])) {
    die('Report ID is required');
}

$reportId = $_GET['id'];
$conn = getDBConnection();

// Get report details
$stmt = $conn->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->bind_param("i", $reportId);
$stmt->execute();
$result = $stmt->get_result();
$report = $result->fetch_assoc();
$stmt->close();

if (!$report) {
    die('Report not found');
}

// If report has a PDF file, check if it exists and redirect to it
if ($report['pdf_file']) {
    $pdfPath = __DIR__ . '/../../' . $report['pdf_file'];
    // For feeding program reports, regenerate if file doesn't exist or if we want fresh data
    if ($report['report_type'] !== 'feeding_program' && file_exists($pdfPath)) {
        $redirectPath = normalizePdfPath($report['pdf_file']);
        header('Location: ' . $redirectPath);
        exit;
    }
    // For feeding program, delete old file and regenerate to get latest data
    if ($report['report_type'] === 'feeding_program' && file_exists($pdfPath)) {
        unlink($pdfPath);
    }
}

// For feeding program reports without PDF, generate it on the fly
if ($report['report_type'] === 'feeding_program') {
    $data = json_decode($report['data'], true);
    
    if (!$data || !is_array($data)) {
        die('Invalid report data: Unable to parse report data');
    }
    
    $programId = $data['program_id'] ?? null;
    // Support both naming conventions: date_from/date_to or start_date/end_date
    $dateFrom = $data['date_from'] ?? $data['start_date'] ?? null;
    $dateTo = $data['date_to'] ?? $data['end_date'] ?? null;
    
    if (!$programId) {
        die('Invalid report data: Program ID is missing');
    }
    
    if (!$dateFrom || !$dateTo) {
        die('Invalid report data: Date range is missing. Please ensure the report has start_date/end_date or date_from/date_to in its data.');
    }
    
    // Generate report on the fly
    include __DIR__ . '/generate_feeding_report.php';
    
    try {
        $pdfPath = generateFeedingProgramReport(
            $programId, 
            $dateFrom, 
            $dateTo, 
            $report['title'], 
            $report['description'] ?? ''
        );
        
        // Update the report with the generated PDF path
        $updateStmt = $conn->prepare("UPDATE reports SET pdf_file = ? WHERE id = ?");
        $updateStmt->bind_param("si", $pdfPath, $reportId);
        $updateStmt->execute();
        $updateStmt->close();
        
        // Redirect to the generated PDF
        $redirectPath = normalizePdfPath($pdfPath);
        header('Location: ' . $redirectPath);
        exit;
    } catch (Exception $e) {
        die('Error generating report: ' . $e->getMessage());
    }
}

$conn->close();
die('Report type not supported for on-the-fly generation');
?>
