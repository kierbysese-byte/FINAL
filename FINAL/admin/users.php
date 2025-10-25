<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    showAlert('Access denied. Admin privileges required.', 'error');
    redirect('../login.php');
}

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$userType = $_GET['type'] ?? '';

// Build query based on filters
$whereClause = '';
$params = [];

if ($search) {
    $whereClause = 'WHERE (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)';
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

if ($userType && in_array($userType, ['client', 'admin'])) {
    if ($whereClause) {
        $whereClause .= ' AND user_type = ?';
    } else {
        $whereClause = 'WHERE user_type = ?';
    }
    $params[] = $userType;
}

$sql = "SELECT * FROM users $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$users = $db->fetchAll($sql, $params);

// Get total count for pagination
$countSql = "SELECT COUNT(*) as total FROM users $whereClause";
$countParams = array_slice($params, 0, -2); // Remove limit and offset
$totalUsers = $db->fetchOne($countSql, $countParams)['total'];
$totalPages = ceil($totalUsers / $limit);

$errors = [];
$success = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_user') {
        $userId = intval($_POST['user_id'] ?? 0);
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $userType = $_POST['user_type'] ?? 'client';
        $status = $_POST['status'] ?? 'active';
        
        // Validation
        if ($userId <= 0) $errors[] = 'Invalid user ID';
        if (empty($firstName)) $errors[] = 'First name is required';
        if (empty($lastName)) $errors[] = 'Last name is required';
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!validateEmail($email)) {
            $errors[] = 'Please enter a valid email address';
        }
        if (empty($phone)) {
            $errors[] = 'Phone number is required';
        } elseif (!validatePhone($phone)) {
            $errors[] = 'Please enter a valid phone number';
        }
        
        // Check if email is already taken by another user
        if (empty($errors)) {
            $existingUser = $db->fetchOne("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $userId]);
            if ($existingUser) {
                $errors[] = 'This email is already taken by another account';
            }
        }
        
        // Update user if no errors
        if (empty($errors)) {
            try {
                $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, user_type = ?, status = ? WHERE id = ?";
                $db->query($sql, [$firstName, $lastName, $email, $phone, $userType, $status, $userId]);
                showAlert('User updated successfully!', 'success');
                redirect('users.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update user. Please try again.';
                error_log("Update user error: " . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'delete_user') {
        $userId = intval($_POST['user_id'] ?? 0);
        
        if ($userId <= 0) {
            $errors[] = 'Invalid user ID';
        } else {
            try {
                // Check if user has appointments
                $appointmentCount = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE user_id = ?", [$userId])['count'];
                
                if ($appointmentCount > 0) {
                    $errors[] = 'Cannot delete user with existing appointments. Please deactivate the account instead.';
                } else {
                    $db->query("DELETE FROM users WHERE id = ? AND user_type != 'admin'", [$userId]);
                    showAlert('User deleted successfully!', 'success');
                    redirect('users.php');
                }
            } catch (Exception $e) {
                $errors[] = 'Failed to delete user. Please try again.';
                error_log("Delete user error: " . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'reset_password') {
        $userId = intval($_POST['user_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';
        
        if ($userId <= 0) {
            $errors[] = 'Invalid user ID';
        } elseif (empty($newPassword)) {
            $errors[] = 'New password is required';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'Password must be at least 6 characters long';
        } else {
            try {
                $hashedPassword = hashPassword($newPassword);
                $db->query("UPDATE users SET password = ? WHERE id = ?", [$hashedPassword, $userId]);
                showAlert('Password reset successfully!', 'success');
                redirect('users.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to reset password. Please try again.';
                error_log("Reset password error: " . $e->getMessage());
            }
        }
    }
}

// Get user for editing
$editUser = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editUser = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$editId]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Bookease Admin</title>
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
        .search-form {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .search-form input {
            flex: 1;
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
            <a href="services.php" class="nav-link">
                <i class="fas fa-cogs"></i> Services
            </a>
            <a href="users.php" class="nav-link active">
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
            <h1>Manage Users</h1>
            <p>View and manage user accounts</p>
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

        <!-- Search and Filter -->
        <div class="search-form">
            <form method="GET" style="display: flex; gap: 1rem; width: 100%;">
                <input type="text" name="search" placeholder="Search users..." class="form-control" 
                       value="<?php echo htmlspecialchars($search); ?>">
                <select name="type" class="form-control" style="width: 150px;">
                    <option value="">All Types</option>
                    <option value="client" <?php echo $userType === 'client' ? 'selected' : ''; ?>>Clients</option>
                    <option value="admin" <?php echo $userType === 'admin' ? 'selected' : ''; ?>>Admins</option>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="users.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            </form>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="users.php" class="filter-tab <?php echo empty($userType) ? 'active' : ''; ?>">
                All Users (<?php echo $totalUsers; ?>)
            </a>
            <a href="users.php?type=client" class="filter-tab <?php echo $userType === 'client' ? 'active' : ''; ?>">
                Clients
            </a>
            <a href="users.php?type=admin" class="filter-tab <?php echo $userType === 'admin' ? 'active' : ''; ?>">
                Admins
            </a>
        </div>

        <!-- Users Table -->
        <div class="card">
            <?php if (empty($users)): ?>
                <p class="text-muted">No users found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $user['user_type']; ?>">
                                            <?php echo ucfirst($user['user_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $user['status']; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($user['created_at'], 'M j, Y'); ?></td>
                                    <td>
                                        <button onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
                                                class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" 
                                                class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                            <i class="fas fa-key"></i> Reset
                                        </button>
                                        <?php if ($user['user_type'] !== 'admin'): ?>
                                            <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" 
                                                    class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; background-color: #dc3545; border-color: #dc3545;">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        <?php endif; ?>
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
                            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $userType ? '&type=' . $userType : ''; ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $userType ? '&type=' . $userType : ''; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $userType ? '&type=' . $userType : ''; ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('editUserModal')">&times;</span>
            <h2>Edit User</h2>
            
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="editUserId">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="editFirstName">First Name *</label>
                        <input type="text" id="editFirstName" name="first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="editLastName">Last Name *</label>
                        <input type="text" id="editLastName" name="last_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="editEmail">Email Address *</label>
                    <input type="email" id="editEmail" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="editPhone">Phone Number *</label>
                    <input type="tel" id="editPhone" name="phone" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="editUserType">User Type</label>
                        <select id="editUserType" name="user_type" class="form-control">
                            <option value="client">Client</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editStatus">Status</label>
                        <select id="editStatus" name="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                
                <div style="text-align: right; margin-top: 2rem;">
                    <button type="button" onclick="closeModal('editUserModal')" class="btn btn-secondary" style="margin-right: 1rem;">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('resetPasswordModal')">&times;</span>
            <h2>Reset Password</h2>
            <p>Reset password for user: <strong id="resetUserName"></strong></p>
            
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">
                
                <div class="form-group">
                    <label for="newPassword">New Password *</label>
                    <input type="password" id="newPassword" name="new_password" class="form-control" 
                           minlength="6" required>
                    <small class="text-muted">Minimum 6 characters</small>
                </div>
                
                <div style="text-align: right; margin-top: 2rem;">
                    <button type="button" onclick="closeModal('resetPasswordModal')" class="btn btn-secondary" style="margin-right: 1rem;">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div id="deleteUserModal" class="modal">
        <div class="modal-content">
            <h2>Confirm Delete</h2>
            <p>Are you sure you want to delete the user "<span id="deleteUserName"></span>"?</p>
            <p class="text-warning">This action cannot be undone and will remove all associated data.</p>
            
            <form method="POST" id="deleteUserForm">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" id="deleteUserId">
            </form>
            
            <div style="text-align: right; margin-top: 2rem;">
                <button type="button" onclick="closeModal('deleteUserModal')" class="btn btn-secondary" style="margin-right: 1rem;">
                    Cancel
                </button>
                <button type="submit" form="deleteUserForm" class="btn btn-primary" style="background-color: #dc3545; border-color: #dc3545;">
                    <i class="fas fa-trash"></i> Delete User
                </button>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        function editUser(user) {
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editFirstName').value = user.first_name;
            document.getElementById('editLastName').value = user.last_name;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editPhone').value = user.phone;
            document.getElementById('editUserType').value = user.user_type;
            document.getElementById('editStatus').value = user.status;
            openModal('editUserModal');
        }
        
        function resetPassword(id, name) {
            document.getElementById('resetUserId').value = id;
            document.getElementById('resetUserName').textContent = name;
            openModal('resetPasswordModal');
        }
        
        function deleteUser(id, name) {
            document.getElementById('deleteUserId').value = id;
            document.getElementById('deleteUserName').textContent = name;
            openModal('deleteUserModal');
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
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
