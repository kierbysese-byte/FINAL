<?php
// Test GD extension availability
echo "<h2>PHP GD Extension Test</h2>";

if (extension_loaded('gd')) {
    echo "<p style='color: green;'>✅ GD extension is loaded!</p>";
    
    // Test specific functions
    $functions = [
        'imagecreatefromjpeg',
        'imagecreatefrompng', 
        'imagecreatefromgif',
        'imagecreatefromwebp',
        'imagejpeg',
        'imagepng',
        'imagegif',
        'getimagesize'
    ];
    
    echo "<h3>Available GD Functions:</h3><ul>";
    foreach ($functions as $func) {
        if (function_exists($func)) {
            echo "<li style='color: green;'>✅ $func</li>";
        } else {
            echo "<li style='color: red;'>❌ $func</li>";
        }
    }
    echo "</ul>";
    
    // Show GD info
    if (function_exists('gd_info')) {
        echo "<h3>GD Information:</h3>";
        $gdInfo = gd_info();
        echo "<pre>" . print_r($gdInfo, true) . "</pre>";
    }
    
} else {
    echo "<p style='color: red;'>❌ GD extension is NOT loaded!</p>";
    echo "<p>Please follow the instructions in <code>enable_gd_extension.md</code> to enable GD extension.</p>";
}

echo "<hr>";
echo "<p><a href='profile.php'>← Back to Profile</a></p>";
?>
