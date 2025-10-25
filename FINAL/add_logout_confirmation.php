<?php
// Script to add logout confirmation to all PHP pages
echo "<h2>Adding Logout Confirmation to All Pages</h2>";

$pages = [
    'index.php',
    'booking.php', 
    'services.php',
    'profile.php',
    'admin/dashboard.php',
    'admin/appointments.php',
    'admin/edit-appointment.php',
    'admin/reports.php',
    'admin/settings.php',
    'admin/users.php',
    'admin/services.php'
];

$jsInclude = '    <script src="assets/js/logout-confirmation.js"></script>';

foreach ($pages as $page) {
    if (file_exists($page)) {
        $content = file_get_contents($page);
        
        // Check if logout confirmation JS is already included
        if (strpos($content, 'logout-confirmation.js') !== false) {
            echo "<p style='color: orange;'>⚠️ $page - Already has logout confirmation</p>";
            continue;
        }
        
        // Check if it has a script tag before closing body
        if (strpos($content, '</body>') !== false) {
            // Add the script before closing body tag
            $newContent = str_replace('</body>', $jsInclude . "\n</body>", $content);
            
            if (file_put_contents($page, $newContent)) {
                echo "<p style='color: green;'>✅ $page - Logout confirmation added</p>";
            } else {
                echo "<p style='color: red;'>❌ $page - Failed to add logout confirmation</p>";
            }
        } else {
            echo "<p style='color: orange;'>⚠️ $page - No closing body tag found</p>";
        }
    } else {
        echo "<p style='color: gray;'>⚠️ $page - File not found</p>";
    }
}

echo "<hr>";
echo "<h3>Logout Confirmation Features:</h3>";
echo "<ul>";
echo "<li><strong>Server-side confirmation:</strong> Shows a confirmation page before logging out</li>";
echo "<li><strong>JavaScript confirmation:</strong> Browser confirmation dialog for quick logout</li>";
echo "<li><strong>Success message:</strong> Shows confirmation message after logout</li>";
echo "<li><strong>Cancel option:</strong> Users can cancel logout and return to previous page</li>";
echo "</ul>";

echo "<p><a href='profile.php'>← Test Logout Confirmation</a></p>";
?>
