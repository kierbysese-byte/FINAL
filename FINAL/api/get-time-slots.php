<?php
header('Content-Type: application/json');
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit;
}

$date = $_GET['date'] ?? '';
$serviceId = $_GET['service_id'] ?? null;

error_log("Received request for date: $date, service: $serviceId");

if (empty($date)) {
    echo json_encode(['success' => false, 'message' => 'Please select a date to see available time slots']);
    exit;
}

// Validate date format
if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
    $date = date('Y-m-d', strtotime($date));
}

// Validate date
if (strtotime($date) < strtotime('today')) {
    echo json_encode(['success' => false, 'message' => 'Please select a future date']);
    exit;
}

try {
    $slots = getAvailableTimeSlots($date, $serviceId);
    
    if (empty($slots)) {
        // If no slots available, find next available dates
        $nextAvailableDates = findNextAvailableDates($date, $serviceId, 5);
        echo json_encode([
            'success' => true,
            'slots' => [],
            'hasAlternatives' => true,
            'alternativeDates' => $nextAvailableDates
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'slots' => $slots,
            'hasAlternatives' => false
        ]);
    }
} catch (Exception $e) {
    error_log("Time slots error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error loading time slots']);
}
?>
