<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    showAlert('Please login to access your profile.', 'warning');
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
$appointments = getUserAppointments($userId);

$errors = [];
$success = false;

// Create uploads directory if it doesn't exist
$uploadDir = 'uploads/profile_pictures/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    
    // Validation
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
    
    // Update profile if no errors
    if (empty($errors)) {
        try {
            $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?";
            $db->query($sql, [$firstName, $lastName, $email, $phone, $userId]);
            
            // Update session data
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            $_SESSION['user_email'] = $email;
            
            $success = true;
            showAlert('Profile updated successfully!', 'success');
            
            // Refresh user data
            $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
            
        } catch (Exception $e) {
            $errors[] = 'Failed to update profile. Please try again.';
            error_log("Profile update error: " . $e->getMessage());
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($currentPassword)) {
        $errors[] = 'Current password is required';
    } elseif (!verifyPassword($currentPassword, $user['password'])) {
        $errors[] = 'Current password is incorrect';
    }
    
    if (empty($newPassword)) {
        $errors[] = 'New password is required';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'New password must be at least 6 characters long';
    }
    
    if ($newPassword !== $confirmPassword) {
        $errors[] = 'New passwords do not match';
    }
    
    // Update password if no errors
    if (empty($errors)) {
        try {
            $hashedPassword = hashPassword($newPassword);
            $db->query("UPDATE users SET password = ? WHERE id = ?", [$hashedPassword, $userId]);
            
            $success = true;
            showAlert('Password changed successfully!', 'success');
            
        } catch (Exception $e) {
            $errors[] = 'Failed to change password. Please try again.';
            error_log("Password change error: " . $e->getMessage());
        }
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_profile_picture') {
    // Debug: Log upload attempt
    error_log("Profile picture upload attempt - User ID: $userId");
    
    if (isset($_FILES['profile_picture'])) {
        $file = $_FILES['profile_picture'];
        error_log("File upload details - Name: " . $file['name'] . ", Size: " . $file['size'] . ", Error: " . $file['error']);
        
        // Check upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE => 'File too large (exceeds upload_max_filesize)',
                UPLOAD_ERR_FORM_SIZE => 'File too large (exceeds MAX_FILE_SIZE)',
                UPLOAD_ERR_PARTIAL => 'File upload was incomplete',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
            ];
            $errorMsg = $uploadErrors[$file['error']] ?? 'Unknown upload error';
            $errors[] = "Upload failed: $errorMsg";
            error_log("Upload error: $errorMsg");
        } else {
            // Basic validation - just check if it's a file
            if ($file['size'] > 0) {
                try {
                    // Check if upload directory exists and is writable
                    if (!is_dir($uploadDir)) {
                        if (!mkdir($uploadDir, 0755, true)) {
                            throw new Exception('Failed to create upload directory');
                        }
                    }
                    
                    if (!is_writable($uploadDir)) {
                        throw new Exception('Upload directory is not writable');
                    }
                    
                    // Generate unique filename
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    if (empty($extension)) {
                        $extension = 'jpg'; // Default extension
                    }
                    $filename = 'user_' . $userId . '_' . time() . '.' . $extension;
                    $filepath = $uploadDir . $filename;
                    
                    error_log("Attempting to move file to: $filepath");
                    
                    // Move uploaded file
                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        error_log("File moved successfully to: $filepath");
                        
                        // Process and optimize the image
                        $processedPath = processProfileImage($filepath, $uploadDir, $userId);
                        error_log("Image processed, new path: $processedPath");
                        
                        // Delete old profile picture if exists
                        if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])) {
                            unlink($user['profile_picture']);
                        }
                        
                        // Update database with processed image path
                        $db->query("UPDATE users SET profile_picture = ? WHERE id = ?", [$processedPath, $userId]);
                        
                        // Update user data
                        $user['profile_picture'] = $processedPath;
                        
                        $success = true;
                        showAlert('Profile picture updated successfully!', 'success');
                    } else {
                        $errors[] = 'Failed to move uploaded file. Check directory permissions.';
                        error_log("Failed to move uploaded file from " . $file['tmp_name'] . " to " . $filepath);
                    }
                } catch (Exception $e) {
                    $errors[] = 'Failed to upload profile picture: ' . $e->getMessage();
                    error_log("Profile picture upload error: " . $e->getMessage());
                }
            } else {
                $errors[] = 'Please select a valid image file';
            }
        }
    } else {
        $errors[] = 'No file was uploaded';
        error_log("No file uploaded - \$_FILES['profile_picture'] not set");
    }
}

// Handle cropped image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_cropped_image') {
    $croppedImageData = $_POST['cropped_image'] ?? '';
    
    if (!empty($croppedImageData)) {
        try {
            // Decode base64 image data
            $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $croppedImageData));
            
            if ($imageData !== false) {
                // Generate filename for cropped image
                $filename = 'user_' . $userId . '_cropped_' . time() . '.jpg';
                $filepath = $uploadDir . $filename;
                
                // Save cropped image
                if (file_put_contents($filepath, $imageData)) {
                    // Delete old profile picture if exists
                    if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])) {
                        unlink($user['profile_picture']);
                    }
                    
                    // Update database
                    $db->query("UPDATE users SET profile_picture = ? WHERE id = ?", [$filepath, $userId]);
                    
                    // Update user data
                    $user['profile_picture'] = $filepath;
                    
                    $success = true;
                    showAlert('Profile picture updated successfully!', 'success');
                } else {
                    $errors[] = 'Failed to save cropped image. Please try again.';
                }
            } else {
                $errors[] = 'Invalid image data. Please try again.';
            }
        } catch (Exception $e) {
            $errors[] = 'Failed to save cropped image. Please try again.';
            error_log("Cropped image save error: " . $e->getMessage());
        }
    } else {
        $errors[] = 'No image data received. Please try again.';
    }
}

