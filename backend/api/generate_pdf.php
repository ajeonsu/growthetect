<?php
// Start output buffering to catch any stray output
ob_start();

// Set headers first before any output
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(0);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

requireAuth();

// Clear any buffered output from includes
ob_clean();

function generateMonthlyBMIPDF($month, $reportTitle, $description) {
    try {
        $conn = getDBConnection();
    } catch (Exception $e) {
        throw new Exception('Database connection failed: ' . $e->getMessage());
    }
    
    // Parse the month (format: YYYY-MM)
    $year = substr($month, 0, 4);
    $monthNum = substr($month, 5, 2);
    $monthName = date('F Y', strtotime($month . '-01'));
    
    // Get BMI records for the selected month (latest record per student only)
    $startDate = $month . '-01';
    $endDate = date('Y-m-t', strtotime($startDate)); // Last day of month
    
    $sql = "SELECT 
                s.lrn,
                CONCAT(s.first_name, ' ', COALESCE(s.middle_name, ''), ' ', s.last_name) as full_name,
                s.gender,
                s.age,
                s.grade_level,
                b1.weight,
                b1.height,
                b1.bmi,
                b1.bmi_status,
                DATE(b1.measured_at) as measurement_date
            FROM bmi_records b1
            INNER JOIN (
                SELECT student_id, MAX(measured_at) as max_date
                FROM bmi_records
                WHERE DATE(measured_at) BETWEEN ? AND ?
                GROUP BY student_id
            ) b2 ON b1.student_id = b2.student_id AND b1.measured_at = b2.max_date
            JOIN students s ON b1.student_id = s.id
            ORDER BY s.grade_level, s.last_name, s.first_name";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $records = [];
    $statusCounts = [
        'Severely Wasted' => 0,
        'Wasted' => 0,
        'Normal' => 0,
        'Overweight' => 0,
        'Obese' => 0
    ];
    
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
        $statusCounts[$row['bmi_status']]++;
    }
    
    $stmt->close();
    
    // Generate HTML for PDF
    $html = generatePDFHTML($reportTitle, $description, $monthName, $records, $statusCounts);
    
    // Save HTML as PDF-ready file
    $filename = 'report_' . time() . '_' . uniqid() . '.html';
    $uploadDir = __DIR__ . '/../../uploads/reports/';
    
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            throw new Exception('Failed to create uploads directory');
        }
    }
    
    $filepath = $uploadDir . $filename;
    
    if (file_put_contents($filepath, $html) === false) {
        throw new Exception('Failed to write PDF file');
    }
    
    $conn->close();
    
    return '1/capstone/uploads/reports/' . $filename;
}

