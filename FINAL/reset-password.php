<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$token = $_GET['token'] ?? '';
$errors = [];
$success = false;

if (empty($token)) {
    $errors[] = 'Invalid or missing token.';
} else {
    $row = $db->fetchOne("SELECT * FROM password_resets WHERE token = ? AND used = 0", [$token]);
    if (!$row) {
        $errors[] = 'Invalid or expired token.';
    } else {
        if (strtotime($row['expires_at']) < time()) {
            $errors[] = 'This token has expired.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($newPassword) || strlen($newPassword) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }
    if ($newPassword !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $hashed = hashPassword($newPassword);
            $db->query("UPDATE users SET password = ? WHERE id = ?", [$hashed, $row['user_id']]);
            $db->query("UPDATE password_resets SET used = 1 WHERE id = ?", [$row['id']]);
            logAudit($row['user_id'], 'password_reset_completed', json_encode(['reset_id' => $row['id']]));
            showAlert('Password has been reset. You may now login with your new password.', 'success');
            $success = true;
        } catch (Exception $e) {
            $errors[] = 'Failed to reset password. Please try again.';
            error_log('Password reset error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Bookease</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="main-content">
        <div class="container">
            <div class="form-container">
                <div class="card-header">
                    <h2 class="card-title">Reset Password</h2>
                    <p>Set a new password for your account.</p>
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

                <?php if (!$success && empty($errors)): ?>
                    <form method="POST">
                        <div class="form-group">
                            <label for="new_password">New Password *</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Reset Password</button>
                    </form>
                <?php else: ?>
                    <p><a href="login.php">Return to login</a></p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>