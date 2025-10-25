<?php
session_start();

// Check if this is a confirmed logout request
if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    // Show confirmation page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Confirm Logout - Bookease</title>
        <link rel="stylesheet" href="assets/css/style.css">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
        <style>
            .logout-confirmation {
                max-width: 400px;
                margin: 100px auto;
                text-align: center;
                padding: 2rem;
                background: white;
                border-radius: 10px;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            }
            .logout-actions {
                display: flex;
                gap: 1rem;
                justify-content: center;
                margin-top: 2rem;
            }
            .btn-logout {
                background-color: #dc3545;
                color: white;
                padding: 0.75rem 1.5rem;
                border: none;
                border-radius: 5px;
                text-decoration: none;
                display: inline-block;
                cursor: pointer;
            }
            .btn-logout:hover {
                background-color: #c82333;
            }
            .btn-cancel {
                background-color: #6c757d;
                color: white;
                padding: 0.75rem 1.5rem;
                border: none;
                border-radius: 5px;
                text-decoration: none;
                display: inline-block;
                cursor: pointer;
            }
            .btn-cancel:hover {
                background-color: #5a6268;
            }
        </style>
    </head>
    <body>
        <div class="logout-confirmation">
            <div style="font-size: 4rem; color: #dc3545; margin-bottom: 1rem;">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h2>Confirm Logout</h2>
            <p>Are you sure you want to logout from your account?</p>
            <p style="color: #6c757d; font-size: 0.9rem;">You will need to login again to access your account.</p>
            
            <div class="logout-actions">
                <a href="logout.php?confirm=yes" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Yes, Logout
                </a>
                <a href="javascript:history.back()" class="btn-cancel">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Proceed with logout
// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page with success message
header("Location: login.php?logged_out=1");
exit();
?>
