<?php
require_once __DIR__ . '/database.php';

$conn = getDBConnection();

echo "Adding phone and address columns to users table...\n";

// Add phone column
$sql1 = "ALTER TABLE users ADD COLUMN phone VARCHAR(20)";
if ($conn->query($sql1) === TRUE) {
    echo "Success: phone column added.\n";
} else {
    echo "Info: " . $conn->error . "\n";
}

// Add address column
$sql2 = "ALTER TABLE users ADD COLUMN address TEXT";
if ($conn->query($sql2) === TRUE) {
    echo "Success: address column added.\n";
} else {
    echo "Info: " . $conn->error . "\n";
}

// Verify the columns were added
$result = $conn->query("DESCRIBE users");
echo "\nCurrent users table structure:\n";
while ($row = $result->fetch_assoc()) {
    echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
}

$conn->close();
echo "\nMigration complete!\n";
?>
