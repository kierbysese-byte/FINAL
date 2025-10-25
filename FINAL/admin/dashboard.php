<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    showAlert('Access denied. Admin privileges required.', 'error');
    redirect('../login.php');
}

$stats = getAppointmentStats();
$recentAppointments = getAllAppointments(10);
$services = getServices();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bookease</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Crimson+Text:wght@400;600;700&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="admin-sidebar">
        <div style="padding: 0 2rem; margin-bottom: 2rem;">
            <h2 style="color: #ffd700; margin: 0;"><i class="fas fa-calendar-check"></i> Bookease Admin</h2>
        </div>
        
        <nav>
            <a href="dashboard.php" class="nav-link active">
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
            <a href="settings.php" class="nav-link">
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
            <h1>Dashboard Overview</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
        </div>

        <?php displayAlert(); ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Appointments</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['today']; ?></div>
                <div class="stat-label">Today's Appointments</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['confirmed']; ?></div>
                <div class="stat-label">Confirmed</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['cancelled']; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-clock"></i> Recent Appointments</h3>
                <a href="appointments.php" class="btn btn-primary">View All</a>
            </div>
            
            <?php if (empty($recentAppointments)): ?>
                <p class="text-muted">No appointments found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                                <tr>
                                <th>Client</th>
                                <th>Service</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAppointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($appointment['first_name'] . ' ' . $appointment['last_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($appointment['email']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($appointment['service_name']); ?><br>
                                        <small class="text-muted">₱<?php echo number_format($appointment['price'], 2); ?></small>
                                    </td>
                                    <td>
                                        <?php echo formatDate($appointment['appointment_date'], 'M j, Y'); ?><br>
                                        <small class="text-muted"><?php echo formatDate($appointment['appointment_date'], 'g:i A'); ?></small>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </td>
                                    <!-- Actions column removed -->
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <a href="appointments.php?status=pending" class="btn btn-primary">
                    <i class="fas fa-clock"></i> View Pending Appointments
                </a>
                <a href="services.php" class="btn btn-secondary">
                    <i class="fas fa-plus"></i> Add New Service
                </a>
                <a href="reports.php" class="btn btn-secondary">
                    <i class="fas fa-chart-line"></i> Generate Reports
                </a>
                <a href="settings.php" class="btn btn-secondary">
                    <i class="fas fa-cog"></i> System Settings
                </a>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>