function generatePDFHTML($title, $description, $monthName, $records, $statusCounts) {
    $totalStudents = count($records);
    
    $html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($title) . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #2563eb;
            margin: 10px 0;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .summary {
            background: #f3f4f6;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .summary h2 {
            margin-top: 0;
            color: #1f2937;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        .stat-box {
            background: white;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            border-left: 4px solid #2563eb;
        }
        .stat-box.underweight { border-left-color: #fbbf24; }
        .stat-box.normal { border-left-color: #10b981; }
        .stat-box.overweight { border-left-color: #f59e0b; }
        .stat-box.obese { border-left-color: #ef4444; }
        .stat-box.severely { border-left-color: #dc2626; }
        .stat-label {
            font-size: 12px;
            color: #6b7280;
            font-weight: bold;
            text-transform: uppercase;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #1f2937;
            margin-top: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: #2563eb;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-size: 12px;
        }
        td {
            padding: 10px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
        }
        tr:hover {
            background: #f9fafb;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            display: inline-block;
        }
        .status-severely { background: #fecaca; color: #991b1b; }
        .status-underweight { background: #fef3c7; color: #92400e; }
        .status-normal { background: #d1fae5; color: #065f46; }
        .status-overweight { background: #fed7aa; color: #9a3412; }
        .status-obese { background: #fecaca; color: #991b1b; }
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>GROWTHetect</h1>
        <h2>' . htmlspecialchars($title) . '</h2>
        <p><strong>Report Period:</strong> ' . htmlspecialchars($monthName) . '</p>
        <p><strong>Generated:</strong> ' . date('F d, Y h:i A') . '</p>
    </div>
    
    ' . ($description ? '<p style="margin-bottom: 20px;"><strong>Description:</strong> ' . htmlspecialchars($description) . '</p>' : '') . '
    
    <div class="summary">
        <h2>BMI Status Summary</h2>
        <p><strong>Total Students Measured:</strong> ' . $totalStudents . '</p>
        
        <div class="stats-grid">
            <div class="stat-box severely">
                <div class="stat-label">Severely Wasted</div>
                <div class="stat-value">' . $statusCounts['Severely Wasted'] . '</div>
            </div>
            <div class="stat-box underweight">
                <div class="stat-label">Underweight</div>
                <div class="stat-value">' . $statusCounts['Underweight'] . '</div>
            </div>
            <div class="stat-box normal">
                <div class="stat-label">Normal</div>
                <div class="stat-value">' . $statusCounts['Normal'] . '</div>
            </div>
            <div class="stat-box overweight">
                <div class="stat-label">Overweight</div>
                <div class="stat-value">' . $statusCounts['Overweight'] . '</div>
            </div>
            <div class="stat-box obese">
                <div class="stat-label">Obese</div>
                <div class="stat-value">' . $statusCounts['Obese'] . '</div>
            </div>
        </div>
    </div>
    
    <h3>Detailed Student BMI Records</h3>
    <table>
        <thead>
            <tr>
                <th>LRN</th>
                <th>Student Name</th>
                <th>Gender</th>
                <th>Age</th>
                <th>Grade</th>
                <th>Weight (kg)</th>
                <th>Height (cm)</th>
                <th>BMI</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>';
    
    if (empty($records)) {
        $html .= '<tr><td colspan="10" style="text-align: center; padding: 30px; color: #9ca3af;">No BMI records found for this period</td></tr>';
    } else {
        foreach ($records as $record) {
            $statusClass = strtolower(str_replace(' ', '-', $record['bmi_status']));
            $html .= '<tr>
                <td>' . htmlspecialchars($record['lrn']) . '</td>
                <td>' . htmlspecialchars($record['full_name']) . '</td>
                <td>' . htmlspecialchars($record['gender']) . '</td>
                <td>' . htmlspecialchars($record['age']) . '</td>
                <td>' . htmlspecialchars($record['grade_level']) . '</td>
                <td>' . htmlspecialchars($record['weight']) . '</td>
                <td>' . htmlspecialchars($record['height']) . '</td>
                <td>' . htmlspecialchars($record['bmi']) . '</td>
                <td><span class="status-badge status-' . $statusClass . '">' . htmlspecialchars($record['bmi_status']) . '</span></td>
                <td>' . date('M d, Y', strtotime($record['measurement_date'])) . '</td>
            </tr>';
        }
    }
    
    $html .= '
        </tbody>
    </table>
    
    <div class="footer">
        <p>GROWTHetect - BMI Tracking System</p>
        <p>This report was generated automatically by the system</p>
    </div>
</body>
</html>';
    
    return $html;
}

// Handle AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start(); // Start another buffer for error catching
    
    try {
        $month = $_POST['report_month'] ?? '';
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        
        if (empty($month)) {
            ob_end_clean();
            echo json_encode(['success' => false, 'message' => 'Month is required']);
            exit;
        }
        
        $pdfPath = generateMonthlyBMIPDF($month, $title, $description);
        
        ob_end_clean(); // Clear any error output
        
        if ($pdfPath) {
            echo json_encode(['success' => true, 'pdf_path' => $pdfPath]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to generate PDF file']);
        }
    } catch (Exception $e) {
        ob_end_clean();
        error_log('PDF Generation Error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    } catch (Error $e) {
        ob_end_clean();
        error_log('PDF Generation Error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

ob_end_clean();
echo json_encode(['success' => false, 'message' => 'Invalid request method']);
?>
