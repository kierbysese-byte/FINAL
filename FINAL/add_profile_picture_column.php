<?php
// Script to add profile_picture column to users table
require_once 'config/database.php';

try {
    // Check if column already exists
    $result = $db->fetchOne("SHOW COLUMNS FROM users LIKE 'profile_picture'");
    
    if ($result) {
        echo "<h2 style='color: green;'>✅ Column 'profile_picture' already exists!</h2>";
    } else {
        // Add the column
        $db->query("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL COMMENT 'Path to profile picture file'");
        echo "<h2 style='color: green;'>✅ Column 'profile_picture' added successfully!</h2>";
    }
    
    // Verify the column was added
    $columns = $db->fetchAll("SHOW COLUMNS FROM users");
    echo "<h3>Current users table columns:</h3>";
    echo "<ul>";
    foreach ($columns as $column) {
        $highlight = ($column['Field'] === 'profile_picture') ? ' style="color: green; font-weight: bold;"' : '';
        echo "<li$highlight>" . htmlspecialchars($column['Field']) . " - " . htmlspecialchars($column['Type']) . "</li>";
    }
    echo "</ul>";
    
    echo "<p><a href='profile.php'>← Back to Profile</a></p>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h2>";
    echo "<p>Please check your database connection and try again.</p>";
}
?>
