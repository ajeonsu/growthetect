<?php
require_once __DIR__ . '/database.php';

$conn = getDBConnection();

echo "Adding specialization column to users table...\n";

// Add specialization column if it doesn't exist
$sql = "ALTER TABLE users ADD COLUMN IF NOT EXISTS specialization VARCHAR(100)";

if ($conn->query($sql) === TRUE) {
    echo "Success: specialization column added or already exists.\n";
} else {
    echo "Error: " . $conn->error . "\n";
}

// Verify the column was added
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'specialization'");
if ($result->num_rows > 0) {
    echo "Verified: specialization column exists in users table.\n";
} else {
    echo "Warning: specialization column not found after migration.\n";
}

$conn->close();
echo "\nMigration complete!\n";
?>
