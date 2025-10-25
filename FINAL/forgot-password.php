<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    if (empty($email) || !validateEmail($email)) {
        $errors[] = 'Please enter a valid email address';
    } else {
        $user = $db->fetchOne("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
        if (!$user) {
            // Avoid revealing whether the email exists
            $success = true;
            showAlert('If that email is registered, you will receive a password reset link shortly.', 'info');
        } else {
            $token = createPasswordReset($user['id'], 120); // 2 hours
            if ($token) {
                $resetLink = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
                    '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . 
                    "/reset-password.php?token={$token}";

                $replacements = [
                    'first_name' => $user['first_name'],
                    'site_name' => getSetting('business_name', 'Bookease'),
                    'reset_link' => $resetLink
                ];

                // Use template 'password_reset'
                sendNotification($user['email'], 'email', 'password_reset', $replacements, 'Password Reset - Bookease', "Reset your password: {$resetLink}");
                logAudit($user['id'], 'password_reset_requested', json_encode(['email' => $email]));
                $success = true;
                showAlert('If that email is registered, you will receive a password reset link shortly.', 'info');
            } else {
                $errors[] = 'Failed to create password reset token. Please try again later.';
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
    <title>Forgot Password - Bookease</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="main-content">
        <div class="container">
            <div class="form-container">
                <div class="card-header">
                    <h2 class="card-title">Forgot Password</h2>
                    <p>Enter your email address to receive a password reset link.</p>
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

                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">Send Reset Link</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>