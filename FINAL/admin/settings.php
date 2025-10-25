<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    showAlert('Access denied. Admin privileges required.', 'error');
    redirect('../login.php');
}

$errors = [];
$success = false;

// Get current settings
$settings = [];
$settingsResult = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
foreach ($settingsResult as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_general') {
        $businessName = sanitizeInput($_POST['business_name'] ?? '');
        $businessEmail = sanitizeInput($_POST['business_email'] ?? '');
        $businessPhone = sanitizeInput($_POST['business_phone'] ?? '');
        $timezone = sanitizeInput($_POST['timezone'] ?? '');
        
        // Validation
        if (empty($businessName)) $errors[] = 'Business name is required';
        if (empty($businessEmail)) {
            $errors[] = 'Business email is required';
        } elseif (!validateEmail($businessEmail)) {
            $errors[] = 'Please enter a valid business email address';
        }
        if (empty($businessPhone)) {
            $errors[] = 'Business phone is required';
        } elseif (!validatePhone($businessPhone)) {
            $errors[] = 'Please enter a valid business phone number';
        }
        
        if (empty($errors)) {
            try {
                $settingsToUpdate = [
                    'business_name' => $businessName,
                    'business_email' => $businessEmail,
                    'business_phone' => $businessPhone,
                    'timezone' => $timezone
                ];
                
                foreach ($settingsToUpdate as $key => $value) {
                    $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
                }
                
                showAlert('General settings updated successfully!', 'success');
                redirect('settings.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update settings. Please try again.';
                error_log("Settings update error: " . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'update_booking') {
        $businessHoursStart = sanitizeInput($_POST['business_hours_start'] ?? '');
        $businessHoursEnd = sanitizeInput($_POST['business_hours_end'] ?? '');
        $appointmentDuration = intval($_POST['appointment_duration'] ?? 30);
        $maxAdvanceBookingDays = intval($_POST['max_advance_booking_days'] ?? 90);
        
        // Validation
        if (empty($businessHoursStart)) $errors[] = 'Business start time is required';
        if (empty($businessHoursEnd)) $errors[] = 'Business end time is required';
        if ($appointmentDuration <= 0) $errors[] = 'Appointment duration must be greater than 0';
        if ($maxAdvanceBookingDays <= 0) $errors[] = 'Max advance booking days must be greater than 0';
        
        if (empty($errors)) {
            try {
                $settingsToUpdate = [
                    'business_hours_start' => $businessHoursStart,
                    'business_hours_end' => $businessHoursEnd,
                    'appointment_duration' => $appointmentDuration,
                    'max_advance_booking_days' => $maxAdvanceBookingDays
                ];
                
                foreach ($settingsToUpdate as $key => $value) {
                    $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
                }
                
                showAlert('Booking settings updated successfully!', 'success');
                redirect('settings.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update settings. Please try again.';
                error_log("Settings update error: " . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'update_notifications') {
        $emailNotifications = isset($_POST['email_notifications']) ? '1' : '0';
        $smsNotifications = isset($_POST['sms_notifications']) ? '1' : '0';
        $smtpHost = sanitizeInput($_POST['smtp_host'] ?? '');
        $smtpPort = intval($_POST['smtp_port'] ?? 587);
        $smtpUsername = sanitizeInput($_POST['smtp_username'] ?? '');
        $smtpPassword = $_POST['smtp_password'] ?? '';
        $smtpEncryption = sanitizeInput($_POST['smtp_encryption'] ?? 'tls');
        
        try {
            $settingsToUpdate = [
                'email_notifications' => $emailNotifications,
                'sms_notifications' => $smsNotifications,
                'smtp_host' => $smtpHost,
                'smtp_port' => $smtpPort,
                'smtp_username' => $smtpUsername,
                'smtp_encryption' => $smtpEncryption
            ];
            
            foreach ($settingsToUpdate as $key => $value) {
                $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
            }
            
            // Only update password if provided
            if (!empty($smtpPassword)) {
                $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$smtpPassword, 'smtp_password']);
            }
            
            showAlert('Notification settings updated successfully!', 'success');
            redirect('settings.php');
        } catch (Exception $e) {
            $errors[] = 'Failed to update settings. Please try again.';
            error_log("Settings update error: " . $e->getMessage());
        }
    }
    
    elseif ($action === 'test_email') {
        $testEmail = sanitizeInput($_POST['test_email'] ?? '');
        
        if (empty($testEmail)) {
            $errors[] = 'Test email address is required';
        } elseif (!validateEmail($testEmail)) {
            $errors[] = 'Please enter a valid email address';
        } else {
            try {
                $subject = "Bookease Email Test";
                $message = "
                    <h2>Email Test Successful!</h2>
                    <p>This is a test email from your Bookease system.</p>
                    <p>If you received this email, your email configuration is working correctly.</p>
                    <p>Sent at: " . date('Y-m-d H:i:s') . "</p>
                ";
                
                if (sendEmail($testEmail, $subject, $message)) {
                    showAlert('Test email sent successfully!', 'success');
                } else {
                    $errors[] = 'Failed to send test email. Please check your email configuration.';
                }
            } catch (Exception $e) {
                $errors[] = 'Failed to send test email: ' . $e->getMessage();
                error_log("Test email error: " . $e->getMessage());
            }
        }
    }
}

// Refresh settings after update
$settingsResult = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
foreach ($settingsResult as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Bookease Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar {
            background: #2c3e50;
            min-height: 100vh;
            padding: 2rem 0;
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            z-index: 1000;
        }
        .admin-sidebar .nav-link {
            color: #ecf0f1;
            padding: 1rem 2rem;
            display: block;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            background-color: #34495e;
            color: #ffd700;
        }
        .admin-content {
            margin-left: 250px;
            padding: 2rem;
        }
        .admin-header {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border-radius: 5px;
        }
        .settings-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .settings-tab {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            background: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .settings-tab:hover,
        .settings-tab.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .settings-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .test-email-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="admin-sidebar">
        <div style="padding: 0 2rem; margin-bottom: 2rem;">
            <h2 style="color: #ffd700; margin: 0;"><i class="fas fa-calendar-check"></i> Bookease Admin</h2>
        </div>
        
        <nav>
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="appointments.php" class="nav-link">
                <i class="fas fa-calendar-alt"></i> Appointments
            </a>
            <a href="services.php" class="nav-link">
                <i class="fas fa-cogs"></i> Services
            </a>
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="reports.php" class="nav-link">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <a href="settings.php" class="nav-link active">
                <i class="fas fa-cog"></i> Settings
            </a>
            <a href="../index.php" class="nav-link">
                <i class="fas fa-home"></i> View Site
            </a>
            <a href="../logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>

    <div class="admin-content">
        <div class="admin-header">
            <h1>System Settings</h1>
            <p>Configure your Bookease system</p>
        </div>

        <?php displayAlert(); ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Settings Tabs -->
        <div class="settings-tabs">
            <a href="#general" class="settings-tab active" onclick="showTab('general')">
                <i class="fas fa-building"></i> General
            </a>
            <a href="#booking" class="settings-tab" onclick="showTab('booking')">
                <i class="fas fa-calendar"></i> Booking
            </a>
            <a href="#notifications" class="settings-tab" onclick="showTab('notifications')">
                <i class="fas fa-bell"></i> Notifications
            </a>
        </div>

        <!-- General Settings -->
        <div id="general-section" class="settings-section">
            <h2><i class="fas fa-building"></i> General Settings</h2>
            <p>Configure your business information and basic settings.</p>
            
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="update_general">
                
                <div class="form-group">
                    <label for="business_name">Business Name *</label>
                    <input type="text" id="business_name" name="business_name" class="form-control" 
                           value="<?php echo htmlspecialchars($settings['business_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="business_email">Business Email *</label>
                        <input type="email" id="business_email" name="business_email" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['business_email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="business_phone">Business Phone *</label>
                        <input type="tel" id="business_phone" name="business_phone" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['business_phone'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="timezone">Timezone</label>
                    <select id="timezone" name="timezone" class="form-control">
                        <option value="America/New_York" <?php echo ($settings['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                        <option value="America/Chicago" <?php echo ($settings['timezone'] ?? '') === 'America/Chicago' ? 'selected' : ''; ?>>Central Time</option>
                        <option value="America/Denver" <?php echo ($settings['timezone'] ?? '') === 'America/Denver' ? 'selected' : ''; ?>>Mountain Time</option>
                        <option value="America/Los_Angeles" <?php echo ($settings['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : ''; ?>>Pacific Time</option>
                        <option value="UTC" <?php echo ($settings['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save General Settings
                </button>
            </form>
        </div>

        <!-- Booking Settings -->
        <div id="booking-section" class="settings-section" style="display: none;">
            <h2><i class="fas fa-calendar"></i> Booking Settings</h2>
            <p>Configure appointment booking rules and business hours.</p>
            
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="update_booking">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="business_hours_start">Business Start Time *</label>
                        <input type="time" id="business_hours_start" name="business_hours_start" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['business_hours_start'] ?? '09:00'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="business_hours_end">Business End Time *</label>
                        <input type="time" id="business_hours_end" name="business_hours_end" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['business_hours_end'] ?? '17:00'); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="appointment_duration">Default Appointment Duration (minutes) *</label>
                        <input type="number" id="appointment_duration" name="appointment_duration" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['appointment_duration'] ?? '30'); ?>" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="max_advance_booking_days">Max Advance Booking Days *</label>
                        <input type="number" id="max_advance_booking_days" name="max_advance_booking_days" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['max_advance_booking_days'] ?? '90'); ?>" min="1" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Booking Settings
                </button>
            </form>
        </div>

        <!-- Notification Settings -->
        <div id="notifications-section" class="settings-section" style="display: none;">
            <h2><i class="fas fa-bell"></i> Notification Settings</h2>
            <p>Configure email and SMS notification settings.</p>
            
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="update_notifications">
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="email_notifications" value="1" 
                               <?php echo ($settings['email_notifications'] ?? '0') === '1' ? 'checked' : ''; ?>>
                        Enable Email Notifications
                    </label>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="sms_notifications" value="1" 
                               <?php echo ($settings['sms_notifications'] ?? '0') === '1' ? 'checked' : ''; ?>>
                        Enable SMS Notifications (Requires SMS service integration)
                    </label>
                </div>
                
                <h3>SMTP Configuration</h3>
                <p class="text-muted">Configure SMTP settings for reliable email delivery.</p>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="smtp_host">SMTP Host</label>
                        <input type="text" id="smtp_host" name="smtp_host" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['smtp_host'] ?? ''); ?>" 
                               placeholder="smtp.gmail.com">
                    </div>
                    <div class="form-group">
                        <label for="smtp_port">SMTP Port</label>
                        <input type="number" id="smtp_port" name="smtp_port" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['smtp_port'] ?? '587'); ?>" 
                               min="1" max="65535">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="smtp_username">SMTP Username</label>
                        <input type="text" id="smtp_username" name="smtp_username" class="form-control" 
                               value="<?php echo htmlspecialchars($settings['smtp_username'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="smtp_password">SMTP Password</label>
                        <input type="password" id="smtp_password" name="smtp_password" class="form-control" 
                               placeholder="Leave blank to keep current password">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="smtp_encryption">SMTP Encryption</label>
                    <select id="smtp_encryption" name="smtp_encryption" class="form-control">
                        <option value="tls" <?php echo ($settings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                        <option value="ssl" <?php echo ($settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                        <option value="none" <?php echo ($settings['smtp_encryption'] ?? '') === 'none' ? 'selected' : ''; ?>>None</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Notification Settings
                </button>
            </form>
            
            <!-- Test Email Section -->
            <div class="test-email-section">
                <h4>Test Email Configuration</h4>
                <p>Send a test email to verify your configuration.</p>
                
                <form method="POST" style="display: flex; gap: 1rem; align-items: end;">
                    <input type="hidden" name="action" value="test_email">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label for="test_email">Test Email Address</label>
                        <input type="email" id="test_email" name="test_email" class="form-control" 
                               placeholder="test@example.com" required>
                    </div>
                    <button type="submit" class="btn btn-secondary">
                        <i class="fas fa-paper-plane"></i> Send Test Email
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        function showTab(tabName) {
            // Hide all sections
            document.getElementById('general-section').style.display = 'none';
            document.getElementById('booking-section').style.display = 'none';
            document.getElementById('notifications-section').style.display = 'none';
            
            // Remove active class from all tabs
            document.querySelectorAll('.settings-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected section
            document.getElementById(tabName + '-section').style.display = 'block';
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
