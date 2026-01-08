<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

requireAuth();
header('Content-Type: application/json');

$conn = getDBConnection();
$type = $_GET['type'] ?? 'nutritionist';
$grade = $_GET['grade'] ?? null;

// Helper function to get BMI distribution with optional grade filter
function getBMIDistribution($conn, $grade = null) {
    $gradeJoin = $grade && $grade !== 'all' ? 'JOIN students s ON b1.student_id = s.id' : '';
    $gradeWhere = $grade && $grade !== 'all' ? 'WHERE s.grade_level = ' . intval($grade) : '';
    
    $sql = "SELECT b1.bmi_status, COUNT(DISTINCT b1.student_id) as count
            FROM bmi_records b1
            INNER JOIN (
                SELECT student_id, MAX(measured_at) as max_date
                FROM bmi_records
                GROUP BY student_id
            ) b2 ON b1.student_id = b2.student_id AND b1.measured_at = b2.max_date
            {$gradeJoin}
            {$gradeWhere}
            GROUP BY b1.bmi_status";
    
    $result = $conn->query($sql);
    $distribution = [];
    while ($row = $result->fetch_assoc()) {
        $distribution[$row['bmi_status']] = intval($row['count']);
    }
    return $distribution;
}

// Helper function to get recent BMI records
function getRecentBMIRecords($conn, $grade = null, $limit = 100) {
    $gradeWhere = $grade && $grade !== 'all' ? 'WHERE s.grade_level = ' . intval($grade) : '';
    
    $sql = "SELECT b1.*, s.first_name, s.last_name, s.lrn
            FROM bmi_records b1
            INNER JOIN (
                SELECT student_id, MAX(measured_at) as max_date
                FROM bmi_records
                GROUP BY student_id
            ) b2 ON b1.student_id = b2.student_id AND b1.measured_at = b2.max_date
            JOIN students s ON b1.student_id = s.id
            {$gradeWhere}
            ORDER BY b1.measured_at DESC
            LIMIT {$limit}";
    
    $result = $conn->query($sql);
    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    return $records;
}

if ($type === 'nutritionist') {
    $gradeFilter = ($grade && $grade !== 'all') ? " WHERE grade_level = " . intval($grade) : '';
    
    $result = $conn->query("SELECT COUNT(*) as total FROM students" . $gradeFilter);
    $total_students = $result->fetch_assoc()['total'];
    
    $bmi_distribution = getBMIDistribution($conn, $grade);
    
    $result = $conn->query("SELECT COUNT(*) as total FROM feeding_programs WHERE status = 'active'");
    $active_programs = $result->fetch_assoc()['total'];
    
    $recent_records = getRecentBMIRecords($conn, $grade);
    
    echo json_encode([
        'success' => true,
        'total_students' => $total_students,
        'bmi_distribution' => $bmi_distribution,
        'active_programs' => $active_programs,
        'recent_records' => $recent_records
    ]);
} else {
    // Administrator dashboard
    $result = $conn->query("SELECT COUNT(*) as total FROM reports WHERE status = 'pending'");
    $pending_reports = $result->fetch_assoc()['total'];
    
    $result = $conn->query("SELECT COUNT(*) as total FROM students");
    $total_students = $result->fetch_assoc()['total'];
    
    $bmi_distribution = getBMIDistribution($conn);
    
    $sql = "SELECT r.*, u.name as generated_by_name
            FROM reports r
            JOIN users u ON r.generated_by = u.id
            WHERE r.status = 'pending'
            ORDER BY r.generated_at DESC
            LIMIT 5";
    $result = $conn->query($sql);
    
    $pending_reports_list = [];
    while ($row = $result->fetch_assoc()) {
        $pending_reports_list[] = $row;
    }
    
    // Get approved reports list
    $sql = "SELECT r.*, u.name as generated_by_name
            FROM reports r
            JOIN users u ON r.generated_by = u.id
            WHERE r.status = 'approved'
            ORDER BY r.reviewed_at DESC
            LIMIT 20";
    $result = $conn->query($sql);
    
    $approved_reports_list = [];
    while ($row = $result->fetch_assoc()) {
        $approved_reports_list[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'pending_reports' => $pending_reports,
        'total_students' => $total_students,
        'bmi_distribution' => $bmi_distribution,
        'pending_reports_list' => $pending_reports_list,
        'approved_reports_list' => $approved_reports_list
    ]);
}

$conn->close();
?>
