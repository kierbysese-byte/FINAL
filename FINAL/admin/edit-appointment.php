<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    showAlert('Access denied. Admin privileges required.', 'error');
    redirect('../login.php');
}

$appointmentId = intval($_GET['id'] ?? 0);
$errors = [];

// Get appointment details
$appointment = $db->fetchOne("
    SELECT a.*, s.name as service_name, s.duration, s.price, u.first_name, u.last_name, u.email, u.phone
    FROM appointments a 
    JOIN services s ON a.service_id = s.id 
    JOIN users u ON a.user_id = u.id 
    WHERE a.id = ?
", [$appointmentId]);

if (!$appointment) {
    showAlert('Appointment not found.', 'error');
    redirect('appointments.php');
}

// Get all services for dropdown
$services = $db->fetchAll("SELECT * FROM services WHERE status = 'active' ORDER BY name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = intval($_POST['service_id'] ?? 0);
    $appointmentDate = sanitizeInput($_POST['appointment_date'] ?? '');
    $appointmentTime = sanitizeInput($_POST['appointment_time'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? 'pending');
    
    // Validation
    if (empty($serviceId)) {
        $errors[] = 'Service is required';
    }
    if (empty($appointmentDate)) {
        $errors[] = 'Appointment date is required';
    }
    if (empty($appointmentTime)) {
        $errors[] = 'Appointment time is required';
    }
    if (!in_array($status, ['pending', 'confirmed', 'cancelled', 'completed'])) {
        $errors[] = 'Invalid status';
    }
    
    if (empty($errors)) {
        try {
            $appointmentDateTime = $appointmentDate . ' ' . $appointmentTime . ':00';
            
            // Update appointment
            $db->query("
                UPDATE appointments 
                SET service_id = ?, appointment_date = ?, notes = ?, status = ?
                WHERE id = ?
            ", [$serviceId, $appointmentDateTime, $notes, $status, $appointmentId]);
            
            // Log audit
            logAudit($_SESSION['user_id'], 'edit_appointment', json_encode([
                'appointment_id' => $appointmentId,
                'service_id' => $serviceId,
                'datetime' => $appointmentDateTime,
                'status' => $status
            ]));
            
            showAlert('Appointment updated successfully.', 'success');
            redirect('appointments.php');
            
        } catch (Exception $e) {
            $errors[] = 'Failed to update appointment. Please try again.';
            error_log("Edit appointment error: " . $e->getMessage());
        }
    }
}

// Pre-fill form with current values
$appointmentDateTime = new DateTime($appointment['appointment_date']);
$currentDate = $appointmentDateTime->format('Y-m-d');
$currentTime = $appointmentDateTime->format('H:i');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment - Bookease Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <h2><i class="fas fa-calendar-check"></i> Bookease Admin</h2>
            </div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="appointments.php" class="nav-link">Appointments</a>
                <a href="services.php" class="nav-link">Services</a>
                <a href="users.php" class="nav-link">Users</a>
                <a href="../logout.php" class="nav-link">Logout</a>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div class="form-container">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-edit"></i> Edit Appointment</h2>
                    <p>Update appointment details</p>
                </div>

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
                        <label for="client_info">Client Information</label>
                        <div class="form-control" style="background-color: #f8f9fa; padding: 0.75rem;">
                            <strong><?php echo htmlspecialchars($appointment['first_name'] . ' ' . $appointment['last_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($appointment['email']); ?> • <?php echo htmlspecialchars($appointment['phone']); ?></small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="service_id">Service *</label>
                        <select id="service_id" name="service_id" class="form-control" required>
                            <option value="">Select a service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" 
                                        <?php echo $service['id'] == $appointment['service_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($service['name']); ?> 
                                    (<?php echo $service['duration']; ?> min - ₱<?php echo number_format($service['price'], 2); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date">Date *</label>
                            <input type="date" id="appointment_date" name="appointment_date" 
                                   class="form-control" value="<?php echo htmlspecialchars($currentDate); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="appointment_time">Time *</label>
                            <input type="time" id="appointment_time" name="appointment_time" 
                                   class="form-control" value="<?php echo htmlspecialchars($currentTime); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="pending" <?php echo $appointment['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $appointment['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="cancelled" <?php echo $appointment['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="completed" <?php echo $appointment['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" class="form-control" rows="3" 
                                  placeholder="Additional notes about the appointment"><?php echo htmlspecialchars($appointment['notes']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Appointment
                        </button>
                        <a href="appointments.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
    <style>
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
    </style>
</body>
</html>
