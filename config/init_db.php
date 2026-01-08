<?php
require_once 'database.php';

$conn = initializeDatabase();

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('nutritionist', 'principal') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    specialization VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// Add phone, address, and specialization columns if they don't exist (for existing databases)
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20)");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS address TEXT");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS specialization VARCHAR(100)");

// Create students table
$sql = "CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lrn VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    birthdate DATE NOT NULL,
    age INT NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    grade_level INT NOT NULL,
    section VARCHAR(50),
    address TEXT,
    parent_guardian VARCHAR(100),
    contact_number VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lrn (lrn),
    INDEX idx_grade (grade_level)
)";
$conn->query($sql);

// Create bmi_records table
$sql = "CREATE TABLE IF NOT EXISTS bmi_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    weight DECIMAL(5,2) NOT NULL,
    height DECIMAL(5,2) NOT NULL,
    bmi DECIMAL(4,2) NOT NULL,
    bmi_status ENUM('Severely Wasted', 'Wasted', 'Normal', 'Overweight', 'Obese') NOT NULL,
    measurement_source ENUM('manual', 'iot') DEFAULT 'manual',
    measured_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student (student_id),
    INDEX idx_date (measured_at)
)";
$conn->query($sql);

// Create feeding_programs table
$sql = "CREATE TABLE IF NOT EXISTS feeding_programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
)";
$conn->query($sql);

// Create feeding_program_beneficiaries table
$sql = "CREATE TABLE IF NOT EXISTS feeding_program_beneficiaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    feeding_program_id INT NOT NULL,
    student_id INT NOT NULL,
    enrollment_date DATE NOT NULL,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    FOREIGN KEY (feeding_program_id) REFERENCES feeding_programs(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (feeding_program_id, student_id)
)";
$conn->query($sql);

// Create feeding_program_attendance table
$sql = "CREATE TABLE IF NOT EXISTS feeding_program_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    beneficiary_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    present BOOLEAN DEFAULT TRUE,
    notes TEXT,
    recorded_by INT NOT NULL,
    FOREIGN KEY (beneficiary_id) REFERENCES feeding_program_beneficiaries(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id),
    UNIQUE KEY unique_attendance (beneficiary_id, attendance_date)
)";
$conn->query($sql);

// Create reports table
$sql = "CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    report_type VARCHAR(50),
    description TEXT,
    data JSON,
    pdf_file VARCHAR(255),
    status ENUM('draft', 'pending', 'approved', 'rejected') DEFAULT 'draft',
    generated_by INT NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    review_notes TEXT,
    FOREIGN KEY (generated_by) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
)";
$conn->query($sql);

// Create iot_sensors table
$sql = "CREATE TABLE IF NOT EXISTS iot_sensors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_id VARCHAR(50) UNIQUE NOT NULL,
    sensor_type ENUM('load_cell', 'ultrasonic', 'combined') NOT NULL,
    location VARCHAR(100),
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    api_key VARCHAR(64) UNIQUE NOT NULL,
    last_reading_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// Create iot_sensor_logs table
$sql = "CREATE TABLE IF NOT EXISTS iot_sensor_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sensor_id INT NOT NULL,
    weight_reading DECIMAL(5,2),
    height_reading DECIMAL(5,2),
    student_id INT,
    status ENUM('success', 'error', 'pending') DEFAULT 'pending',
    error_message TEXT,
    raw_data JSON,
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sensor_id) REFERENCES iot_sensors(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL
)";
$conn->query($sql);

// Insert default users (nutritionist and principal)
$nutritionist_password = password_hash('password', PASSWORD_DEFAULT);
$principal_password = password_hash('password', PASSWORD_DEFAULT);

$sql = "INSERT IGNORE INTO users (name, email, password, role) VALUES 
    ('Nutritionist', 'nutritionist@growthetect.com', '$nutritionist_password', 'nutritionist'),
    ('Principal', 'principal@growthetect.com', '$principal_password', 'principal')";
$conn->query($sql);

echo "Database initialized successfully!<br>";
echo "Default users created:<br>";
echo "Nutritionist: nutritionist@growthetect.com / password<br>";
echo "Principal: principal@growthetect.com / password<br>";

$conn->close();
?>
