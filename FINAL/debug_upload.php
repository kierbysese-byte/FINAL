<?php
// Debug PHP upload settings and directory permissions
echo "<h2>PHP Upload Debug Information</h2>";

// Check PHP upload settings
echo "<h3>PHP Upload Settings:</h3>";
echo "<ul>";
echo "<li><strong>file_uploads:</strong> " . (ini_get('file_uploads') ? 'Enabled' : 'Disabled') . "</li>";
echo "<li><strong>upload_max_filesize:</strong> " . ini_get('upload_max_filesize') . "</li>";
echo "<li><strong>post_max_size:</strong> " . ini_get('post_max_size') . "</li>";
echo "<li><strong>max_execution_time:</strong> " . ini_get('max_execution_time') . " seconds</li>";
echo "<li><strong>max_input_time:</strong> " . ini_get('max_input_time') . " seconds</li>";
echo "<li><strong>memory_limit:</strong> " . ini_get('memory_limit') . "</li>";
echo "<li><strong>max_file_uploads:</strong> " . ini_get('max_file_uploads') . "</li>";
echo "</ul>";

// Check upload directory
$uploadDir = 'uploads/profile_pictures/';
echo "<h3>Upload Directory Status:</h3>";
echo "<ul>";
echo "<li><strong>Directory path:</strong> $uploadDir</li>";
echo "<li><strong>Directory exists:</strong> " . (is_dir($uploadDir) ? 'Yes' : 'No') . "</li>";
echo "<li><strong>Directory writable:</strong> " . (is_writable($uploadDir) ? 'Yes' : 'No') . "</li>";
echo "<li><strong>Directory readable:</strong> " . (is_readable($uploadDir) ? 'Yes' : 'No') . "</li>";
echo "</ul>";

// Try to create directory if it doesn't exist
if (!is_dir($uploadDir)) {
    echo "<h3>Creating Upload Directory:</h3>";
    if (mkdir($uploadDir, 0755, true)) {
        echo "<p style='color: green;'>✅ Directory created successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create directory!</p>";
    }
}

// Check parent directory permissions
$parentDir = dirname($uploadDir);
echo "<h3>Parent Directory Status:</h3>";
echo "<ul>";
echo "<li><strong>Parent directory:</strong> $parentDir</li>";
echo "<li><strong>Parent writable:</strong> " . (is_writable($parentDir) ? 'Yes' : 'No') . "</li>";
echo "</ul>";

// Test file upload capability
echo "<h3>Test File Upload:</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    $file = $_FILES['test_file'];
    echo "<p><strong>Upload test results:</strong></p>";
    echo "<ul>";
    echo "<li><strong>File name:</strong> " . $file['name'] . "</li>";
    echo "<li><strong>File size:</strong> " . $file['size'] . " bytes</li>";
    echo "<li><strong>File type:</strong> " . $file['type'] . "</li>";
    echo "<li><strong>Upload error:</strong> " . $file['error'] . "</li>";
    echo "<li><strong>Temporary file:</strong> " . $file['tmp_name'] . "</li>";
    echo "</ul>";
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $testFile = $uploadDir . 'test_' . time() . '.txt';
        if (move_uploaded_file($file['tmp_name'], $testFile)) {
            echo "<p style='color: green;'>✅ File upload test successful!</p>";
            unlink($testFile); // Clean up test file
        } else {
            echo "<p style='color: red;'>❌ File upload test failed!</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Upload error: " . $file['error'] . "</p>";
    }
} else {
    echo "<form method='POST' enctype='multipart/form-data'>";
    echo "<p>Select a small test file to upload:</p>";
    echo "<input type='file' name='test_file' required>";
    echo "<button type='submit'>Test Upload</button>";
    echo "</form>";
}

// Check error log
echo "<h3>Recent Error Log Entries:</h3>";
$errorLog = ini_get('error_log');
if ($errorLog && file_exists($errorLog)) {
    $logEntries = file($errorLog);
    $recentEntries = array_slice($logEntries, -10); // Last 10 entries
    echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 200px; overflow-y: auto;'>";
    foreach ($recentEntries as $entry) {
        if (strpos($entry, 'profile') !== false || strpos($entry, 'upload') !== false) {
            echo htmlspecialchars($entry);
        }
    }
    echo "</pre>";
} else {
    echo "<p>Error log not found or not accessible.</p>";
}

echo "<hr>";
echo "<p><a href='profile.php'>← Back to Profile</a></p>";
?>
