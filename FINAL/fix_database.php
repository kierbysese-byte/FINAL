<?php
// Direct database fix for profile_picture column
echo "<h2>Database Fix for Profile Picture Column</h2>";

try {
    // Connect to MySQL without specifying database first
    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "<p style='color: green;'>✅ Connected to MySQL server</p>";
    
    // Check if database exists
    $databases = $pdo->query("SHOW DATABASES")->fetchAll();
    $dbExists = false;
    foreach ($databases as $db) {
        if ($db['Database'] === 'bookease_db') {
            $dbExists = true;
            break;
        }
    }
    
    if (!$dbExists) {
        echo "<p style='color: red;'>❌ Database 'bookease_db' does not exist!</p>";
        echo "<p>Creating database...</p>";
        $pdo->exec("CREATE DATABASE bookease_db");
        echo "<p style='color: green;'>✅ Database 'bookease_db' created</p>";
    } else {
        echo "<p style='color: green;'>✅ Database 'bookease_db' exists</p>";
    }
    
    // Use the database
    $pdo->exec("USE bookease_db");
    
    // Check if users table exists
    $tables = $pdo->query("SHOW TABLES")->fetchAll();
    $usersTableExists = false;
    foreach ($tables as $table) {
        if (in_array('users', $table)) {
            $usersTableExists = true;
            break;
        }
    }
    
    if (!$usersTableExists) {
        echo "<p style='color: red;'>❌ Users table does not exist!</p>";
        echo "<p>You need to run the database schema first. Please run install.php or import database/schema.sql</p>";
    } else {
        echo "<p style='color: green;'>✅ Users table exists</p>";
        
        // Check current columns
        $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll();
        echo "<h3>Current columns in users table:</h3>";
        echo "<ul>";
        $hasProfilePicture = false;
        foreach ($columns as $column) {
            if ($column['Field'] === 'profile_picture') {
                $hasProfilePicture = true;
            }
            echo "<li>" . htmlspecialchars($column['Field']) . " - " . htmlspecialchars($column['Type']) . "</li>";
        }
        echo "</ul>";
        
        if (!$hasProfilePicture) {
            echo "<h3>Adding profile_picture column...</h3>";
            try {
                $pdo->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL COMMENT 'Path to profile picture file'");
                echo "<p style='color: green;'>✅ Column 'profile_picture' added successfully!</p>";
                
                // Verify it was added
                $newColumns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll();
                echo "<h3>Updated columns:</h3>";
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
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><a href='profile.php'>← Back to Profile</a></p>";
?>
