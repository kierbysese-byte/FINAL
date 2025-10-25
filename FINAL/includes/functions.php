<?php
// Utility functions for the Bookease system

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[\+]?[1-9][\d]{0,15}$/', $phone);
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function formatDate($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function showAlert($message, $type = 'info') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

function displayAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        echo "<div class='alert alert-{$alert['type']}'>{$alert['message']}</div>";
        unset($_SESSION['alert']);
    }
}

function getSetting($key, $default = null) {
    // Fetch a single setting from the database with simple static cache per request
    static $settingsCache = null;
    global $db;

    if ($settingsCache === null) {
        try {
            $rows = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
            $settingsCache = [];
            foreach ($rows as $row) {
                $settingsCache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            // If settings table is unavailable (e.g., during install), fall back to defaults
            $settingsCache = [];
        }
    }

    return array_key_exists($key, $settingsCache) ? $settingsCache[$key] : $default;
}

function sendEmail($to, $subject, $message, $headers = '') {
    // Email sending with optional SMTP ini configuration and graceful failure
    // Note: For production, prefer PHPMailer/SMTP libraries. This keeps it dependency-free.

    // Use configured sender if available
    $fromEmail = getSetting('business_email', 'noreply@bookease.com');
    $fromName = getSetting('business_name', 'Bookease');

    $defaultHeaders = "From: {$fromName} <{$fromEmail}>\r\n";
    $defaultHeaders .= "MIME-Version: 1.0\r\n";
    $defaultHeaders .= "Content-Type: text/html; charset=UTF-8\r\n";

    $finalHeaders = $headers ?: $defaultHeaders;

    // Apply SMTP settings if present (works when using Windows SMTP service or local SMTP relay)
    $smtpHost = getSetting('smtp_host');
    $smtpPort = getSetting('smtp_port');
    if (!empty($smtpHost)) {
        @ini_set('SMTP', $smtpHost);
    }
    if (!empty($smtpPort)) {
        @ini_set('smtp_port', (string)$smtpPort);
    }

    // Attempt to send; suppress warnings to avoid breaking UI and handle result manually
    $sent = @mail($to, $subject, $message, $finalHeaders);

    if (!$sent) {
        error_log("sendEmail: Failed to send email to {$to}. Check SMTP/php.ini configuration.");
    }
    return $sent;
}

function sendSMS($phone, $message) {
    // Placeholder for SMS functionality
    // In production, integrate with SMS service provider
    error_log("SMS to $phone: $message");
    return true;
}

/**
 * Send notification using templates when available.
 * If $templateName is provided and exists in notification_templates, it will be used.
 * Supported placeholders: {first_name},{last_name},{service},{date},{time},{duration},{price},{site_name}
 */
function sendNotification($to, $channel, $templateName = null, $replacements = [], $fallbackSubject = '', $fallbackMessage = '') {
    global $db;

    $template = null;
    if ($templateName) {
        try {
            $template = $db->fetchOne("SELECT * FROM notification_templates WHERE name = ? AND channel = ? AND active = 1", [$templateName, $channel]);
        } catch (Throwable $e) {
            $template = null;
        }
    }

    if ($template) {
        $subject = $template['subject'] ?? $fallbackSubject;
        $body = $template['body'];

        foreach ($replacements as $key => $val) {
            $body = str_replace('{' . $key . '}', $val, $body);
            $subject = str_replace('{' . $key . '}', $val, $subject);
        }

        if ($channel === 'email') {
            return sendEmail($to, $subject, $body);
        } elseif ($channel === 'sms') {
            return sendSMS($to, strip_tags($body));
        }
    }

    // Fallback behaviour if no template found
    if ($channel === 'email') {
        return sendEmail($to, $fallbackSubject, $fallbackMessage ?: $fallbackSubject);
    } elseif ($channel === 'sms') {
        return sendSMS($to, $fallbackMessage ?: $fallbackSubject);
    }

    return false;
}

/**
 * Log an action to audit_logs for security and traceability.
 */
function logAudit($userId, $action, $details = null) {
    global $db;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    try {
        $db->query("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)", [$userId, $action, $details, $ip, $ua]);
    } catch (Throwable $e) {
        error_log("logAudit error: " . $e->getMessage());
    }
}

/**
 * Create a password reset token and store it in password_resets.
 * Returns token or false on failure.
 */
function createPasswordReset($userId, $expiryMinutes = 60) {
    global $db;

    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

    try {
        $db->query("INSERT INTO password_resets (user_id, token, expires_at, used) VALUES (?, ?, ?, 0)", [$userId, $token, $expiresAt]);
        return $token;
    } catch (Throwable $e) {
        error_log("createPasswordReset error: " . $e->getMessage());
        return false;
    }
}

/**
 * Find an available provider for a service at a specific datetime.
 * Returns provider id or null when none available.
 */
function findAvailableProvider($serviceId, $datetime) {
    global $db;

    $date = date('Y-m-d', strtotime($datetime));
    $time = date('H:i:s', strtotime($datetime));
    $weekday = intval(date('w', strtotime($date))); // 0-6
    
    error_log("Finding available provider for service $serviceId on $date at $time (weekday: $weekday)");
    
    // First, ensure we have at least one active provider for this service
    $activeProviders = $db->fetchAll(
        "SELECT p.* FROM providers p 
         LEFT JOIN provider_services ps ON p.id = ps.provider_id 
         WHERE (ps.service_id = ? OR ps.service_id IS NULL) 
         AND p.active = 1",
        [$serviceId]
    );
    
    if (empty($activeProviders)) {
        // If no providers exist, let's create a default provider
        try {
            // Check if default provider already exists
            $existingProvider = $db->fetchOne("SELECT id FROM providers WHERE email = ?", ['provider@bookease.com']);
            
            if ($existingProvider) {
                $providerId = $existingProvider['id'];
            } else {
                $db->query(
                    "INSERT INTO providers (first_name, last_name, email, phone, active) 
                     VALUES (?, ?, ?, ?, 1)",
                    ['Default', 'Provider', 'provider@bookease.com', '1234567890']
                );
                $providerId = $db->lastInsertId();
            }
            
            // Associate provider with the service
            $db->query(
                "INSERT IGNORE INTO provider_services (provider_id, service_id) 
                 VALUES (?, ?)",
                [$providerId, $serviceId]
            );
            
            // Add default schedule for the provider if not exists
            $existingSchedule = $db->fetchOne("SELECT COUNT(*) as count FROM provider_schedule WHERE provider_id = ?", [$providerId]);
            if (!$existingSchedule || $existingSchedule['count'] == 0) {
                for ($i = 0; $i < 7; $i++) {
                    $db->query(
                        "INSERT INTO provider_schedule (provider_id, weekday, start_time, end_time) 
                         VALUES (?, ?, ?, ?)",
                        [$providerId, $i, '08:00:00', '20:00:00']
                    );
                }
            }
            
            return $providerId;
        } catch (Exception $e) {
            error_log("Error creating default provider: " . $e->getMessage());
        }
    }

    // Find providers who offer the service and are active
    $providers = $db->fetchAll(
        "SELECT p.* FROM providers p 
         JOIN provider_services ps ON p.id = ps.provider_id 
         WHERE ps.service_id = ? AND p.active = 1",
        [$serviceId]
    );

    foreach ($providers as $p) {
        $pid = $p['id'];

        // Check for exception: closed or custom times for this date
        $ex = $db->fetchOne("SELECT * FROM provider_exceptions WHERE provider_id = ? AND date = ?", [$pid, $date]);
        if ($ex && $ex['is_closed']) continue; // closed that day

        if ($ex && $ex['start_time'] && $ex['end_time']) {
            if (!($time >= $ex['start_time'] && $time < $ex['end_time'])) continue;
        } else {
            // Check weekly schedule
            $sched = $db->fetchOne("SELECT * FROM provider_schedule WHERE provider_id = ? AND weekday = ?", [$pid, $weekday]);
            if (!$sched) continue; // not available that weekday
            if (!($time >= $sched['start_time'] && $time < $sched['end_time'])) continue;
        }

        // Ensure provider has no conflicting appointment (non-cancelled)
        $conf = $db->fetchOne("SELECT COUNT(*) as cnt FROM appointments WHERE provider_id = ? AND appointment_date = ? AND status != 'cancelled'", [$pid, $datetime]);
        if ($conf && $conf['cnt'] > 0) continue;

        return $pid;
    }

    return null;
}

/**
 * Find the next available dates that have open time slots
 * Returns an array of dates with their available time slots
 */
function findNextAvailableDates($startDate, $serviceId = null, $numberOfDates = 5) {
    $availableDates = [];
    $currentDate = date('Y-m-d', strtotime($startDate));
    $maxDays = 60; // Maximum days to look ahead
    $daysChecked = 0;

    while (count($availableDates) < $numberOfDates && $daysChecked < $maxDays) {
        $slots = getAvailableTimeSlots($currentDate, $serviceId);
        if (!empty($slots)) {
            $availableDates[] = [
                'date' => $currentDate,
                'slots' => $slots
            ];
        }
        $currentDate = date('Y-m-d', strtotime($currentDate . ' +1 day'));
        $daysChecked++;
    }

    return $availableDates;
}

/**
 * getAvailableTimeSlots(date, serviceId)
 * Returns array of time slots between 8 AM and 8 PM with availability status
 */
function getAvailableTimeSlots($date, $serviceId = null) {
    global $db;
    
    error_log("Getting time slots for date: $date, service: $serviceId");

    // Fixed business hours
    $startTime = '08:00';
    $endTime = '20:00';
    
    // Determine slot duration from service or default setting
    $slotDuration = 30;
    if ($serviceId) {
        $srv = getServiceById($serviceId);
        error_log("Service details: " . json_encode($srv));
        if ($srv && !empty($srv['duration'])) $slotDuration = intval($srv['duration']);
        
        // Ensure service exists in the database
        if (!$srv) {
            try {
                // Create the service if it doesn't exist
                $db->query(
                    "INSERT INTO services (id, name, duration, price, status) 
                     VALUES (?, ?, ?, ?, 'active')",
                    [$serviceId, 'Business Center Access', 30, 200.00]
                );
            } catch (Exception $e) {
                error_log("Error creating service: " . $e->getMessage());
            }
        }
    }

    $slots = [];

    $current = strtotime($date . ' ' . $startTime);
    $end = strtotime($date . ' ' . $endTime);

    // Check if the selected date is valid for booking
    $isValidDate = true;
    $weekday = intval(date('w', strtotime($date)));
    
    // Check if date falls on holidays or special closures
    $specialClosure = $db->fetchOne("SELECT * FROM special_closures WHERE date = ?", [$date]);
    if ($specialClosure) {
        $isValidDate = false;
    }

    while ($current < $end) {
        $timeSlot = date('H:i', $current);
        $datetime = $date . ' ' . $timeSlot . ':00';

        // Default status
        $status = [
            'time' => $timeSlot,
            'available' => false,
            'reason' => 'Unavailable'
        ];

        if ($isValidDate) {
            // If serviceId provided, check specific provider availability
            if ($serviceId) {
                $pid = findAvailableProvider($serviceId, $datetime);
                $status['available'] = $pid !== null;
                if (!$status['available']) {
                    $status['reason'] = 'Fully Booked';
                }
                error_log("Checking availability for datetime: $datetime, service: $serviceId, available: " . ($status['available'] ? "yes" : "no"));
            } else {
                // Check general availability
                $providers = $db->fetchAll("SELECT id FROM providers WHERE active = 1");
                foreach ($providers as $p) {
                    $conf = $db->fetchOne(
                        "SELECT COUNT(*) as cnt FROM appointments 
                         WHERE provider_id = ? AND appointment_date = ? AND status != 'cancelled'", 
                        [$p['id'], $datetime]
                    );
                    if ($conf['cnt'] == 0) {
                        $status['available'] = true;
                        break;
                    }
                }
            }
        }

        $slots[] = $status;

        $current += ($slotDuration * 60);
    }

    return $slots;
}

function getServices() {
    global $db;
    return $db->fetchAll("SELECT * FROM services WHERE status = 'active' ORDER BY name");
}

function getServiceById($id) {
    global $db;
    return $db->fetchOne("SELECT * FROM services WHERE id = ? AND status = 'active'", [$id]);
}

function getUserAppointments($userId) {
    global $db;
    $sql = "SELECT a.*, s.name as service_name, s.duration, s.price 
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            WHERE a.user_id = ? 
            ORDER BY a.appointment_date DESC";
    return $db->fetchAll($sql, [$userId]);
}

function getAppointmentById($id) {
    global $db;
    $sql = "SELECT a.*, s.name as service_name, s.duration, s.price, u.first_name, u.last_name, u.email, u.phone
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            JOIN users u ON a.user_id = u.id 
            WHERE a.id = ?";
    return $db->fetchOne($sql, [$id]);
}

function getAllAppointments($limit = 50, $offset = 0) {
    global $db;
    $sql = "SELECT a.*, s.name as service_name, s.duration, s.price, u.first_name, u.last_name, u.email, u.phone
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            JOIN users u ON a.user_id = u.id 
            ORDER BY a.appointment_date DESC 
            LIMIT ? OFFSET ?";
    return $db->fetchAll($sql, [$limit, $offset]);
}

function getAppointmentStats() {
    global $db;
    
    $stats = [];
    
    // Total appointments
    $stats['total'] = $db->fetchOne("SELECT COUNT(*) as count FROM appointments")['count'];
    
    // Today's appointments
    $stats['today'] = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = CURDATE()")['count'];
    
    // Pending appointments
    $stats['pending'] = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")['count'];
    
    // Confirmed appointments
    $stats['confirmed'] = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'confirmed'")['count'];
    
    // Cancelled appointments
    $stats['cancelled'] = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'cancelled'")['count'];
    
    return $stats;
}

/**
 * Process and optimize profile image
 * Resizes and converts to JPEG format for consistency
 * Falls back to simple file copy if GD extension is not available
 */
function processProfileImage($filepath, $uploadDir, $userId) {
    // Check if GD extension is available
    if (!extension_loaded('gd')) {
        // Fallback: just copy the file with a new name
        $extension = pathinfo($filepath, PATHINFO_EXTENSION);
        $filename = 'user_' . $userId . '_processed_' . time() . '.' . $extension;
        $newFilepath = $uploadDir . $filename;
        
        if (copy($filepath, $newFilepath)) {
            unlink($filepath);
            return $newFilepath;
        } else {
            throw new Exception('GD extension not available and file copy failed');
        }
    }
    
    // Get image info
    $imageInfo = getimagesize($filepath);
    if (!$imageInfo) {
        throw new Exception('Invalid image file');
    }
    
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    $mimeType = $imageInfo['mime'];
    
    // Create image resource based on type
    $sourceImage = null;
    switch ($mimeType) {
        case 'image/jpeg':
            if (function_exists('imagecreatefromjpeg')) {
                $sourceImage = imagecreatefromjpeg($filepath);
            }
            break;
        case 'image/png':
            if (function_exists('imagecreatefrompng')) {
                $sourceImage = imagecreatefrompng($filepath);
            }
            break;
        case 'image/gif':
            if (function_exists('imagecreatefromgif')) {
                $sourceImage = imagecreatefromgif($filepath);
            }
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $sourceImage = imagecreatefromwebp($filepath);
            }
            break;
        case 'image/bmp':
            if (function_exists('imagecreatefrombmp')) {
                $sourceImage = imagecreatefrombmp($filepath);
            }
            break;
    }
    
    // If we couldn't create image resource, fall back to simple copy
    if (!$sourceImage) {
        $extension = pathinfo($filepath, PATHINFO_EXTENSION);
        $filename = 'user_' . $userId . '_processed_' . time() . '.' . $extension;
        $newFilepath = $uploadDir . $filename;
        
        if (copy($filepath, $newFilepath)) {
            unlink($filepath);
            return $newFilepath;
        } else {
            throw new Exception('Failed to process image and file copy failed');
        }
    }
    
    // Calculate new dimensions (maintain aspect ratio)
    $maxSize = 800; // Maximum width or height
    $ratio = min($maxSize / $width, $maxSize / $height);
    $newWidth = intval($width * $ratio);
    $newHeight = intval($height * $ratio);
    
    // Create new image
    $newImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency for PNG
    if ($mimeType === 'image/png') {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Resize image
    imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Generate new filename
    $filename = 'user_' . $userId . '_processed_' . time() . '.jpg';
    $newFilepath = $uploadDir . $filename;
    
    // Save as JPEG
    $success = imagejpeg($newImage, $newFilepath, 85); // 85% quality
    
    // Clean up memory
    imagedestroy($sourceImage);
    imagedestroy($newImage);
    
    // Delete original file
    unlink($filepath);
    
    if (!$success) {
        throw new Exception('Failed to save processed image');
    }
    
    return $newFilepath;
}
?>
