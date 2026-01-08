<?php
require_once '../auth/auth_helper.php';
require_once '../../config/database.php';

header('Content-Type: application/json');

// Allow both nutritionist and principal to change password
requireAuth();

$user = getCurrentUser();
$userId = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Accept form data
    $data = $_POST;
    
    $currentPassword = trim($data['current_password'] ?? '');
    $newPassword = trim($data['new_password'] ?? '');
    
    // Validate required fields
    if (empty($currentPassword)) {
        echo json_encode(['success' => false, 'message' => 'Current password is required']);
        exit;
    }
    
    if (empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'New password is required']);
        exit;
    }
    
    // Validate new password length
    if (strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long']);
        exit;
    }
    
    $conn = getDBConnection();
    
    // Get current password hash from database
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        $stmt->close();
        $conn->close();
        exit;
    }
    
    $row = $result->fetch_assoc();
    $stmt->close();
    
    // Verify current password
    if (!password_verify($currentPassword, $row['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        $conn->close();
        exit;
    }
    
    // Hash new password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update password
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashedPassword, $userId);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Password changed successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to change password: ' . $conn->error]);
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
