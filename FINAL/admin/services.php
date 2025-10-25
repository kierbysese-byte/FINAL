<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    showAlert('Access denied. Admin privileges required.', 'error');
    redirect('../login.php');
}

$services = $db->fetchAll("SELECT * FROM services ORDER BY name");
$errors = [];
$success = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_service') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $duration = intval($_POST['duration'] ?? 0);
        $price = floatval($_POST['price'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        
        // Validation
        if (empty($name)) $errors[] = 'Service name is required';
        if (empty($description)) $errors[] = 'Description is required';
        if ($duration <= 0) $errors[] = 'Duration must be greater than 0';
        if ($price < 0) $errors[] = 'Price cannot be negative';
        
        if (empty($errors)) {
            try {
                $sql = "INSERT INTO services (name, description, duration, price, status) VALUES (?, ?, ?, ?, ?)";
                $db->query($sql, [$name, $description, $duration, $price, $status]);
                showAlert('Service added successfully!', 'success');
                redirect('services.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to add service. Please try again.';
                error_log("Add service error: " . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'update_service') {
        $id = intval($_POST['id'] ?? 0);
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $duration = intval($_POST['duration'] ?? 0);
        $price = floatval($_POST['price'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        
        // Validation
        if ($id <= 0) $errors[] = 'Invalid service ID';
        if (empty($name)) $errors[] = 'Service name is required';
        if (empty($description)) $errors[] = 'Description is required';
        if ($duration <= 0) $errors[] = 'Duration must be greater than 0';
        if ($price < 0) $errors[] = 'Price cannot be negative';
        
        if (empty($errors)) {
            try {
                $sql = "UPDATE services SET name = ?, description = ?, duration = ?, price = ?, status = ? WHERE id = ?";
                $db->query($sql, [$name, $description, $duration, $price, $status, $id]);
                showAlert('Service updated successfully!', 'success');
                redirect('services.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update service. Please try again.';
                error_log("Update service error: " . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'delete_service') {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id <= 0) {
            $errors[] = 'Invalid service ID';
        } else {
            try {
                // Check if service has appointments
                $appointmentCount = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE service_id = ?", [$id])['count'];
                
                if ($appointmentCount > 0) {
                    $errors[] = 'Cannot delete service with existing appointments. Please deactivate it instead.';
                } else {
                    $db->query("DELETE FROM services WHERE id = ?", [$id]);
                    showAlert('Service deleted successfully!', 'success');
                    redirect('services.php');
                }
            } catch (Exception $e) {
                $errors[] = 'Failed to delete service. Please try again.';
                error_log("Delete service error: " . $e->getMessage());
            }
        }
    }
}

// Get service for editing
$editService = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editService = $db->fetchOne("SELECT * FROM services WHERE id = ?", [$editId]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - Bookease Admin</title>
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
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            position: relative;
        }
        .modal-close {
            position: absolute;
            right: 1rem;
            top: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
        }
        .modal-close:hover {
            color: #333;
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
            <a href="services.php" class="nav-link active">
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
            <h1>Manage Services</h1>
            <p>Add, edit, and manage your services</p>
            <button onclick="openModal('serviceModal')" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Service
            </button>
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

        <!-- Services Table -->
        <div class="card">
            <?php if (empty($services)): ?>
                <p class="text-muted">No services found. <a href="#" onclick="openModal('serviceModal')">Add your first service</a>.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Duration</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($service['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($service['description']); ?></td>
                                    <td><?php echo $service['duration']; ?> min</td>
                                    <td>₱<?php echo number_format($service['price'], 2); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $service['status']; ?>">
                                            <?php echo ucfirst($service['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button onclick="editService(<?php echo htmlspecialchars(json_encode($service)); ?>)" 
                                                class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button onclick="deleteService(<?php echo $service['id']; ?>, '<?php echo htmlspecialchars($service['name']); ?>')" 
                                                class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; background-color: #dc3545; border-color: #dc3545;">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add/Edit Service Modal -->
    <div id="serviceModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('serviceModal')">&times;</span>
            <h2 id="modalTitle">Add New Service</h2>
            
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="add_service" id="formAction">
                <input type="hidden" name="id" value="" id="serviceId">
                
                <div class="form-group">
                    <label for="name">Service Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="duration">Duration (minutes) *</label>
                        <input type="number" id="duration" name="duration" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="price">Price ($) *</label>
                        <input type="number" id="price" name="price" class="form-control" min="0" step="0.01" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                
                <div style="text-align: right; margin-top: 2rem;">
                    <button type="button" onclick="closeModal('serviceModal')" class="btn btn-secondary" style="margin-right: 1rem;">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Service
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h2>Confirm Delete</h2>
            <p>Are you sure you want to delete the service "<span id="deleteServiceName"></span>"?</p>
            <p class="text-warning">This action cannot be undone.</p>
            
            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="delete_service">
                <input type="hidden" name="id" id="deleteServiceId">
            </form>
            
            <div style="text-align: right; margin-top: 2rem;">
                <button type="button" onclick="closeModal('deleteModal')" class="btn btn-secondary" style="margin-right: 1rem;">
                    Cancel
                </button>
                <button type="submit" form="deleteForm" class="btn btn-primary" style="background-color: #dc3545; border-color: #dc3545;">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        function editService(service) {
            document.getElementById('modalTitle').textContent = 'Edit Service';
            document.getElementById('formAction').value = 'update_service';
            document.getElementById('serviceId').value = service.id;
            document.getElementById('name').value = service.name;
            document.getElementById('description').value = service.description;
            document.getElementById('duration').value = service.duration;
            document.getElementById('price').value = service.price;
            document.getElementById('status').value = service.status;
            openModal('serviceModal');
        }
        
        function deleteService(id, name) {
            document.getElementById('deleteServiceId').value = id;
            document.getElementById('deleteServiceName').textContent = name;
            openModal('deleteModal');
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Reset form if it's the service modal
            if (modalId === 'serviceModal') {
                document.getElementById('modalTitle').textContent = 'Add New Service';
                document.getElementById('formAction').value = 'add_service';
                document.getElementById('serviceId').value = '';
                document.querySelector('#serviceModal form').reset();
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    closeModal(modal.id);
                }
            });
        }
    </script>
</body>
</html>
