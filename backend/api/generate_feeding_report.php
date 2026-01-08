<?php
// Check if this file is being included or accessed directly
$isDirectAccess = basename($_SERVER['PHP_SELF']) === 'generate_feeding_report.php';

// Only set headers and require auth if accessed directly
if ($isDirectAccess) {
    ob_start();
    header('Content-Type: application/json');
    ini_set('display_errors', 0);
    error_reporting(0);
    
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../auth/auth_helper.php';
    
    requireAuth();
    ob_clean();
} else {
    // When included, just require the necessary files
    require_once __DIR__ . '/../../config/database.php';
}

function generateFeedingProgramReport($programId, $dateFrom, $dateTo, $reportTitle, $description) {
    $conn = getDBConnection();
    
    // Get program details
    $stmt = $conn->prepare("SELECT * FROM feeding_programs WHERE id = ?");
    $stmt->bind_param("i", $programId);
    $stmt->execute();
    $program = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$program) {
        throw new Exception('Feeding program not found');
    }
    
    // Get beneficiaries - if none exist, get all malnourished students
    $sql = "SELECT 
                fpb.id as beneficiary_id,
                fpb.enrollment_date,
                s.id as student_id,
                s.lrn,
                CONCAT(s.first_name, ' ', COALESCE(s.middle_name, ''), ' ', s.last_name) as full_name,
                s.gender,
                s.age,
                s.grade_level
            FROM feeding_program_beneficiaries fpb
            JOIN students s ON fpb.student_id = s.id
            WHERE fpb.feeding_program_id = ?
            ORDER BY s.grade_level, s.last_name, s.first_name";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $programId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tempBeneficiaries = [];
    while ($row = $result->fetch_assoc()) {
        $tempBeneficiaries[] = $row;
    }
    $stmt->close();
    
    // If no beneficiaries enrolled, get all malnourished students
    if (empty($tempBeneficiaries)) {
        $sql = "SELECT DISTINCT
                    s.id as student_id,
                    s.lrn,
                    CONCAT(s.first_name, ' ', COALESCE(s.middle_name, ''), ' ', s.last_name) as full_name,
                    s.gender,
                    s.age,
                    s.grade_level,
                    NULL as beneficiary_id,
                    ? as enrollment_date
                FROM students s
                JOIN bmi_records b ON s.id = b.student_id
                WHERE (b.bmi_status = 'Severely Wasted' OR b.bmi_status = 'Wasted')
                AND b.measured_at = (
                    SELECT MAX(b2.measured_at)
                    FROM bmi_records b2
                    WHERE b2.student_id = s.id
                )
                ORDER BY s.grade_level, s.last_name, s.first_name";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $program['start_date']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $tempBeneficiaries[] = $row;
        }
        $stmt->close();
    }
    
    // Now process each beneficiary
    $result = $tempBeneficiaries;
    
    $beneficiaries = [];
    $stats = [
        'total_beneficiaries' => 0,
        'improved' => 0,
        'maintained' => 0,
        'declined' => 0,
        'no_data' => 0
    ];
    
    foreach ($result as $row) {
        $stats['total_beneficiaries']++;
        $studentId = $row['student_id'];
        $enrollmentDate = $row['enrollment_date'];
        
        // Get before BMI (closest to start date or enrollment date, whichever is earlier)
        $beforeRefDate = min($dateFrom, $enrollmentDate);
        $beforeStmt = $conn->prepare("SELECT weight, height, bmi, bmi_status, measured_at 
            FROM bmi_records 
            WHERE student_id = ? AND DATE(measured_at) <= DATE(?)
            ORDER BY measured_at DESC
            LIMIT 1");
        $beforeStmt->bind_param("is", $studentId, $beforeRefDate);
        $beforeStmt->execute();
        $beforeResult = $beforeStmt->get_result();
        $beforeBmi = $beforeResult->fetch_assoc();
        $beforeStmt->close();
        
        // Get after BMI (latest record after the start date, preferably within date range but can be outside)
        $afterStmt = $conn->prepare("SELECT weight, height, bmi, bmi_status, measured_at 
            FROM bmi_records 
            WHERE student_id = ? AND DATE(measured_at) >= DATE(?)
            ORDER BY measured_at DESC
            LIMIT 1");
        $afterStmt->bind_param("is", $studentId, $dateFrom);
        $afterStmt->execute();
        $afterResult = $afterStmt->get_result();
        $afterBmi = $afterResult->fetch_assoc();
        $afterStmt->close();
        
        // Get attendance data (only if beneficiary_id exists)
        $attendance = ['total_days' => 0, 'days_present' => 0];
        if ($row['beneficiary_id']) {
            $attStmt = $conn->prepare("SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN present = 1 THEN 1 ELSE 0 END) as days_present
                FROM feeding_program_attendance
                WHERE beneficiary_id = ? AND DATE(attendance_date) BETWEEN ? AND ?");
            $attStmt->bind_param("iss", $row['beneficiary_id'], $dateFrom, $dateTo);
            $attStmt->execute();
            $attResult = $attStmt->get_result();
            $attendance = $attResult->fetch_assoc();
            $attStmt->close();
        }
        
        $row['before_weight'] = $beforeBmi['weight'] ?? null;
        $row['before_height'] = $beforeBmi['height'] ?? null;
        $row['before_bmi'] = $beforeBmi['bmi'] ?? null;
        $row['before_status'] = $beforeBmi['bmi_status'] ?? null;
        $row['before_date'] = $beforeBmi['measured_at'] ?? null;
        
        $row['after_weight'] = $afterBmi['weight'] ?? null;
        $row['after_height'] = $afterBmi['height'] ?? null;
        $row['after_bmi'] = $afterBmi['bmi'] ?? null;
        $row['after_status'] = $afterBmi['bmi_status'] ?? null;
        $row['after_date'] = $afterBmi['measured_at'] ?? null;
        
        $row['total_days'] = $attendance['total_days'] ?? 0;
        $row['days_present'] = $attendance['days_present'] ?? 0;
        
        if ($row['before_bmi'] && $row['after_bmi']) {
            $bmiChange = $row['after_bmi'] - $row['before_bmi'];
            $row['bmi_change'] = round($bmiChange, 2);
            $row['weight_change'] = round($row['after_weight'] - $row['before_weight'], 2);
            
            if (strpos($row['before_status'], 'Underweight') !== false) {
                if ($bmiChange > 0.5) $stats['improved']++;
                elseif ($bmiChange < -0.5) $stats['declined']++;
                else $stats['maintained']++;
            } else {
                if (abs($bmiChange) < 0.5) $stats['maintained']++;
                else $stats['declined']++;
            }
        } else {
            $row['bmi_change'] = null;
            $row['weight_change'] = null;
            $stats['no_data']++;
        }
        
        $row['attendance_rate'] = $row['total_days'] > 0 ? 
            round(($row['days_present'] / $row['total_days']) * 100, 1) : 0;
        
        $beneficiaries[] = $row;
    }
    
    $html = generateReportHTML($program, $reportTitle, $description, $dateFrom, $dateTo, $beneficiaries, $stats);
    
    $filename = 'report_' . time() . '_' . uniqid() . '.html';
    $uploadDir = __DIR__ . '/../../uploads/reports/';
    
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $filepath = $uploadDir . $filename;
    file_put_contents($filepath, $html);
    
    $conn->close();
    
    return '1/capstone/uploads/reports/' . $filename;
}

function generateReportHTML($program, $title, $description, $dateFrom, $dateTo, $beneficiaries, $stats) {
    ob_start();
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($title); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #16a34a; padding-bottom: 20px; }
        .header h1 { color: #16a34a; margin: 10px 0; }
        .header p { margin: 5px 0; color: #666; }
        .program-info { background: #f0fdf4; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #16a34a; }
        .program-info h3 { margin-top: 0; color: #15803d; }
        .summary { background: #f3f4f6; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
        .summary h2 { margin-top: 0; color: #1f2937; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-top: 15px; }
        .stat-box { background: white; padding: 15px; border-radius: 5px; text-align: center; border-left: 4px solid #16a34a; }
        .stat-box.improved { border-left-color: #10b981; }
        .stat-box.maintained { border-left-color: #3b82f6; }
        .stat-box.declined { border-left-color: #f59e0b; }
        .stat-box.no-data { border-left-color: #9ca3af; }
        .stat-label { font-size: 12px; color: #6b7280; font-weight: bold; text-transform: uppercase; }
        .stat-value { font-size: 24px; font-weight: bold; color: #1f2937; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 11px; }
        th { background: #16a34a; color: white; padding: 12px 8px; text-align: left; font-size: 11px; }
        td { padding: 10px 8px; border-bottom: 1px solid #e5e7eb; }
        tr:hover { background: #f9fafb; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; display: inline-block; }
        .status-severely { background: #fecaca; color: #991b1b; }
        .status-underweight { background: #fef3c7; color: #92400e; }
        .status-normal { background: #d1fae5; color: #065f46; }
        .status-overweight { background: #fed7aa; color: #9a3412; }
        .status-obese { background: #fecaca; color: #991b1b; }
        .change-positive { color: #059669; font-weight: bold; }
        .change-negative { color: #dc2626; font-weight: bold; }
        .change-neutral { color: #6b7280; }
        .footer { margin-top: 50px; text-align: center; color: #6b7280; font-size: 12px; border-top: 1px solid #e5e7eb; padding-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>GROWTHetect</h1>
        <h2><?php echo htmlspecialchars($title); ?></h2>
        <p><strong>Report Period:</strong> <?php echo date('M d, Y', strtotime($dateFrom)) . ' - ' . date('M d, Y', strtotime($dateTo)); ?></p>
        <p><strong>Generated:</strong> <?php echo date('F d, Y h:i A'); ?></p>
    </div>
    
    <div class="program-info">
        <h3><?php echo htmlspecialchars($program['name']); ?></h3>
        <p><strong>Program Duration:</strong> <?php echo date('M d, Y', strtotime($program['start_date'])) . ' - ' . date('M d, Y', strtotime($program['end_date'])); ?></p>
        <?php if ($description): ?>
        <p><strong>Description:</strong> <?php echo htmlspecialchars($description); ?></p>
        <?php endif; ?>
    </div>
    
    <div class="summary">
        <h2>Program Impact Summary</h2>
        <p><strong>Total Beneficiaries:</strong> <?php echo $stats['total_beneficiaries']; ?></p>
        
        <div class="stats-grid">
            <div class="stat-box improved">
                <div class="stat-label">Improved</div>
                <div class="stat-value"><?php echo $stats['improved']; ?></div>
            </div>
            <div class="stat-box maintained">
                <div class="stat-label">Maintained</div>
                <div class="stat-value"><?php echo $stats['maintained']; ?></div>
            </div>
            <div class="stat-box declined">
                <div class="stat-label">Declined</div>
                <div class="stat-value"><?php echo $stats['declined']; ?></div>
            </div>
            <div class="stat-box no-data">
                <div class="stat-label">No After Data</div>
                <div class="stat-value"><?php echo $stats['no_data']; ?></div>
            </div>
        </div>
    </div>
    
    <h3>Beneficiary Progress Details</h3>
    <table>
        <thead>
            <tr>
                <th>LRN</th>
                <th>Student Name</th>
                <th>Grade</th>
                <th colspan="3">Before (Start)</th>
                <th colspan="3">After (Current)</th>
                <th>BMI Change</th>
                <th>Weight Change</th>
            </tr>
            <tr style="background: #059669;">
                <th></th>
                <th></th>
                <th></th>
                <th>Weight</th>
                <th>BMI</th>
                <th>Status</th>
                <th>Weight</th>
                <th>BMI</th>
                <th>Status</th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($beneficiaries)): ?>
            <tr><td colspan="11" style="text-align: center; padding: 30px; color: #9ca3af;">No beneficiary data found for this period</td></tr>
            <?php else: ?>
            <?php foreach ($beneficiaries as $b): 
                $beforeStatusClass = strtolower(str_replace(' ', '-', $b['before_status'] ?? ''));
                $afterStatusClass = strtolower(str_replace(' ', '-', $b['after_status'] ?? ''));
                
                $bmiChangeClass = 'change-neutral';
                $bmiChangeSymbol = '—';
                if ($b['bmi_change'] !== null) {
                    if ($b['bmi_change'] > 0) {
                        $bmiChangeClass = 'change-positive';
                        $bmiChangeSymbol = '+' . $b['bmi_change'];
                    } elseif ($b['bmi_change'] < 0) {
                        $bmiChangeClass = 'change-negative';
                        $bmiChangeSymbol = $b['bmi_change'];
                    } else {
                        $bmiChangeSymbol = '0';
                    }
                }
                
                $weightChangeSymbol = '—';
                if ($b['weight_change'] !== null) {
                    if ($b['weight_change'] > 0) {
                        $weightChangeSymbol = '+' . round($b['weight_change'], 2) . ' kg';
                    } elseif ($b['weight_change'] < 0) {
                        $weightChangeSymbol = round($b['weight_change'], 2) . ' kg';
                    } else {
                        $weightChangeSymbol = '0 kg';
                    }
                }
            ?>
            <tr>
                <td><?php echo htmlspecialchars($b['lrn']); ?></td>
                <td><?php echo htmlspecialchars($b['full_name']); ?></td>
                <td>Grade <?php echo htmlspecialchars($b['grade_level']); ?></td>
                <td><?php echo $b['before_weight'] ? $b['before_weight'] . ' kg' : '—'; ?></td>
                <td><?php echo $b['before_bmi'] ?? '—'; ?></td>
                <td><?php echo $b['before_status'] ? '<span class="status-badge status-' . $beforeStatusClass . '">' . htmlspecialchars($b['before_status']) . '</span>' : '—'; ?></td>
                <td><?php echo $b['after_weight'] ? $b['after_weight'] . ' kg' : '—'; ?></td>
                <td><?php echo $b['after_bmi'] ?? '—'; ?></td>
                <td><?php echo $b['after_status'] ? '<span class="status-badge status-' . $afterStatusClass . '">' . htmlspecialchars($b['after_status']) . '</span>' : '—'; ?></td>
                <td class="<?php echo $bmiChangeClass; ?>"><?php echo $bmiChangeSymbol; ?></td>
                <td class="<?php echo $bmiChangeClass; ?>"><?php echo $weightChangeSymbol; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div class="footer">
        <p>GROWTHetect - Feeding Program Management System</p>
        <p>This report was generated automatically by the system</p>
    </div>
</body>
</html>
    <?php
    return ob_get_clean();
}

// Only execute POST handler if this file is accessed directly (not included)
if ($isDirectAccess) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        ob_start();
        
        try {
            $programId = $_POST['program_id'] ?? '';
            $dateFrom = $_POST['date_from'] ?? '';
            $dateTo = $_POST['date_to'] ?? '';
            $title = $_POST['title'] ?? '';
            $description = $_POST['description'] ?? '';
            
            if (empty($programId) || empty($dateFrom) || empty($dateTo)) {
                ob_end_clean();
                echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
                exit;
            }
            
            $pdfPath = generateFeedingProgramReport($programId, $dateFrom, $dateTo, $title, $description);
            
            ob_end_clean();
            
            echo json_encode(['success' => true, 'pdf_path' => $pdfPath]);
        } catch (Exception $e) {
            ob_end_clean();
            error_log('Feeding Program Report Error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
