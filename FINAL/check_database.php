<?php
// Check database structure and add profile_picture column
require_once 'config/database.php';

echo "<h2>Database Structure Check</h2>";

try {
    // Test database connection
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Check current users table structure
    echo "<h3>Current users table columns:</h3>";
    $columns = $db->fetchAll("SHOW COLUMNS FROM users");
    
    if (empty($columns)) {
        echo "<p style='color: red;'>❌ No columns found. Table might not exist.</p>";
    } else {
        echo "<ul>";
        $hasProfilePicture = false;
        foreach ($columns as $column) {
            $highlight = ($column['Field'] === 'profile_picture') ? ' style="color: green; font-weight: bold;"' : '';
            if ($column['Field'] === 'profile_picture') {
                $hasProfilePicture = true;
            }
            echo "<li$highlight>" . htmlspecialchars($column['Field']) . " - " . htmlspecialchars($column['Type']) . "</li>";
        }
        echo "</ul>";
        
        if (!$hasProfilePicture) {
            echo "<h3>Adding profile_picture column...</h3>";
            try {
                $db->query("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL COMMENT 'Path to profile picture file'");
                echo "<p style='color: green;'>✅ Column 'profile_picture' added successfully!</p>";
                
                // Verify it was added
                $newColumns = $db->fetchAll("SHOW COLUMNS FROM users");
                echo "<h3>Updated users table columns:</h3>";
                echo "<ul>";
                foreach ($newColumns as $column) {
                    $highlight = ($column['Field'] === 'profile_picture') ? ' style="color: green; font-weight: bold;"' : '';
                    echo "<li$highlight>" . htmlspecialchars($column['Field']) . " - " . htmlspecialchars($column['Type']) . "</li>";
                }
                echo "</ul>";
                
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Error adding column: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        } else {
            echo "<p style='color: green;'>✅ Column 'profile_picture' already exists!</p>";
        }
    }
    
    // Test a simple query to make sure everything works
    echo "<h3>Testing database query...</h3>";
    $testUser = $db->fetchOne("SELECT id, first_name, last_name FROM users LIMIT 1");
    if ($testUser) {
        echo "<p style='color: green;'>✅ Database query test successful</p>";
        echo "<p>Sample user: " . htmlspecialchars($testUser['first_name'] . ' ' . $testUser['last_name']) . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No users found in database</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Error details: " . htmlspecialchars($e->getTraceAsString()) . "</p>";
}

echo "<hr>";
echo "<p><a href='profile.php'>← Back to Profile</a></p>";
?>
