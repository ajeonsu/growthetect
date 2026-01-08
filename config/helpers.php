<?php
/**
 * Common Helper Functions for GROWTHetect Application
 */

require_once __DIR__ . '/constants.php';

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate date format
 */
function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Calculate age from birthdate
 */
function calculateAge($birthdate) {
    $birth = new DateTime($birthdate);
    $today = new DateTime();
    $age = $today->diff($birth)->y;
    return $age;
}

/**
 * Calculate BMI
 */
function calculateBMI($weight, $height) {
    if ($height == 0) return 0;
    $heightInMeters = $height / 100;
    return round($weight / ($heightInMeters * $heightInMeters), 2);
}

/**
 * Get BMI Status based on value
 */
function getBMIStatus($bmi) {
    if ($bmi < 16) return 'Severely Wasted';
    if ($bmi < 18.5) return 'Wasted';
    if ($bmi < 25) return 'Normal';
    if ($bmi < 30) return 'Overweight';
    return 'Obese';
}

/**
 * Format date for display
 */
function formatDate($date, $format = DISPLAY_DATE_FORMAT) {
    if (empty($date)) return 'N/A';
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

/**
 * Format datetime for display
 */
function formatDateTime($datetime, $format = DISPLAY_DATETIME_FORMAT) {
    if (empty($datetime)) return 'N/A';
    $dateObj = new DateTime($datetime);
    return $dateObj->format($format);
}

/**
 * Send JSON response
 */
function sendJsonResponse($success, $message = '', $data = []) {
    header('Content-Type: application/json');
    $response = ['success' => $success, 'message' => $message];
    if (!empty($data)) {
        $response = array_merge($response, $data);
    }
    echo json_encode($response);
    exit;
}

/**
 * Validate required fields
 */
function validateRequiredFields($data, $requiredFields) {
    $missing = [];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            $missing[] = $field;
        }
    }
    return $missing;
}

/**
 * Log error to file
 */
function logError($message, $context = []) {
    $logFile = __DIR__ . '/../../logs/error.log';
    $logDir = dirname($logFile);
    
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = empty($context) ? '' : ' | Context: ' . json_encode($context);
    $logMessage = "[$timestamp] $message$contextStr\n";
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Check if user has permission
 */
function hasPermission($userRole, $allowedRoles) {
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    return in_array($userRole, $allowedRoles);
}

/**
 * Get current school year
 */
function getCurrentSchoolYear() {
    $currentMonth = date('n');
    $currentYear = date('Y');
    
    // School year starts in June (month 6)
    if ($currentMonth >= 6) {
        return $currentYear . '-' . ($currentYear + 1);
    } else {
        return ($currentYear - 1) . '-' . $currentYear;
    }
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

/**
 * Validate LRN format (12 digits)
 */
function isValidLRN($lrn) {
    return preg_match('/^\d{12}$/', $lrn);
}

/**
 * Validate Philippine mobile number
 */
function isValidPhilippineMobile($number) {
    // Format: 09XXXXXXXXX or +639XXXXXXXXX
    return preg_match('/^(09|\+639)\d{9}$/', $number);
}

/**
 * Get BMI category color
 */
function getBMIColor($status) {
    $colors = [
        'Severely Underweight' => 'red',
        'Underweight' => 'yellow',
        'Normal' => 'green',
        'Overweight' => 'orange',
        'Obese' => 'red'
    ];
    return $colors[$status] ?? 'gray';
}

/**
 * Paginate array
 */
function paginateArray($array, $page = 1, $perPage = RECORDS_PER_PAGE) {
    $offset = ($page - 1) * $perPage;
    return array_slice($array, $offset, $perPage);
}

/**
 * Get pagination info
 */
function getPaginationInfo($total, $page = 1, $perPage = RECORDS_PER_PAGE) {
    $totalPages = ceil($total / $perPage);
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'has_prev' => $page > 1,
        'has_next' => $page < $totalPages
    ];
}
?>
