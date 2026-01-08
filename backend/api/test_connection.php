<?php
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

try {
    requireAuth();
    
    $conn = getDBConnection();
    
    echo json_encode([
        'success' => true,
        'message' => 'Connection successful',
        'user' => $_SESSION['user_name'] ?? 'Unknown'
    ]);
    
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
