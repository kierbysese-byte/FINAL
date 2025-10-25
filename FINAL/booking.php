<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Set page title and additional CSS
$pageTitle = 'Book Appointment';
$additionalCss = ['date-suggestions.css', 'time-slots.css'];

// Redirect to login if not logged in
if (!isLoggedIn()) {
    showAlert('Please login to book an appointment.', 'warning');
    redirect('login.php');
}

$services = getServices();
$selectedServiceId = $_GET['service'] ?? null;
$selectedService = null;

if ($selectedServiceId) {
    $selectedService = getServiceById($selectedServiceId);
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = sanitizeInput($_POST['service_id'] ?? '');
    $appointmentDate = sanitizeInput($_POST['appointment_date'] ?? '');
    $timeSlot = sanitizeInput($_POST['time_slot'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');

    error_log("Received booking request - Service: $serviceId, Date: $appointmentDate, Time: $timeSlot");

    // Validate service
    if (empty($serviceId)) {
        $errors[] = 'Please select a service';
    } else {
        $service = getServiceById($serviceId);
        if (!$service) {
            $errors[] = 'Invalid service selected';
        }
    }

    // Validate date
    if (empty($appointmentDate)) {
        $errors[] = 'Please select a date';
    } else {
        $currentDate = date('Y-m-d');
        if (strtotime($appointmentDate) < strtotime($currentDate)) {
            $errors[] = 'Please select a future date';
        }
    }

    // Validate time slot format and range
    if (empty($timeSlot)) {
        $errors[] = 'Please select a time slot';
    } else {
        $hour = (int)substr($timeSlot, 0, 2);
        if ($hour < 8 || $hour > 20 || !preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $timeSlot)) {
            $errors[] = 'Please select a valid time slot between 8:00 AM and 8:00 PM';
        }
        
        // Check if the selected date and time is in the future
        $appointmentDateTime = $appointmentDate . ' ' . $timeSlot . ':00';
        if (strtotime($appointmentDateTime) <= time()) {
            $errors[] = 'Please select a future date and time';
        }
    }
    // End of validation
    
    // If no validation errors, proceed with booking
    if (empty($errors)) {
        try {
            // Create appointment datetime
            $appointmentDateTime = $appointmentDate . ' ' . $timeSlot . ':00';
            error_log("Starting appointment booking process for datetime: " . $appointmentDateTime);

            // First, check if we have an active provider for this service
            $provider = $db->fetchOne("
                SELECT p.* FROM providers p 
                INNER JOIN provider_services ps ON p.id = ps.provider_id 
                WHERE ps.service_id = ? AND p.active = 1 
                LIMIT 1
            ", [$serviceId]);

            $providerId = null;
            if (!$provider) {
                // Check if default provider already exists
                $existingProvider = $db->fetchOne("SELECT id FROM providers WHERE email = ?", ['provider@bookease.com']);
                
                if ($existingProvider) {
                    $providerId = $existingProvider['id'];
                    error_log("Using existing default provider with ID: " . $providerId);
                } else {
                    // Create a default provider if none exists
                    $db->query(
                        "INSERT INTO providers (first_name, last_name, email, phone, active) 
                         VALUES (?, ?, ?, ?, 1)",
                        ['Default', 'Provider', 'provider@bookease.com', '1234567890']
                    );
                    
                    $providerId = $db->lastInsertId();
                    error_log("Created new default provider with ID: " . $providerId);
                }

                // Ensure provider is associated with the service
                $db->query(
                    "INSERT IGNORE INTO provider_services (provider_id, service_id) 
                     VALUES (?, ?)",
                    [$providerId, $serviceId]
                );
            } else {
                $providerId = $provider['id'];
            }

            error_log("Checking for existing appointments at the selected time");
            // Check for existing appointments at the same time
            $existingAppointment = $db->fetchOne(
                "SELECT COUNT(*) as count FROM appointments 
                 WHERE appointment_date = ? AND status != 'cancelled'",
                [$appointmentDateTime]
            );

            if ($existingAppointment && $existingAppointment['count'] > 0) {
                throw new Exception('This time slot is already booked. Please select another time.');
            }

            error_log("Attempting to insert appointment with following data:");
            error_log("User ID: " . $_SESSION['user_id']);
            error_log("Service ID: " . $serviceId);
            error_log("Provider ID: " . $providerId);
            error_log("DateTime: " . $appointmentDateTime);

            // Validate all required data is present
            if (!$_SESSION['user_id'] || !$serviceId || !$providerId || !$appointmentDateTime) {
                throw new Exception("Missing required appointment data");
            }

            // Insert the appointment
            $sql = "INSERT INTO appointments (user_id, service_id, provider_id, appointment_date, notes, status) 
                   VALUES (?, ?, ?, ?, ?, 'pending')";
            $db->query($sql, [$_SESSION['user_id'], $serviceId, $providerId, $appointmentDateTime, $notes]);
            
            $appointmentId = $db->lastInsertId();
            error_log("Successfully created appointment with ID: " . $appointmentId);

            // Log audit
            logAudit($_SESSION['user_id'], 'create_appointment', json_encode([
                'appointment_id' => $appointmentId,
                'service_id' => $serviceId,
                'provider_id' => $providerId,
                'datetime' => $appointmentDateTime
            ]));
            
            $success = true;
            
            // Send confirmation via template if available
            $service = getServiceById($serviceId);
            $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
            $replacements = [
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'service' => $service['name'],
                'date' => formatDate($appointmentDateTime, 'F j, Y'),
                'time' => formatDate($appointmentDateTime, 'g:i A'),
                'duration' => $service['duration'],
                'price' => '₱' . number_format($service['price'], 2),
                'site_name' => getSetting('business_name', 'Bookease')
            ];
            
            // Use notification template 'appointment_confirm' if exists
            sendNotification($user['email'], 'email', 'appointment_confirm', $replacements, 'Appointment Confirmation - Bookease');
            
            $success = true;
            redirect('booking.php');
        } catch (Throwable $e) {
            // Log the exception message and stack trace for diagnostics
            error_log("Booking error: " . $e->getMessage());
            error_log($e->getTraceAsString());

            // Context for debugging
            error_log("Error Context: " . json_encode([
                'service_id' => $serviceId ?? null,
                'provider_id' => $providerId ?? null,
                'appointment_date' => $appointmentDateTime ?? null,
                'user_id' => $_SESSION['user_id'] ?? null
            ]));

            // Generic message for users, but show detailed message to admins for debugging
            $errors[] = 'An error occurred while booking your appointment. Please try a different time or contact support.';
            if (function_exists('isAdmin') && isAdmin()) {
                // Expose exception message to admins only to aid debugging in dev/local environments
                $errors[] = 'Debug: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Bookease</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <h2><i class="fas fa-calendar-check"></i> Bookease</h2>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="booking.php" class="nav-link active">Book Appointment</a>
                <a href="services.php" class="nav-link">Services</a>
                <a href="profile.php" class="nav-link">Profile</a>
                <?php if (isAdmin()): ?>
                    <a href="admin/dashboard.php" class="nav-link">Admin Dashboard</a>
                <?php endif; ?>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="form-container">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-calendar-plus"></i> Book Appointment</h2>
                    <p>Select a service and choose your preferred date and time</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> Appointment booked successfully! You will receive a confirmation email shortly.
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul style="margin: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php displayAlert(); ?>

                <form method="POST" data-validate>
                    <div class="form-group">
                        <label for="service_id">Select Service *</label>
                        <select id="service_id" name="service_id" class="form-control" required>
                            <option value="">Choose a service...</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" 
                                        <?php echo ($selectedServiceId == $service['id']) ? 'selected' : ''; ?>
                                        data-duration="<?php echo $service['duration']; ?>"
                                        data-price="<?php echo $service['price']; ?>">
                                    <?php echo htmlspecialchars($service['name']); ?> 
                                    - ₱<?php echo number_format($service['price'], 2); ?> 
                                    (<?php echo $service['duration']; ?> min)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="appointment_date">Select Date *</label>
                        <input type="date" id="appointment_date" name="appointment_date" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="time_slot">Select Time Slot *</label>
                        <select id="time_slot" name="time_slot" class="form-control" required>
                            <option value="">Choose a time slot...</option>
                            <?php
                            // Generate time slots from 8 AM to 8 PM
                            $startTime = strtotime('8:00');
                            $endTime = strtotime('20:00');
                            while ($startTime <= $endTime) {
                                $timeSlot = date('H:i', $startTime);
                                echo '<option value="' . $timeSlot . '">' . date('g:i A', $startTime) . '</option>';
                                $startTime = strtotime('+1 hour', $startTime);
                            }
                            ?>
                        </select>
                    </div>

                    <div id="availability-message"></div>

                    <div class="form-group">
                        <label for="notes">Additional Notes (Optional)</label>
                        <textarea id="notes" name="notes" class="form-control" rows="3" 
                                  placeholder="Any special requests or notes..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-calendar-check"></i> Book Appointment
                    </button>
                </form>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Bookease. All rights reserved.</p>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
    <script>
        // Handle service selection change
        document.getElementById('service_id').addEventListener('change', function() {
            const selectedDate = document.getElementById('appointment_date').value;
            if (selectedDate) {
                loadAvailableTimeSlots(selectedDate);
            }
        });
    </script>
</body>
</html>
