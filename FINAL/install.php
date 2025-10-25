<?php
// Bookease Installation Script
// Run this script to set up the database and initial configuration

// Check if already installed
if (file_exists('config/installed.txt')) {
    die('Bookease is already installed. Delete config/installed.txt to reinstall.');
}

$step = $_GET['step'] ?? 1;
$errors = [];
$success = false;

// Database configuration form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 1) {
    $dbHost = $_POST['db_host'] ?? 'localhost';
    $dbName = $_POST['db_name'] ?? 'bookease_db';
    $dbUser = $_POST['db_user'] ?? 'root';
    $dbPass = $_POST['db_pass'] ?? '';
    
    // Test database connection
    try {
        $pdo = new PDO("mysql:host=$dbHost", $dbUser, $dbPass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName`");
        $pdo->exec("USE `$dbName`");
        
        // Read and execute schema
        $schema = file_get_contents('database/schema.sql');
        $statements = explode(';', $schema);
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        // Create config file
        $configContent = "<?php
// Database configuration
define('DB_HOST', '$dbHost');
define('DB_NAME', '$dbName');
define('DB_USER', '$dbUser');
define('DB_PASS', '$dbPass');
?>";
        
        file_put_contents('config/database.php', $configContent);
        
        // Create installed flag
        file_put_contents('config/installed.txt', date('Y-m-d H:i:s'));
        
        $success = true;
        $step = 2;
        
    } catch (PDOException $e) {
        $errors[] = 'Database connection failed: ' . $e->getMessage();
    }
}

// Admin account setup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 2) {
    $adminEmail = $_POST['admin_email'] ?? '';
    $adminPassword = $_POST['admin_password'] ?? '';
    $adminFirstName = $_POST['admin_first_name'] ?? '';
    $adminLastName = $_POST['admin_last_name'] ?? '';
    
    if (empty($adminEmail) || empty($adminPassword) || empty($adminFirstName) || empty($adminLastName)) {
        $errors[] = 'All fields are required';
    } else {
        try {
            require_once 'config/database.php';
            $db = new Database();
            
            $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, password = ? WHERE user_type = 'admin'";
            $db->query($sql, [$adminFirstName, $adminLastName, $adminEmail, $hashedPassword]);
            
            $success = true;
            $step = 3;
            
        } catch (Exception $e) {
            $errors[] = 'Failed to create admin account: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookease Installation</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .install-container {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
        }
        .install-step {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e1e5e9;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
        }
        .step.active {
            background: #667eea;
            color: white;
        }
        .step.completed {
            background: #28a745;
            color: white;
        }
        .step-line {
            width: 40px;
            height: 2px;
            background: #e1e5e9;
            margin-top: 19px;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h1><i class="fas fa-calendar-check"></i> Bookease Installation</h1>
            <p>Smart Appointment & Booking System</p>
        </div>

        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? ($step > 1 ? 'completed' : 'active') : ''; ?>">1</div>
            <div class="step-line"></div>
            <div class="step <?php echo $step >= 2 ? ($step > 2 ? 'completed' : 'active') : ''; ?>">2</div>
            <div class="step-line"></div>
            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</div>
        </div>

        <?php if ($step == 1): ?>
            <!-- Step 1: Database Configuration -->
            <div class="install-step">
                <h2>Database Configuration</h2>
                <p>Please provide your database connection details.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul style="margin: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="db_host">Database Host</label>
                        <input type="text" id="db_host" name="db_host" class="form-control" 
                               value="localhost" required>
                    </div>

                    <div class="form-group">
                        <label for="db_name">Database Name</label>
                        <input type="text" id="db_name" name="db_name" class="form-control" 
                               value="bookease_db" required>
                    </div>

                    <div class="form-group">
                        <label for="db_user">Database Username</label>
                        <input type="text" id="db_user" name="db_user" class="form-control" 
                               value="root" required>
                    </div>

                    <div class="form-group">
                        <label for="db_pass">Database Password</label>
                        <input type="password" id="db_pass" name="db_pass" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-database"></i> Setup Database
                    </button>
                </form>
            </div>

        <?php elseif ($step == 2): ?>
            <!-- Step 2: Admin Account Setup -->
            <div class="install-step">
                <h2>Admin Account Setup</h2>
                <p>Create your administrator account.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul style="margin: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="admin_first_name">First Name</label>
                            <input type="text" id="admin_first_name" name="admin_first_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="admin_last_name">Last Name</label>
                            <input type="text" id="admin_last_name" name="admin_last_name" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="admin_email">Email Address</label>
                        <input type="email" id="admin_email" name="admin_email" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_password">Password</label>
                        <input type="password" id="admin_password" name="admin_password" class="form-control" 
                               minlength="6" required>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-user-shield"></i> Create Admin Account
                    </button>
                </form>
            </div>

        <?php elseif ($step == 3): ?>
            <!-- Step 3: Installation Complete -->
            <div class="install-step">
                <div class="alert alert-success" style="text-align: center;">
                    <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                    <h2>Installation Complete!</h2>
                    <p>Bookease has been successfully installed and configured.</p>
                </div>

                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 5px; margin: 2rem 0;">
                    <h3>Next Steps:</h3>
                    <ul>
                        <li>Delete the <code>install.php</code> file for security</li>
                        <li>Configure your email settings in the admin panel</li>
                        <li>Add your services and customize the system</li>
                        <li>Test the booking system thoroughly</li>
                    </ul>
                </div>

                <div style="text-align: center;">
                    <a href="index.php" class="btn btn-primary" style="margin-right: 1rem;">
                        <i class="fas fa-home"></i> View Website
                    </a>
                    <a href="admin/dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                    </a>
                </div>

                <div style="margin-top: 2rem; padding: 1rem; background: #fff3cd; border-radius: 5px;">
                    <h4><i class="fas fa-exclamation-triangle"></i> Security Notice</h4>
                    <p>Please delete the <code>install.php</code> file immediately after installation for security reasons.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>
