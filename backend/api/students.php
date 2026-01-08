<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../auth/auth_helper.php';

requireRole('nutritionist');

header('Content-Type: application/json');

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create new student
    $data = array_map('sanitizeInput', $_POST);
    $lrn = $data['lrn'] ?? '';
    $first_name = $data['first_name'] ?? '';
    $middle_name = $data['middle_name'] ?? '';
    $last_name = $data['last_name'] ?? '';
    $birthdate = $data['birthdate'] ?? '';
    $age = $data['age'] ?? '';
    $gender = $data['gender'] ?? '';
    $grade_level = $data['grade_level'] ?? '';
    $section = $data['section'] ?? '';
    $address = $data['address'] ?? '';
    $parent_guardian = $data['parent_guardian'] ?? '';
    $contact_number = $data['contact_number'] ?? '';
    
    // Validate required fields
    $missing = validateRequiredFields($data, ['lrn', 'first_name', 'birthdate', 'gender', 'grade_level']);
    if (!empty($missing)) {
        sendJsonResponse(false, 'Missing required fields: ' . implode(', ', $missing));
    }
    
    $stmt = $conn->prepare("INSERT INTO students (lrn, first_name, middle_name, last_name, birthdate, age, gender, grade_level, section, address, parent_guardian, contact_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssissssss", $lrn, $first_name, $middle_name, $last_name, $birthdate, $age, $gender, $grade_level, $section, $address, $parent_guardian, $contact_number);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Student registered successfully', 'student_id' => $stmt->insert_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
    }
    $stmt->close();
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get students list
    $search = $_GET['search'] ?? '';
    $grade = $_GET['grade'] ?? '';
    $gender = $_GET['gender'] ?? '';
    
    $sql = "SELECT * FROM students WHERE 1=1";
    $params = [];
    $types = '';
    
    if ($search) {
        $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR lrn LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $types .= 'sss';
    }
    
    if ($grade) {
        $sql .= " AND grade_level = ?";
        $params[] = $grade;
        $types .= 'i';
    }
    
    if ($gender) {
        $sql .= " AND gender = ?";
        $params[] = $gender;
        $types .= 's';
    }
    
    $sql .= " ORDER BY last_name, first_name";
    
    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    
    echo json_encode(['success' => true, 'students' => $students]);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Update student
    parse_str(file_get_contents("php://input"), $_PUT);
    
    $id = $_PUT['id'] ?? '';
    $lrn = $_PUT['lrn'] ?? '';
    $first_name = $_PUT['first_name'] ?? '';
    $middle_name = $_PUT['middle_name'] ?? '';
    $last_name = $_PUT['last_name'] ?? '';
    $birthdate = $_PUT['birthdate'] ?? '';
    $age = $_PUT['age'] ?? '';
    $gender = $_PUT['gender'] ?? '';
    $grade_level = $_PUT['grade_level'] ?? '';
    $section = $_PUT['section'] ?? '';
    $address = $_PUT['address'] ?? '';
    $parent_guardian = $_PUT['parent_guardian'] ?? '';
    $contact_number = $_PUT['contact_number'] ?? '';
    
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Student ID is required']);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE students SET lrn = ?, first_name = ?, middle_name = ?, last_name = ?, birthdate = ?, age = ?, gender = ?, grade_level = ?, section = ?, address = ?, parent_guardian = ?, contact_number = ? WHERE id = ?");
    $stmt->bind_param("sssssissssssi", $lrn, $first_name, $middle_name, $last_name, $birthdate, $age, $gender, $grade_level, $section, $address, $parent_guardian, $contact_number, $id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Student updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
    }
    $stmt->close();
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // Delete student
    $id = $_GET['id'] ?? '';
    
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Student ID is required']);
        exit;
    }
    
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
    }
    $stmt->close();
}

$conn->close();
?>