// Handle profile picture deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_profile_picture') {
    try {
        // Delete file if exists
        if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])) {
            unlink($user['profile_picture']);
        }
        
        // Update database
        $db->query("UPDATE users SET profile_picture = NULL WHERE id = ?", [$userId]);
        
        // Update user data
        $user['profile_picture'] = null;
        
        $success = true;
        showAlert('Profile picture removed successfully!', 'success');
    } catch (Exception $e) {
        $errors[] = 'Failed to remove profile picture. Please try again.';
        error_log("Profile picture deletion error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Bookease</title>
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
                <a href="booking.php" class="nav-link">Book Appointment</a>
                <a href="services.php" class="nav-link">Services</a>
                <a href="profile.php" class="nav-link active">Profile</a>
                <?php if (isAdmin()): ?>
                    <a href="admin/dashboard.php" class="nav-link">Admin Dashboard</a>
                <?php endif; ?>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <div class="container">
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; margin-top: 2rem;">
                <!-- Profile Information -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-user"></i> Profile Information</h3>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Profile updated successfully!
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

                    <!-- Profile Picture Section -->
                    <div class="profile-picture-section" style="margin-bottom: 2rem; text-align: center;">
                        <div class="profile-picture-container" style="margin-bottom: 1rem;">
                            <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                                <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                     alt="Profile Picture" 
                                     class="profile-picture" 
                                     style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #e1e5e9;">
                            <?php else: ?>
                                <div class="profile-picture-placeholder" 
                                     style="width: 120px; height: 120px; border-radius: 50%; background-color: #f8f9fa; border: 3px solid #e1e5e9; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                    <i class="fas fa-user" style="font-size: 3rem; color: #6c757d;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="profile-picture-actions">
                            <form method="POST" enctype="multipart/form-data" style="display: inline;">
                                <input type="hidden" name="action" value="upload_profile_picture">
                                <input type="file" id="profile_picture" name="profile_picture" 
                                       accept="image/*" style="display: none;" onchange="this.form.submit()">
                                <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('profile_picture').click()">
                                    <i class="fas fa-camera"></i> Upload Photo
                                </button>
                            </form>
                            
                            <?php if (!empty($user['profile_picture'])): ?>
                                <form method="POST" style="display: inline; margin-left: 0.5rem;" 
                                      onsubmit="return confirm('Are you sure you want to remove your profile picture?');">
                                    <input type="hidden" name="action" value="delete_profile_picture">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                        
                        <p style="font-size: 0.8rem; color: #6c757d; margin-top: 0.5rem;">
                            Any image format supported • Automatic resizing and optimization
                        </p>
                    </div>

                    <form method="POST" data-validate>
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">First Name *</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="last_name">Last Name *</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>

                    <hr style="margin: 2rem 0;">

                    <h4><i class="fas fa-lock"></i> Change Password</h4>
                    <form method="POST" data-validate>
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Current Password *</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password *</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" 
                                   minlength="6" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                   minlength="6" required>
                        </div>

                        <button type="submit" class="btn btn-secondary">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form>
                </div>

                <!-- Appointments History -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar-alt"></i> My Appointments</h3>
                    </div>

                    <?php if (empty($appointments)): ?>
                        <p class="text-muted">You have no appointments yet. <a href="booking.php">Book your first appointment</a>!</p>
                    <?php else: ?>
                        <div class="appointments-list">
                            <?php foreach ($appointments as $appointment): ?>
                                <div class="appointment-item" style="border: 1px solid #e1e5e9; border-radius: 5px; padding: 1rem; margin-bottom: 1rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                        <h4 style="margin: 0; color: #333;"><?php echo htmlspecialchars($appointment['service_name']); ?></h4>
                                        <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 0.5rem;">
                                        <div>
                                            <strong><i class="fas fa-calendar"></i> Date:</strong><br>
                                            <?php echo formatDate($appointment['appointment_date'], 'F j, Y'); ?>
                                        </div>
                                        <div>
                                            <strong><i class="fas fa-clock"></i> Time:</strong><br>
                                            <?php echo formatDate($appointment['appointment_date'], 'g:i A'); ?>
                                        </div>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                        <div>
                                            <strong><i class="fas fa-hourglass-half"></i> Duration:</strong><br>
                                            <?php echo $appointment['duration']; ?> minutes
                                        </div>
                                        <div>
                                            <strong><i class="fas fa-peso-sign"></i> Price:</strong><br>
                                            ₱<?php echo number_format($appointment['price'], 2); ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($appointment['notes']): ?>
                                        <div style="margin-top: 0.5rem;">
                                            <strong><i class="fas fa-sticky-note"></i> Notes:</strong><br>
                                            <?php echo htmlspecialchars($appointment['notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div style="margin-top: 1rem; text-align: right;">
                                        <small class="text-muted">
                                            Booked on <?php echo formatDate($appointment['created_at'], 'F j, Y \a\t g:i A'); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Bookease. All rights reserved.</p>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
    <script src="assets/js/logout-confirmation.js"></script>
</body>
</html>
