<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: /1/capstone/src/login.php');
        exit;
    }
}

function requireRole($role) {
    if (!isLoggedIn()) {
        header('Location: /1/capstone/src/login.php');
        exit;
    }
    if ($_SESSION['user_role'] !== $role) {
        header('Location: /1/capstone/src/login.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role' => $_SESSION['user_role']
    ];
}