<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/auth_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required']);
    exit;
}

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
    exit;
}

// Build full name from existing name field
$full_name = $user['name'] ?? '';

// Set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $full_name;
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];

// Determine redirect URL based on role
$redirect = ($user['role'] === 'nutritionist') ? '/1/capstone/src/nutritionist_overview.php' : '/1/capstone/src/Admin_dashboard.php';

echo json_encode([
    'success' => true,
    'message' => 'Login successful',
    'redirect' => $redirect,
    'user' => [
        'id' => $user['id'],
        'name' => $full_name,
        'email' => $user['email'],
        'role' => $user['role']
    ]
]);

$stmt->close();
$conn->close();
?>
