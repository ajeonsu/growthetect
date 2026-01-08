<?php
/**
 * Fix records with empty BMI status by recalculating from BMI value
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

$conn = getDBConnection();
$conn->autocommit(FALSE); // Start transaction

echo "Fixing records with empty BMI status...\n\n";

// Get records with empty status
$result = $conn->query("SELECT id, bmi, bmi_status FROM bmi_records WHERE bmi_status = '' OR bmi_status IS NULL");

$updated = 0;
while ($row = $result->fetch_assoc()) {
    $newStatus = getBMIStatus($row['bmi']);
    
    $stmt = $conn->prepare("UPDATE bmi_records SET bmi_status = ? WHERE id = ?");
    $stmt->bind_param("si", $newStatus, $row['id']);
    
    if ($stmt->execute()) {
        echo "✓ Updated record ID {$row['id']}: BMI {$row['bmi']} -> Status: {$newStatus}\n";
        $updated++;
    }
    $stmt->close();
}

$conn->commit(); // Commit transaction
$conn->autocommit(TRUE); // Reset autocommit

echo "\n✓ Fixed $updated records\n";

// Show current status distribution
echo "\n--- Current BMI Status Distribution ---\n";
$result = $conn->query("SELECT bmi_status, COUNT(*) as count FROM bmi_records GROUP BY bmi_status ORDER BY count DESC");
while ($row = $result->fetch_assoc()) {
    echo sprintf("%-20s : %d records\n", $row['bmi_status'] ?: '(empty)', $row['count']);
}

$conn->close();
?>
