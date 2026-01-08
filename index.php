<?php
/**
 * GROWTHetect - Main Entry Point
 * Redirects to login page
 */
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'nutritionist') {
        header('Location: src/nutritionist_dashboard.php');
    } elseif ($role === 'administrator') {
        header('Location: src/Admin_dashboard.php');
    } else {
        header('Location: src/login.php');
    }
} else {
    header('Location: src/login.php');
}
exit;
?>
