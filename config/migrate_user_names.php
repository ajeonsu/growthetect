<?php
/**
 * Migration to update users table structure
 * - Split name field into first_name, middle_name, last_name
 * - Add 'administrator' to role enum
 */

require_once 'database.php';

$conn = getDBConnection();

echo "<h3>Starting Users Table Migration</h3>";

// Step 1: Add new columns if they don't exist
echo "<br><strong>Step 1: Adding new name columns...</strong><br>";

$columns_to_add = [
    ['name' => 'first_name', 'type' => 'VARCHAR(50)', 'after' => 'id'],
    ['name' => 'middle_name', 'type' => 'VARCHAR(50)', 'after' => 'first_name'],
    ['name' => 'last_name', 'type' => 'VARCHAR(50)', 'after' => 'middle_name']
];

foreach ($columns_to_add as $column) {
    // Check if column exists
    $check_sql = "SHOW COLUMNS FROM users LIKE '{$column['name']}'";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows == 0) {
        $add_sql = "ALTER TABLE users ADD COLUMN {$column['name']} {$column['type']} NULL AFTER {$column['after']}";
        if ($conn->query($add_sql)) {
            echo "✓ Added column '{$column['name']}'<br>";
        } else {
            echo "✗ Error adding column '{$column['name']}': " . $conn->error . "<br>";
        }
    } else {
        echo "• Column '{$column['name']}' already exists<br>";
    }
}

// Step 2: Migrate existing data from 'name' to new columns
echo "<br><strong>Step 2: Migrating existing name data...</strong><br>";

// Check if 'name' column exists
$check_name = "SHOW COLUMNS FROM users LIKE 'name'";
$result = $conn->query($check_name);

if ($result->num_rows > 0) {
    // Get all users with names
    $users_sql = "SELECT id, name FROM users WHERE name IS NOT NULL AND name != ''";
    $users_result = $conn->query($users_sql);
    
    if ($users_result->num_rows > 0) {
        while ($user = $users_result->fetch_assoc()) {
            // Split name into parts
            $name_parts = explode(' ', trim($user['name']));
            $first_name = $name_parts[0] ?? '';
            $last_name = end($name_parts);
            $middle_name = '';
            
            // If there are more than 2 parts, middle name is everything between first and last
            if (count($name_parts) > 2) {
                $middle_parts = array_slice($name_parts, 1, count($name_parts) - 2);
                $middle_name = implode(' ', $middle_parts);
            }
            
            // If only one name part, use it as first name
            if (count($name_parts) == 1) {
                $last_name = '';
            }
            
            // Update user record
            $update_sql = "UPDATE users SET first_name = ?, middle_name = ?, last_name = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("sssi", $first_name, $middle_name, $last_name, $user['id']);
            
            if ($stmt->execute()) {
                echo "✓ Migrated name for user ID {$user['id']}: {$user['name']} → {$first_name} {$middle_name} {$last_name}<br>";
            } else {
                echo "✗ Error migrating user ID {$user['id']}: " . $stmt->error . "<br>";
            }
        }
    } else {
        echo "• No existing user data to migrate<br>";
    }
} else {
    echo "• Old 'name' column doesn't exist (already migrated)<br>";
}

// Step 3: Make first_name and last_name NOT NULL after migration
echo "<br><strong>Step 3: Setting column constraints...</strong><br>";

// First, set empty values to a default if any exist
$conn->query("UPDATE users SET first_name = 'Unknown' WHERE first_name IS NULL OR first_name = ''");
$conn->query("UPDATE users SET last_name = 'Unknown' WHERE last_name IS NULL OR last_name = ''");

$alter_first = "ALTER TABLE users MODIFY COLUMN first_name VARCHAR(50) NOT NULL";
$alter_last = "ALTER TABLE users MODIFY COLUMN last_name VARCHAR(50) NOT NULL";

if ($conn->query($alter_first)) {
    echo "✓ Set first_name as NOT NULL<br>";
} else {
    echo "✗ Error setting first_name constraint: " . $conn->error . "<br>";
}

if ($conn->query($alter_last)) {
    echo "✓ Set last_name as NOT NULL<br>";
} else {
    echo "✗ Error setting last_name constraint: " . $conn->error . "<br>";
}

// Step 4: Update role enum to include 'administrator'
echo "<br><strong>Step 4: Updating role enum...</strong><br>";

$alter_role = "ALTER TABLE users MODIFY COLUMN role ENUM('nutritionist', 'principal', 'administrator') NOT NULL";
if ($conn->query($alter_role)) {
    echo "✓ Updated role enum to include 'administrator'<br>";
} else {
    echo "✗ Error updating role enum: " . $conn->error . "<br>";
}

// Step 5: Optionally drop old 'name' column (commented out for safety)
echo "<br><strong>Step 5: Removing old 'name' column...</strong><br>";
echo "<em>Note: The old 'name' column will be kept for backup. You can manually drop it later if needed.</em><br>";

// Uncomment the following lines to drop the old column after verifying the migration
/*
if ($result->num_rows > 0) {
    $drop_sql = "ALTER TABLE users DROP COLUMN name";
    if ($conn->query($drop_sql)) {
        echo "✓ Dropped old 'name' column<br>";
    } else {
        echo "✗ Error dropping 'name' column: " . $conn->error . "<br>";
    }
}
*/

echo "<br><h3>Migration Complete!</h3>";
echo "<p>The users table has been updated with separate name fields and the administrator role.</p>";

$conn->close();
?>
