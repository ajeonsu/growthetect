<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// IoT sensor endpoint - receives data from Arduino/ESP32
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$device_id = $_POST['device_id'] ?? '';
$api_key = $_POST['api_key'] ?? '';
$weight = $_POST['weight'] ?? null;
$height = $_POST['height'] ?? null;
$student_id = $_POST['student_id'] ?? null;

if (!$device_id || !$api_key) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Device ID and API key required']);
    exit;
}

$conn = getDBConnection();

// Verify device
$stmt = $conn->prepare("SELECT id, status FROM iot_sensors WHERE device_id = ? AND api_key = ?");
$stmt->bind_param("ss", $device_id, $api_key);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid device credentials']);
    exit;
}

$sensor = $result->fetch_assoc();

if ($sensor['status'] !== 'active') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Device is not active']);
    exit;
}

$sensor_id = $sensor['id'];

// Log sensor data
$raw_data = json_encode($_POST);
$status = 'success';
$error_message = null;

$stmt = $conn->prepare("INSERT INTO iot_sensor_logs (sensor_id, weight_reading, height_reading, student_id, status, raw_data) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iddiss", $sensor_id, $weight, $height, $student_id, $status, $raw_data);
$stmt->execute();
$log_id = $stmt->insert_id;

// Update sensor last reading time
$stmt = $conn->prepare("UPDATE iot_sensors SET last_reading_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $sensor_id);
$stmt->execute();

// If both weight and height are provided, create BMI record
$bmi_record = null;
if ($weight && $height) {
    // Calculate BMI
    $heightInMeters = $height / 100;
    $bmi = round($weight / ($heightInMeters * $heightInMeters), 2);
    
    // Determine BMI status (simplified)
    if ($bmi < 16) $bmi_status = 'Severely Wasted';
    elseif ($bmi < 18.5) $bmi_status = 'Wasted';
    elseif ($bmi < 25) $bmi_status = 'Normal';
    elseif ($bmi < 30) $bmi_status = 'Overweight';
    else $bmi_status = 'Obese';
    
    if ($student_id) {
        // Create BMI record for specific student
        $stmt = $conn->prepare("INSERT INTO bmi_records (student_id, weight, height, bmi, bmi_status, measurement_source) VALUES (?, ?, ?, ?, ?, 'iot')");
        $stmt->bind_param("iddds", $student_id, $weight, $height, $bmi, $bmi_status);
        
        if ($stmt->execute()) {
            $bmi_record = [
                'id' => $stmt->insert_id,
                'bmi' => $bmi,
                'status' => $bmi_status
            ];
        }
    }
}

echo json_encode([
    'success' => true,
    'message' => 'Data received successfully',
    'log_id' => $log_id,
    'bmi_record' => $bmi_record
]);

$conn->close();
?>
