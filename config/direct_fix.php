<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

$conn = getDBConnection();

echo "Direct update of empty BMI status records...\n\n";

// Update record 3
$newStatus3 = getBMIStatus(7.93);
$stmt = $conn->prepare("UPDATE bmi_records SET bmi_status = ? WHERE id = 3");
$stmt->bind_param("s", $newStatus3);
$result3 = $stmt->execute();
echo "Record 3 (BMI 7.93): Status = '$newStatus3', Update result: " . ($result3 ? "SUCCESS" : "FAILED: " . $stmt->error) . "\n";
$stmt->close();

// Update record 5
$newStatus5 = getBMIStatus(14.34);
$stmt = $conn->prepare("UPDATE bmi_records SET bmi_status = ? WHERE id = 5");
$stmt->bind_param("s", $newStatus5);
$result5 = $stmt->execute();
echo "Record 5 (BMI 14.34): Status = '$newStatus5', Update result: " . ($result5 ? "SUCCESS" : "FAILED: " . $stmt->error) . "\n";
$stmt->close();

echo "\n--- Verification ---\n";
$result = $conn->query("SELECT id, bmi, bmi_status FROM bmi_records WHERE id IN (3, 5)");
while ($row = $result->fetch_assoc()) {
    echo "ID {$row['id']}: BMI {$row['bmi']} -> Status: '{$row['bmi_status']}'\n";
}

$conn->close();
?>
