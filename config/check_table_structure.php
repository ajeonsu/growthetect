<?php
require_once __DIR__ . '/database.php';

$conn = getDBConnection();

echo "Checking bmi_records table structure:\n\n";

$result = $conn->query("SHOW CREATE TABLE bmi_records");
$row = $result->fetch_assoc();
echo $row['Create Table'];

$conn->close();
?>
