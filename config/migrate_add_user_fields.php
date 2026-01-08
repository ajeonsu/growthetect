<?php
require_once 'database.php';

$conn = getDBConnection();

// Check if phone column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER role");
    echo "Added 'phone' column to users table.<br>";
} else {
    echo "'phone' column already exists.<br>";
}

// Check if address column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'address'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN address TEXT AFTER phone");
    echo "Added 'address' column to users table.<br>";
} else {
    echo "'address' column already exists.<br>";
}

echo "<br>Migration completed successfully!";

$conn->close();
?>
