<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../auth/auth_helper.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Record BMI measurement
    $student_id = sanitizeInput($_POST['student_id'] ?? '');
    $weight = sanitizeInput($_POST['weight'] ?? '');
    $height = sanitizeInput($_POST['height'] ?? '');
    $source = sanitizeInput($_POST['source'] ?? 'manual');
    
    $missing = validateRequiredFields($_POST, ['student_id', 'weight', 'height']);
    if (!empty($missing)) {
        sendJsonResponse(false, 'Missing required fields: ' . implode(', ', $missing));
    }
    
    // Get student age
    $stmt = $conn->prepare("SELECT age FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    
    if (!$student) {
        sendJsonResponse(false, 'Student not found');
    }
    
    $bmi = calculateBMI($weight, $height);
    $status = getBMIStatus($bmi);
    
    $stmt = $conn->prepare("INSERT INTO bmi_records (student_id, weight, height, bmi, bmi_status, measurement_source) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("idddss", $student_id, $weight, $height, $bmi, $status, $source);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'BMI recorded successfully',
            'bmi' => $bmi,
            'status' => $status,
            'record_id' => $stmt->insert_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
    }
    $stmt->close();
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get BMI records
    $student_id = $_GET['student_id'] ?? '';
    $date = $_GET['date'] ?? '';
    $search = $_GET['search'] ?? '';
    $gender = $_GET['gender'] ?? '';
    $grade = $_GET['grade'] ?? '';
    $status = $_GET['status'] ?? '';
    
    // If student_id is provided, get all records for that student (for view details)
    // Otherwise, get only the latest record per student (for data logs)
    if ($student_id) {
        // Get all records for a specific student
        $sql = "SELECT b.*, s.first_name, s.middle_name, s.last_name, s.lrn, s.age, s.gender, s.grade_level, s.section, s.parent_guardian, s.contact_number 
                FROM bmi_records b 
                JOIN students s ON b.student_id = s.id 
                WHERE b.student_id = ?";
        $params = [$student_id];
        $types = 'i';
        
        $sql .= " ORDER BY b.measured_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        // Get only the latest BMI record for each student
        $sql = "SELECT b1.*, s.first_name, s.middle_name, s.last_name, s.lrn, s.age, s.gender, s.grade_level, s.section, s.parent_guardian, s.contact_number 
                FROM bmi_records b1
                INNER JOIN (
                    SELECT student_id, MAX(measured_at) as max_date
                    FROM bmi_records
                    GROUP BY student_id
                ) b2 ON b1.student_id = b2.student_id AND b1.measured_at = b2.max_date
                JOIN students s ON b1.student_id = s.id 
                WHERE 1=1";
        $params = [];
        $types = '';
        
        if ($date) {
            $sql .= " AND DATE(b1.measured_at) = ?";
            $params[] = $date;
            $types .= 's';
        }
        
        if ($search) {
            $sql .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.lrn LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        if ($gender) {
            $sql .= " AND s.gender = ?";
            $params[] = $gender;
            $types .= 's';
        }
        
        if ($grade) {
            $sql .= " AND s.grade_level = ?";
            $params[] = $grade;
            $types .= 'i';
        }
        
        if ($status) {
            $sql .= " AND b1.bmi_status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        $sql .= " ORDER BY b1.measured_at DESC";
        
        if ($params) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
        }
    }
    
    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    
    echo json_encode(['success' => true, 'records' => $records]);
}

$conn->close();
?>
