<?php
require_once 'config/database.php';

$conn = getDBConnection();
$result = $conn->query('DESCRIBE reports');

echo "Reports Table Structure:\n";
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Key'] . "\n";
}

// Also check if there are any reports
$result = $conn->query('SELECT id, title, report_type, status FROM reports LIMIT 5');
echo "\nSample Reports:\n";
while ($row = $result->fetch_assoc()) {
    print_r($row);
}
