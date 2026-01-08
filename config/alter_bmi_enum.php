<?php
/**
 * Alter bmi_records table to update ENUM values for bmi_status
 * This updates the database schema to use new terminology
 */

require_once __DIR__ . '/database.php';

$conn = getDBConnection();

echo "Altering bmi_records table to update BMI status ENUM values...\n\n";

// First, update any existing data to use new values
echo "Step 1: Updating existing records...\n";

$updates = [
    ['Severely Underweight', 'Normal'], // Temporarily change to valid value
    ['Underweight', 'Overweight'] // Temporarily change to valid value
];

$sql1 = "UPDATE bmi_records SET bmi_status = 'Normal' WHERE bmi_status = 'Severely Underweight'";
$result1 = $conn->query($sql1);
echo "  - Moved 'Severely Underweight' to 'Normal': " . $conn->affected_rows . " records\n";

$sql2 = "UPDATE bmi_records SET bmi_status = 'Overweight' WHERE bmi_status = 'Underweight'";
$result2 = $conn->query($sql2);
echo "  - Moved 'Underweight' to 'Overweight': " . $conn->affected_rows . " records\n";

// Step 2: Alter the ENUM definition
echo "\nStep 2: Altering table structure...\n";
$alterSql = "ALTER TABLE bmi_records 
             MODIFY COLUMN bmi_status ENUM('Severely Wasted', 'Wasted', 'Normal', 'Overweight', 'Obese') NOT NULL";

if ($conn->query($alterSql)) {
    echo "  ✓ Table structure updated successfully\n";
} else {
    echo "  ✗ Error altering table: " . $conn->error . "\n";
    exit(1);
}

// Step 3: Update the temporary values back to correct new values
echo "\nStep 3: Restoring records with correct new values...\n";

require_once __DIR__ . '/helpers.php';

$result = $conn->query("SELECT id, bmi FROM bmi_records WHERE bmi_status IN ('Normal', 'Overweight')");
$updated = 0;

while ($row = $result->fetch_assoc()) {
    $correctStatus = getBMIStatus($row['bmi']);
    $stmt = $conn->prepare("UPDATE bmi_records SET bmi_status = ? WHERE id = ?");
    $stmt->bind_param("si", $correctStatus, $row['id']);
    $stmt->execute();
    $updated++;
    $stmt->close();
}

echo "  ✓ Recalculated status for $updated records\n";

// Verify the changes
echo "\n--- Final BMI Status Distribution ---\n";
$result = $conn->query("SELECT bmi_status, COUNT(*) as count FROM bmi_records GROUP BY bmi_status ORDER BY count DESC");
while ($row = $result->fetch_assoc()) {
    echo sprintf("%-20s : %d records\n", $row['bmi_status'], $row['count']);
}

echo "\n✓ Migration completed successfully!\n";
echo "The table now accepts: Severely Wasted, Wasted, Normal, Overweight, Obese\n";

$conn->close();
?>
