<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    header('Location: auth/login.php');
    exit();
}

// Date range filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

// Fetch organizer's events statistics
$params = [$_SESSION['user_id']];
$where_conditions = ["e.organizer_id = ?"];

if ($start_date && $end_date) {
    $where_conditions[] = "e.date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date . ' 23:59:59';
}

if ($category_filter) {
    $where_conditions[] = "e.category = ?";
    $params[] = $category_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Main statistics query - CORRECTED
$stats_sql = "
    SELECT 
        COUNT(DISTINCT e.id) as total_events,
        COALESCE(SUM(b.tickets), 0) as total_tickets_sold,
        COALESCE(SUM(b.tickets * e.price), 0) as total_revenue,
        COALESCE(AVG(b.tickets * e.price), 0) as avg_revenue_per_event,
        COUNT(DISTINCT b.user_id) as unique_attendees
    FROM events e
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE $where_clause
";

$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute($params);
$stats = $stats_stmt->fetch();

// Events by category - CORRECTED
$category_sql = "
    SELECT 
        e.category,
        COUNT(*) as event_count,
        COALESCE(SUM(b.tickets), 0) as tickets_sold,
        COALESCE(SUM(b.tickets * e.price), 0) as revenue
    FROM events e
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.organizer_id = ?
    GROUP BY e.category
    ORDER BY revenue DESC
";

$category_stmt = $pdo->prepare($category_sql);
$category_stmt->execute([$_SESSION['user_id']]);
$category_stats = $category_stmt->fetchAll();

// Recent bookings
$bookings_sql = "
    SELECT 
        b.*,
        e.title as event_title,
        e.price,
        u.name as user_name,
        (b.tickets * e.price) as booking_total
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    JOIN users u ON b.user_id = u.id
    WHERE e.organizer_id = ? AND b.status = 'confirmed'
    ORDER BY b.booking_date DESC
    LIMIT 10
";

$bookings_stmt = $pdo->prepare($bookings_sql);
$bookings_stmt->execute([$_SESSION['user_id']]);
$recent_bookings = $bookings_stmt->fetchAll();

// Monthly revenue trend (last 6 months) - CORRECTED
$monthly_sql = "
    SELECT 
        DATE_FORMAT(e.date, '%Y-%m') as month,
        COUNT(DISTINCT e.id) as events_count,
        COALESCE(SUM(b.tickets), 0) as tickets_sold,
        COALESCE(SUM(b.tickets * e.price), 0) as revenue
    FROM events e
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.organizer_id = ? AND e.date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(e.date, '%Y-%m')
    ORDER BY month DESC
";

$monthly_stmt = $pdo->prepare($monthly_sql);
$monthly_stmt->execute([$_SESSION['user_id']]);
$monthly_stats = $monthly_stmt->fetchAll();

// Get categories for filter
$categories = $pdo->query("SELECT DISTINCT category FROM events WHERE category IS NOT NULL")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - EventHub</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f5ff;
            color: #2d0b47;
            line-height: 1.6;
        }

        /* ===== HEADER ===== */
        header {
            background: rgba(15, 5, 25, 0.94);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
        }

        .logo {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            text-decoration: none;
        }

        .logo i {
            color: #e040fb;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 20px;
        }

        nav a {
            color: #e0b0ff;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.02rem;
            padding: 6px 12px;
            border-radius: 8px;
            transition: all 0.25s ease;
        }

        nav a:hover,
        nav a.active {
            color: white;
            background: rgba(138, 43, 226, 0.25);
        }

        .auth-buttons {
            display: flex;
            align-items: center;
            gap: 16px;
            color: #e0b0ff;
            font-weight: 500;
        }

        .btn {
            padding: 9px 22px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.98rem;
            transition: all 0.3s ease;
            display: inline-block;
            text-align: center;
            cursor: pointer;
            border: none;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #e0b0ff;
            color: #e0b0ff;
        }

        .btn-outline:hover {
            background: rgba(224, 176, 255, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, #8a2be2, #e040fb);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(138, 43, 226, 0.4);
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid #8a2be2;
            color: #8a2be2;
        }

        .btn-secondary:hover {
            background: rgba(138, 43, 226, 0.08);
        }

        /* ===== MAIN CONTENT ===== */
        main {
            padding-top: 100px;
            padding-bottom: 3rem;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .dashboard-header h1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 2.4rem;
            color: #2d0b47;
            margin-bottom: 12px;
        }

        .dashboard-header p {
            color: #6b46c1;
            font-size: 1.15rem;
        }

        /* Card */
        .card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(138, 43, 226, 0.1);
            margin-bottom: 2.5rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.5rem;
            color: #2d0b47;
        }

        /* Filters Form */
        .filters-form {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: end;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d0b47;
        }

        .form-control {
            width: 100%;
            padding: 14px;
            border: 1px solid #d8b4fe;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #8a2be2;
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 24px;
            text-align: center;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(138, 43, 226, 0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2.2rem;
            color: #8a2be2;
            margin-bottom: 12px;
        }

        .stat-card h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            color: #8a2be2;
            margin-bottom: 8px;
        }

        .stat-card p {
            color: #555;
            font-size: 1.05rem;
        }

        /* Charts Row */
        .charts-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 28px;
            margin-bottom: 2.5rem;
        }

        .chart-container {
            background: white;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(138, 43, 226, 0.1);
            height: 400px;
            position: relative;
        }

        .chart-container h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.4rem;
            margin-bottom: 20px;
            color: #2d0b47;
        }

        /* Tables */
        .events-table {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: rgba(138, 43, 226, 0.08);
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            font-weight: 600;
            color: #2d0b47;
            font-size: 0.95rem;
        }

        tr:hover td {
            background: rgba(240, 230, 255, 0.3);
        }

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-success {
            background: rgba(34, 197, 94, 0.15);
            color: #166534;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
        }

        .empty-state i {
            color: #8a2be2;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            margin-bottom: 12px;
            color: #2d0b47;
        }

        .empty-state p {
            color: #666;
            margin-bottom: 24px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Footer */
        footer {
            background: #0f0519;
            color: #d8b4fe;
            padding: 3rem 0 2rem;
            margin-top: 3rem;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 40px;
            margin-bottom: 2.5rem;
        }

        .footer-section h3 {
            color: white;
            margin-bottom: 1.2rem;
            font-size: 1.4rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.8rem;
        }

        .footer-section a {
            color: #d8b4fe;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-section a:hover {
            color: #e0b0ff;
        }

        .social-links {
            display: flex;
            gap: 16px;
            font-size: 1.4rem;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 1.8rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            color: #a98eda;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .charts-row {
                grid-template-columns: 1fr;
            }

            .filters-form {
                flex-direction: column;
            }

            .form-group {
                min-width: 100%;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-wrap: wrap;
                gap: 15px;
            }

            nav ul {
                gap: 12px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo">
                    <i class="fas fa-ticket-alt"></i>
                    <span>EventHub</span>
                </a>
                <nav>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="dashboard_organizer.php">Dashboard</a></li>
                        <li><a href="organizer_upload.php">Create Event</a></li>
                        <li><a href="my_events.php">My Events</a></li>
                        <li><a href="reports.php" class="active">Reports</a></li>
                    </ul>
                </nav>
                <div class="auth-buttons">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="auth/logout.php" class="btn btn-primary">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="dashboard-header">
                <h1>Reports & Analytics</h1>
                <p>Track your event performance and revenue</p>
            </div>

            <!-- Filters -->
            <div class="card">
                <div class="card-header">
                    <h3>Filter Reports</h3>
                </div>
                <div class="card-body">
                    <form method="GET" class="filters-form">
                        <div class="form-group">
                            <label>Start Date</label>
                            <input type="date" name="start_date" class="form-control" 
                                   value="<?php echo htmlspecialchars($start_date); ?>">
                        </div>
                        <div class="form-group">
                            <label>End Date</label>
                            <input type="date" name="end_date" class="form-control" 
                                   value="<?php echo htmlspecialchars($end_date); ?>">
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" class="form-control">
                                <option value="">All Categories</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                            <?php echo $category_filter == $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(ucfirst($cat['category'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="reports.php" class="btn btn-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_events'] ?: 0; ?></h3>
                        <p>Total Events</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_tickets_sold'] ?: 0; ?></h3>
                        <p>Tickets Sold</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-content">
                        <h3>$<?php echo number_format($stats['total_revenue'] ?: 0, 2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['unique_attendees'] ?: 0; ?></h3>
                        <p>Unique Attendees</p>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <div class="chart-container">
                    <h3>Revenue Trend (Last 6 Months)</h3>
                    <canvas id="revenueChart" width="400" height="200"></canvas>
                </div>
                
                <div class="chart-container">
                    <h3>Performance by Category</h3>
                    <canvas id="categoryChart" width="400" height="200"></canvas>
                </div>
            </div>

            <!-- Category Performance -->
            <div class="card">
                <div class="card-header">
                    <h3>Category Performance</h3>
                </div>
                <div class="card-body">
                    <div class="events-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Events</th>
                                    <th>Tickets Sold</th>
                                    <th>Revenue</th>
                                    <th>Avg. Revenue/Event</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($category_stats as $cat): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(ucfirst($cat['category'])); ?></td>
                                        <td><?php echo $cat['event_count']; ?></td>
                                        <td><?php echo $cat['tickets_sold'] ?: 0; ?></td>
                                        <td>$<?php echo number_format($cat['revenue'] ?: 0, 2); ?></td>
                                        <td>$<?php echo $cat['event_count'] > 0 ? number_format(($cat['revenue'] ?: 0) / $cat['event_count'], 2) : '0.00'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="card">
                <div class="card-header">
                    <h3>Recent Bookings</h3>
                </div>
                <div class="card-body">
                    <?php if(count($recent_bookings) > 0): ?>
                        <div class="events-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Booking Date</th>
                                        <th>Event</th>
                                        <th>Customer</th>
                                        <th>Tickets</th>
                                        <th>Total Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recent_bookings as $booking): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y g:i A', strtotime($booking['booking_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($booking['event_title']); ?></td>
                                            <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                            <td><?php echo $booking['tickets']; ?></td>
                                            <td>$<?php echo number_format($booking['booking_total'], 2); ?></td>
                                            <td>
                                                <span class="badge badge-success">Confirmed</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-receipt fa-3x"></i>
                            <h3>No Recent Bookings</h3>
                            <p>You don't have any recent ticket bookings.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>EventHub</h3>
                    <p>Your one-stop platform for event management and ticketing solutions.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="dashboard_organizer.php">Dashboard</a></li>
                        <li><a href="organizer_upload.php">Create Event</a></li>
                        <li><a href="reports.php">Reports</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul>
                        <li><a href="help.php">Help Center</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="terms.php">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 EventHub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Revenue Trend Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: [<?php 
                    $months = [];
                    foreach($monthly_stats as $stat) {
                        $months[] = "'" . date('M Y', strtotime($stat['month'] . '-01')) . "'";
                    }
                    echo implode(', ', array_reverse($months));
                ?>],
                datasets: [{
                    label: 'Monthly Revenue',
                    data: [<?php 
                        $revenues = [];
                        foreach($monthly_stats as $stat) {
                            $revenues[] = $stat['revenue'] ?: 0;
                        }
                        echo implode(', ', array_reverse($revenues));
                    ?>],
                    borderColor: '#8a2be2',
                    backgroundColor: 'rgba(138, 43, 226, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    }
                }
            }
        });

        // Category Performance Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php 
                    $cats = [];
                    foreach($category_stats as $cat) {
                        $cats[] = "'" . ucfirst($cat['category']) . "'";
                    }
                    echo implode(', ', $cats);
                ?>],
                datasets: [{
                    data: [<?php 
                        $catRevenues = [];
                        foreach($category_stats as $cat) {
                            $catRevenues[] = $cat['revenue'] ?: 0;
                        }
                        echo implode(', ', $catRevenues);
                    ?>],
                    backgroundColor: [
                        '#8a2be2', '#e040fb', '#6a1b9a', '#d8b4fe', '#4a00e0', '#9a3bf0'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    }
                }
            }
        });
    </script>
</body>
</html>