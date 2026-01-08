<?php
require_once '../auth/auth_helper.php';
require_once '../../config/database.php';

header('Content-Type: application/json');

// Allow both nutritionist and principal to update profile
requireAuth();

$user = getCurrentUser();
$userId = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Accept both JSON and form data
    $data = $_POST;
    
    $firstName = trim($data['first_name'] ?? '');
    $middleName = trim($data['middle_name'] ?? '');
    $lastName = trim($data['last_name'] ?? '');
    $email = trim($data['email'] ?? '');
    
    // Validate required fields
    if (empty($firstName)) {
        echo json_encode(['success' => false, 'message' => 'First name is required']);
        exit;
    }
    
    if (empty($lastName)) {
        echo json_encode(['success' => false, 'message' => 'Last name is required']);
        exit;
    }
    
    if (empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Email is required']);
        exit;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    $conn = getDBConnection();
    
    // Check if email is already taken by another user
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->bind_param("si", $email, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email is already in use by another user']);
        $stmt->close();
        $conn->close();
        exit;
    }
    $stmt->close();
    
    // Update user profile
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, email = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $firstName, $middleName, $lastName, $email, $userId);
    
    if ($stmt->execute()) {
        // Update session with new values
        $_SESSION['user_email'] = $email;
        
        echo json_encode([
            'success' => true, 
            'message' => 'Profile updated successfully',
            'data' => [
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'email' => $email
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update profile: ' . $conn->error]);
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
