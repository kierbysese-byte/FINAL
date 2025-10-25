<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$services = getServices();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services - Bookease</title>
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
                <a href="services.php" class="nav-link active">Services</a>
                <?php if (isLoggedIn()): ?>
                    <a href="profile.php" class="nav-link">Profile</a>
                    <?php if (isAdmin()): ?>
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
        <section class="hero" style="padding: 2rem 0;">
            <div class="container">
                <h1>Our Services</h1>
                <p>Choose from our wide range of professional services</p>
            </div>
        </section>

        <section class="services-section" style="padding: 4rem 0; background-color: white;">
            <div class="container">
                <div class="services-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                    <?php foreach ($services as $service): ?>
                        <div class="service-card" style="background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); padding: 2rem; text-align: center; transition: transform 0.3s ease;">
                            <div class="service-icon" style="font-size: 3rem; color: #667eea; margin-bottom: 1rem;">
                                <?php
                                $icons = [
                                    'Haircut' => 'fas fa-cut',
                                    'Hair Color' => 'fas fa-palette',
                                    'Manicure' => 'fas fa-hand-paper',
                                    'Pedicure' => 'fas fa-shoe-prints',
                                    'Facial Treatment' => 'fas fa-spa',
                                    'Massage Therapy' => 'fas fa-hands',
                                    'Consultation' => 'fas fa-comments'
                                ];
                                $icon = $icons[$service['name']] ?? 'fas fa-star';
                                ?>
                                <i class="<?php echo $icon; ?>"></i>
                            </div>
                            <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color: #333;"><?php echo htmlspecialchars($service['name']); ?></h3>
                            <p style="color: #666; margin-bottom: 1.5rem; line-height: 1.6;"><?php echo htmlspecialchars($service['description']); ?></p>
                            <div class="service-details" style="margin-bottom: 1.5rem;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                    <span><i class="fas fa-clock"></i> Duration:</span>
                                    <span><strong><?php echo $service['duration']; ?> minutes</strong></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span><i class="fas fa-peso-sign"></i> Price:</span>
                                    <span><strong>₱<?php echo number_format($service['price'], 2); ?></strong></span>
                                </div>
                            </div>
                            <a href="booking.php?service=<?php echo $service['id']; ?>" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-calendar-plus"></i> Book Now
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="cta-section" style="padding: 4rem 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-align: center;">
            <div class="container">
                <h2 style="font-size: 2.5rem; margin-bottom: 1rem;">Ready to Book?</h2>
                <p style="font-size: 1.2rem; margin-bottom: 2rem; opacity: 0.9;">Choose your service and book your appointment today!</p>
                <a href="booking.php" class="btn btn-primary" style="background-color: #ffd700; color: #333;">
                    <i class="fas fa-calendar-check"></i> Book Appointment
                </a>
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
