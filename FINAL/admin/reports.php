<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    showAlert('Access denied. Admin privileges required.', 'error');
    redirect('../login.php');
}

// Get filter parameters
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today
$reportType = $_GET['report_type'] ?? 'appointments';

// Validate dates
if ($startDate > $endDate) {
    $startDate = $endDate;
}

$reports = [];
$chartData = [];

// Generate reports based on type
if ($reportType === 'appointments') {
    // Appointment statistics
    $sql = "SELECT 
                COUNT(*) as total_appointments,
                SUM(CASE WHEN a.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(s.price) as total_revenue
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            WHERE DATE(a.appointment_date) BETWEEN ? AND ?";
    
    $reports['summary'] = $db->fetchOne($sql, [$startDate, $endDate]);
    
    // Daily appointments chart data
    $sql = "SELECT 
                DATE(appointment_date) as date,
                COUNT(*) as count,
                SUM(s.price) as revenue
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            WHERE DATE(a.appointment_date) BETWEEN ? AND ?
            GROUP BY DATE(appointment_date)
            ORDER BY date";
    
    $dailyData = $db->fetchAll($sql, [$startDate, $endDate]);
    
    // Convert to chart format
    $chartData['labels'] = [];
    $chartData['appointments'] = [];
    $chartData['revenue'] = [];
    
    foreach ($dailyData as $row) {
        $chartData['labels'][] = date('M j', strtotime($row['date']));
        $chartData['appointments'][] = intval($row['count']);
        $chartData['revenue'][] = floatval($row['revenue']);
    }
    
    // Top services
    $sql = "SELECT 
                s.name,
                COUNT(*) as bookings,
                SUM(s.price) as revenue
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            WHERE DATE(a.appointment_date) BETWEEN ? AND ?
            GROUP BY s.id, s.name
            ORDER BY bookings DESC
            LIMIT 10";
    
    $reports['top_services'] = $db->fetchAll($sql, [$startDate, $endDate]);
    
} elseif ($reportType === 'revenue') {
    // Revenue analysis
    $sql = "SELECT 
                SUM(s.price) as total_revenue,
                AVG(s.price) as avg_appointment_value,
                COUNT(*) as total_appointments
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            WHERE DATE(a.appointment_date) BETWEEN ? AND ?
            AND a.status IN ('confirmed', 'completed')";
    
    $reports['revenue'] = $db->fetchOne($sql, [$startDate, $endDate]);
    
    // Monthly revenue trend
    $sql = "SELECT 
                DATE_FORMAT(appointment_date, '%Y-%m') as month,
                SUM(s.price) as revenue,
                COUNT(*) as appointments
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            WHERE DATE(a.appointment_date) BETWEEN ? AND ?
            AND a.status IN ('confirmed', 'completed')
            GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
            ORDER BY month";
    
    $monthlyData = $db->fetchAll($sql, [$startDate, $endDate]);
    
    $chartData['labels'] = [];
    $chartData['revenue'] = [];
    $chartData['appointments'] = [];
    
    foreach ($monthlyData as $row) {
        $chartData['labels'][] = date('M Y', strtotime($row['month'] . '-01'));
        $chartData['revenue'][] = floatval($row['revenue']);
        $chartData['appointments'][] = intval($row['appointments']);
    }
    
} elseif ($reportType === 'customers') {
    // Customer analysis
    $sql = "SELECT 
                COUNT(DISTINCT u.id) as total_customers,
                COUNT(DISTINCT CASE WHEN a.appointment_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN u.id END) as active_customers,
                AVG(customer_stats.appointment_count) as avg_appointments_per_customer
            FROM users u
            LEFT JOIN appointments a ON u.id = a.user_id
            LEFT JOIN (
                SELECT user_id, COUNT(*) as appointment_count
                FROM appointments
                GROUP BY user_id
            ) customer_stats ON u.id = customer_stats.user_id
            WHERE u.user_type = 'client'";
    
    $reports['customers'] = $db->fetchOne($sql);
    
    // Top customers by appointments
    $sql = "SELECT 
                u.first_name,
                u.last_name,
                u.email,
                COUNT(*) as appointment_count,
                SUM(s.price) as total_spent
            FROM appointments a 
            JOIN users u ON a.user_id = u.id
            JOIN services s ON a.service_id = s.id 
            WHERE DATE(a.appointment_date) BETWEEN ? AND ?
            GROUP BY u.id
            ORDER BY appointment_count DESC
            LIMIT 10";
    
    $reports['top_customers'] = $db->fetchAll($sql, [$startDate, $endDate]);
}

// Export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="bookease_report_' . $reportType . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    if ($reportType === 'appointments') {
        fputcsv($output, ['Date', 'Appointments', 'Revenue']);
        foreach ($dailyData as $row) {
            fputcsv($output, [
                $row['date'],
                $row['count'],
                '₱' . number_format($row['revenue'], 2)
            ]);
        }
    } elseif ($reportType === 'revenue') {
        fputcsv($output, ['Month', 'Revenue', 'Appointments']);
        foreach ($monthlyData as $row) {
            fputcsv($output, [
                $row['month'],
                '₱' . number_format($row['revenue'], 2),
                $row['appointments']
            ]);
        }
    } elseif ($reportType === 'customers') {
        fputcsv($output, ['Name', 'Email', 'Appointments', 'Total Spent']);
        foreach ($reports['top_customers'] as $row) {
            fputcsv($output, [
                $row['first_name'] . ' ' . $row['last_name'],
                $row['email'],
                $row['appointment_count'],
                '₱' . number_format($row['total_spent'], 2)
            ]);
        }
    }
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Bookease Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .report-filters {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        .chart-container {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .chart-wrapper {
            position: relative;
            height: 400px;
        }
        .report-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .report-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .report-tab {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            background: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .report-tab:hover,
        .report-tab.active {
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
            <a href="appointments.php" class="nav-link">
                <i class="fas fa-calendar-alt"></i> Appointments
            </a>
            <a href="services.php" class="nav-link">
                <i class="fas fa-cogs"></i> Services
            </a>
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="reports.php" class="nav-link active">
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
            <h1>Reports & Analytics</h1>
            <p>Generate and view business reports</p>
        </div>

        <!-- Report Filters -->
        <div class="report-filters">
            <form method="GET" style="display: flex; gap: 1rem; align-items: end; flex-wrap: wrap;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="report_type">Report Type</label>
                    <select id="report_type" name="report_type" class="form-control" onchange="this.form.submit()">
                        <option value="appointments" <?php echo $reportType === 'appointments' ? 'selected' : ''; ?>>Appointments</option>
                        <option value="revenue" <?php echo $reportType === 'revenue' ? 'selected' : ''; ?>>Revenue</option>
                        <option value="customers" <?php echo $reportType === 'customers' ? 'selected' : ''; ?>>Customers</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" 
                           value="<?php echo $startDate; ?>">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" 
                           value="<?php echo $endDate; ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Generate Report
                </button>
                
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" 
                   class="btn btn-secondary">
                    <i class="fas fa-download"></i> Export CSV
                </a>
            </form>
        </div>

        <!-- Report Tabs -->
        <div class="report-tabs">
            <a href="?report_type=appointments&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" 
               class="report-tab <?php echo $reportType === 'appointments' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Appointments
            </a>
            <a href="?report_type=revenue&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" 
               class="report-tab <?php echo $reportType === 'revenue' ? 'active' : ''; ?>">
                <i class="fas fa-peso-sign"></i> Revenue
            </a>
            <a href="?report_type=customers&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" 
               class="report-tab <?php echo $reportType === 'customers' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Customers
            </a>
        </div>

        <?php if ($reportType === 'appointments'): ?>
            <!-- Appointments Report -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reports['summary']['total_appointments'] ?? 0; ?></div>
                    <div class="stat-label">Total Appointments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reports['summary']['confirmed'] ?? 0; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reports['summary']['pending'] ?? 0; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reports['summary']['cancelled'] ?? 0; ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">₱<?php echo number_format($reports['summary']['total_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>

            <div class="chart-container">
                <h3>Daily Appointments & Revenue</h3>
                <div class="chart-wrapper">
                    <canvas id="appointmentsChart"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Top Services</h3>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Bookings</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports['top_services'] as $service): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($service['name']); ?></td>
                                    <td><?php echo $service['bookings']; ?></td>
                                    <td>₱<?php echo number_format($service['revenue'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($reportType === 'revenue'): ?>
            <!-- Revenue Report -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">₱<?php echo number_format($reports['revenue']['total_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">₱<?php echo number_format($reports['revenue']['avg_appointment_value'] ?? 0, 2); ?></div>
                    <div class="stat-label">Avg Appointment Value</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reports['revenue']['total_appointments'] ?? 0; ?></div>
                    <div class="stat-label">Total Appointments</div>
                </div>
            </div>

            <div class="chart-container">
                <h3>Monthly Revenue Trend</h3>
                <div class="chart-wrapper">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

        <?php elseif ($reportType === 'customers'): ?>
            <!-- Customers Report -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reports['customers']['total_customers'] ?? 0; ?></div>
                    <div class="stat-label">Total Customers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reports['customers']['active_customers'] ?? 0; ?></div>
                    <div class="stat-label">Active (30 days)</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($reports['customers']['avg_appointments_per_customer'] ?? 0, 1); ?></div>
                    <div class="stat-label">Avg Appointments/Customer</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Top Customers</h3>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Appointments</th>
                                <th>Total Spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports['top_customers'] as $customer): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                    <td><?php echo $customer['appointment_count']; ?></td>
                                    <td>₱<?php echo number_format($customer['total_spent'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        // Chart.js configuration
        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        };

        <?php if ($reportType === 'appointments' && !empty($chartData['labels'])): ?>
        // Appointments Chart
        const appointmentsCtx = document.getElementById('appointmentsChart').getContext('2d');
        new Chart(appointmentsCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartData['labels']); ?>,
                datasets: [{
                    label: 'Appointments',
                    data: <?php echo json_encode($chartData['appointments']); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.1
                }, {
                    label: 'Revenue ($)',
                    data: <?php echo json_encode($chartData['revenue']); ?>,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.1,
                    yAxisID: 'y1'
                }]
            },
            options: {
                ...chartOptions,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });
        <?php endif; ?>

        <?php if ($reportType === 'revenue' && !empty($chartData['labels'])): ?>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chartData['labels']); ?>,
                datasets: [{
                    label: 'Revenue ($)',
                    data: <?php echo json_encode($chartData['revenue']); ?>,
                    backgroundColor: '#667eea',
                    borderColor: '#667eea',
                    borderWidth: 1
                }]
            },
            options: chartOptions
        });
        <?php endif; ?>
    </script>
</body>
</html>
