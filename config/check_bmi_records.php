<?php
require_once __DIR__ . '/database.php';

$conn = getDBConnection();

echo "All BMI Records:\n";
echo str_repeat("-", 80) . "\n";
printf("%-5s | %-10s | %-20s | %-15s\n", "ID", "BMI", "Status", "Measured At");
echo str_repeat("-", 80) . "\n";

$result = $conn->query("SELECT id, bmi, bmi_status, measured_at FROM bmi_records ORDER BY id");
while ($row = $result->fetch_assoc()) {
    printf("%-5s | %-10s | %-20s | %-15s\n", 
        $row['id'], 
        $row['bmi'], 
        "'{$row['bmi_status']}'",
        substr($row['measured_at'], 0, 10)
    );
}

$conn->close();
?>
