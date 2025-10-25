<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    showAlert('Access denied. Admin privileges required.', 'error');
    redirect('../login.php');
}

$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query based on status filter
$whereClause = '';
$params = [];

if ($status && in_array($status, ['pending', 'confirmed', 'cancelled', 'completed'])) {
    $whereClause = 'WHERE a.status = ?';
    $params[] = $status;
}

$sql = "SELECT a.*, s.name as service_name, s.duration, s.price, u.first_name, u.last_name, u.email, u.phone
        FROM appointments a 
        JOIN services s ON a.service_id = s.id 
        JOIN users u ON a.user_id = u.id 
        $whereClause
        ORDER BY a.appointment_date DESC 
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;

$appointments = $db->fetchAll($sql, $params);

// Get total count for pagination
$countSql = "SELECT COUNT(*) as total FROM appointments a $whereClause";
$countParams = array_slice($params, 0, -2); // Remove limit and offset
$totalAppointments = $db->fetchOne($countSql, $countParams)['total'];
$totalPages = ceil($totalAppointments / $limit);

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['appointment_id'])) {
    $appointmentId = intval($_POST['appointment_id']);
    $action = $_POST['action'];
    
    try {
        if ($action === 'update_status') {
            $newStatus = $_POST['status'];
            if (in_array($newStatus, ['pending', 'confirmed', 'cancelled', 'completed'])) {
                $db->query("UPDATE appointments SET status = ? WHERE id = ?", [$newStatus, $appointmentId]);
                showAlert('Appointment status updated successfully.', 'success');
            }
        } elseif ($action === 'edit') {
            // Handle edit - redirect to edit form
            redirect('edit-appointment.php?id=' . $appointmentId);
        } elseif ($action === 'delete') {
            // Handle delete
            $db->query("DELETE FROM appointments WHERE id = ?", [$appointmentId]);
            showAlert('Appointment deleted successfully.', 'success');
        }
        
        redirect('appointments.php' . ($status ? '?status=' . $status : ''));
    } catch (Exception $e) {
        showAlert('Failed to perform action on appointment.', 'error');
        error_log("Appointment action error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Bookease Admin</title>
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
        .filter-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .filter-tab {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            background: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .filter-tab:hover,
        .filter-tab.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        .pagination a,
        .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            text-decoration: none;
            border-radius: 5px;
        }
        .pagination a:hover {
            background: #f8f9fa;
        }
        .pagination .current {
            background: #667eea;
            color: white;
            border-color: #667eea;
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
            <a href="appointments.php" class="nav-link active">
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
            <h1>Manage Appointments</h1>
            <p>View and manage all appointments</p>
        </div>

        <?php displayAlert(); ?>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="appointments.php" class="filter-tab <?php echo empty($status) ? 'active' : ''; ?>">
                All (<?php echo $totalAppointments; ?>)
            </a>
            <a href="appointments.php?status=pending" class="filter-tab <?php echo $status === 'pending' ? 'active' : ''; ?>">
                Pending
            </a>
            <a href="appointments.php?status=confirmed" class="filter-tab <?php echo $status === 'confirmed' ? 'active' : ''; ?>">
                Confirmed
            </a>
            <a href="appointments.php?status=cancelled" class="filter-tab <?php echo $status === 'cancelled' ? 'active' : ''; ?>">
                Cancelled
            </a>
            <a href="appointments.php?status=completed" class="filter-tab <?php echo $status === 'completed' ? 'active' : ''; ?>">
                Completed
            </a>
        </div>

        <!-- Appointments Table -->
        <div class="card">
            <?php if (empty($appointments)): ?>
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
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($appointment['first_name'] . ' ' . $appointment['last_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($appointment['email']); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($appointment['phone']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($appointment['service_name']); ?><br>
                                        <small class="text-muted">₱<?php echo number_format($appointment['price'], 2); ?> • <?php echo $appointment['duration']; ?> min</small>
                                    </td>
                                    <td>
                                        <?php echo formatDate($appointment['appointment_date'], 'M j, Y'); ?><br>
                                        <small class="text-muted"><?php echo formatDate($appointment['appointment_date'], 'g:i A'); ?></small>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="form-control" style="width: auto; display: inline-block;">
                                                <option value="pending" <?php echo $appointment['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="confirmed" <?php echo $appointment['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="cancelled" <?php echo $appointment['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                <option value="completed" <?php echo $appointment['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="appointment-details.php?id=<?php echo $appointment['id']; ?>" 
                                               class="btn btn-secondary btn-sm" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm" title="Edit Appointment">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this appointment? This action cannot be undone.');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete Appointment">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo $status ? '&status=' . $status : ''; ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?><?php echo $status ? '&status=' . $status : ''; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo $status ? '&status=' . $status : ''; ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>
