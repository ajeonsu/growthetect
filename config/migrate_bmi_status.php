<?php
/**
 * Migration script to update BMI status terminology
 * Changes:
 * - 'Severely Underweight' -> 'Severely Wasted'
 * - 'Underweight' -> 'Wasted'
 */

require_once __DIR__ . '/database.php';

$conn = getDBConnection();

echo "Starting BMI status migration...\n\n";

// Update 'Severely Underweight' to 'Severely Wasted'
$sql1 = "UPDATE bmi_records SET bmi_status = 'Severely Wasted' WHERE bmi_status = 'Severely Underweight'";
if ($conn->query($sql1)) {
    $count1 = $conn->affected_rows;
    echo "✓ Updated $count1 records from 'Severely Underweight' to 'Severely Wasted'\n";
} else {
    echo "✗ Error updating 'Severely Underweight': " . $conn->error . "\n";
}

// Update 'Underweight' to 'Wasted'
$sql2 = "UPDATE bmi_records SET bmi_status = 'Wasted' WHERE bmi_status = 'Underweight'";
if ($conn->query($sql2)) {
    $count2 = $conn->affected_rows;
    echo "✓ Updated $count2 records from 'Underweight' to 'Wasted'\n";
} else {
    echo "✗ Error updating 'Underweight': " . $conn->error . "\n";
}

// Show current status distribution
echo "\n--- Current BMI Status Distribution ---\n";
$result = $conn->query("SELECT bmi_status, COUNT(*) as count FROM bmi_records GROUP BY bmi_status ORDER BY count DESC");
while ($row = $result->fetch_assoc()) {
    echo sprintf("%-20s : %d records\n", $row['bmi_status'], $row['count']);
}

echo "\n✓ Migration completed successfully!\n";

$conn->close();
?>
