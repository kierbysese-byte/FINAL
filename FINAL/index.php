<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userType = $_SESSION['user_type'] ?? 'guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookease - Smart Appointment & Booking System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Crimson+Text:wght@400;600;700&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <h2><i class="fas fa-calendar-check"></i> Bookease</h2>
            </div>
            <button class="mobile-menu-toggle" aria-label="Toggle navigation menu" aria-expanded="false">
                <i class="fas fa-bars"></i>
            </button>
            <div class="nav-menu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="booking.php" class="nav-link">Book Appointment</a>
                <a href="services.php" class="nav-link">Services</a>
                <?php if ($isLoggedIn): ?>
                    <a href="profile.php" class="nav-link">Profile</a>
                    <?php if ($userType === 'admin'): ?>
                        <a href="admin/dashboard.php" class="nav-link">Admin Dashboard</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link">Login</a>
                    <a href="register.php" class="nav-link">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <section class="hero">
            <div class="hero-content">
                <h1>Smart Appointment & Booking System</h1>
                <p>Streamline your scheduling with our easy-to-use booking platform. Book appointments 24/7 with real-time confirmations.</p>
                <div class="hero-buttons">
                    <a href="booking.php" class="btn btn-primary">Book Now</a>
                    <a href="services.php" class="btn btn-secondary">View Services</a>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h2>Why Choose Bookease?</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <i class="fas fa-clock"></i>
                        <h3>24/7 Booking</h3>
                        <p>Book appointments anytime, anywhere with our web-based portal</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-bell"></i>
                        <h3>Smart Notifications</h3>
                        <p>Get email and SMS confirmations for all your bookings</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-mobile-alt"></i>
                        <h3>Mobile Friendly</h3>
                        <p>Responsive design that works on any device</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-shield-alt"></i>
                        <h3>Secure & Reliable</h3>
                        <p>Your data is protected with enterprise-grade security</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Bookease. All rights reserved.</p>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
</body>
</html>
