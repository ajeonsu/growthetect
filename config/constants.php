<?php
// Application Constants
define('APP_NAME', 'GROWTHetect');
define('APP_VERSION', '1.0.0');

// Base URLs
define('BASE_URL', '/capstone');
define('API_URL', BASE_URL . '/backend/api');
define('AUTH_URL', BASE_URL . '/backend/auth');
define('UPLOADS_PATH', BASE_URL . '/uploads');

// Date and Time
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'F d, Y');
define('DISPLAY_DATETIME_FORMAT', 'F d, Y g:i A');

// Pagination
define('RECORDS_PER_PAGE', 50);

// BMI Status Categories
define('BMI_CATEGORIES', [
    'Severely Wasted' => ['min' => 0, 'max' => 16, 'color' => 'red'],
    'Wasted' => ['min' => 16, 'max' => 18.5, 'color' => 'yellow'],
    'Normal' => ['min' => 18.5, 'max' => 25, 'color' => 'green'],
    'Overweight' => ['min' => 25, 'max' => 30, 'color' => 'orange'],
    'Obese' => ['min' => 30, 'max' => 100, 'color' => 'red']
]);

// Grade Levels
define('GRADE_LEVELS', [1, 2, 3, 4, 5, 6]);

// Roles
define('ROLE_NUTRITIONIST', 'nutritionist');
define('ROLE_ADMINISTRATOR', 'administrator');

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
?>
