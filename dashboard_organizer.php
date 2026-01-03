<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    header('Location: auth/login.php');
    exit();
}

// Fetch organizer's events
$stmt = $pdo->prepare("SELECT * FROM events WHERE organizer_id = ? ORDER BY date DESC");
$stmt->execute([$_SESSION['user_id']]);
$events = $stmt->fetchAll();

// Fetch event statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_events,
        SUM(CASE WHEN date > NOW() THEN 1 ELSE 0 END) as active_events,
        SUM(total_tickets - available_tickets) as tickets_sold,
        SUM((total_tickets - available_tickets) * price) as total_revenue
    FROM events 
    WHERE organizer_id = ?
");
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch();

// Get organizer's recently ended events (last 6 hours)
$recently_ended_sql = "
    SELECT e.*, 
           COUNT(b.id) as bookings_count,
           SUM(b.tickets) as tickets_sold
    FROM events e 
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.organizer_id = ? 
    AND e.date BETWEEN DATE_SUB(NOW(), INTERVAL 6 HOUR) AND NOW()
    AND e.status = 'active'
    GROUP BY e.id
    ORDER BY e.date DESC
    LIMIT 5
";
$recently_ended_stmt = $pdo->prepare($recently_ended_sql);
$recently_ended_stmt->execute([$_SESSION['user_id']]);
$recently_ended_events = $recently_ended_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard - EventHub</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f8f5ff; color: #2d0b47; line-height: 1.6; }
        header { background: rgba(15, 5, 25, 0.94); backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        .header-content { display: flex; justify-content: space-between; align-items: center; padding: 16px 0; }
        .logo { font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 1.8rem; display: flex; align-items: center; gap: 10px; color: white; text-decoration: none; }
        .logo i { color: #e040fb; }
        nav ul { display: flex; list-style: none; gap: 20px; }
        nav a { color: #e0b0ff; text-decoration: none; font-weight: 600; font-size: 1.02rem; padding: 6px 12px; border-radius: 8px; transition: all 0.25s ease; }
        nav a:hover, nav a.active { color: white; background: rgba(138, 43, 226, 0.25); }
        .auth-buttons { display: flex; align-items: center; gap: 16px; color: #e0b0ff; font-weight: 500; }
        .btn { padding: 9px 22px; border-radius: 10px; font-weight: 600; text-decoration: none; font-size: 0.98rem; transition: all 0.3s ease; display: inline-block; text-align: center; cursor: pointer; border: none; }
        .btn-outline { background: transparent; border: 2px solid #e0b0ff; color: #e0b0ff; }
        .btn-outline:hover { background: rgba(224, 176, 255, 0.15); }
        .btn-primary { background: linear-gradient(135deg, #8a2be2, #e040fb); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(138,43,226,0.4); }
        .btn-secondary { background: transparent; border: 2px solid #8a2be2; color: #8a2be2; }
        .btn-secondary:hover { background: rgba(138, 43, 226, 0.08); }
        .btn-small { padding: 6px 12px; font-size: 0.9rem; }
        main { padding-top: 100px; padding-bottom: 3rem; }
        .dashboard-header { text-align: center; margin-bottom: 2.5rem; }
        .dashboard-header h1 { font-family: 'Montserrat', sans-serif; font-size: 2.4rem; color: #2d0b47; margin-bottom: 12px; }
        .dashboard-header p { color: #6b46c1; font-size: 1.15rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; margin-bottom: 2.5rem; }
        .stat-card { background: white; border-radius: 18px; padding: 24px; text-align: center; box-shadow: 0 6px 20px rgba(0,0,0,0.08); border: 1px solid rgba(138, 43, 226, 0.1); transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-family: 'Montserrat', sans-serif; font-size: 2.2rem; color: #8a2be2; margin-bottom: 10px; }
        .stat-card p { color: #555; font-size: 1.1rem; }
        .dashboard-content { display: grid; grid-template-columns: 2fr 1fr; gap: 28px; }
        .card { background: rgba(255,255,255,0.8); backdrop-filter: blur(10px); border-radius: 18px; padding: 30px; box-shadow: 0 6px 25px rgba(0,0,0,0.1); border: 1px solid rgba(138, 43, 226, 0.1); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .card-header h3 { font-family: 'Montserrat', sans-serif; font-size: 1.5rem; color: #2d0b47; }
        .events-list { display: flex; flex-direction: column; gap: 20px; }
        .event-item { display: flex; gap: 20px; padding: 20px; border-radius: 16px; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.06); transition: box-shadow 0.3s ease; }
        .event-item:hover { box-shadow: 0 6px 18px rgba(138, 43, 226, 0.15); }
        .event-image { width: 120px; height: 120px; border-radius: 12px; overflow: hidden; flex-shrink: 0; background: #f0e6ff; display: flex; align-items: center; justify-content: center; }
        .event-image img { width: 100%; height: 100%; object-fit: cover; }
        .event-image i { font-size: 2.5rem; color: #8a2be2; }
        .event-info { flex: 1; }
        .event-info h4 { font-size: 1.25rem; margin-bottom: 12px; color: #2d0b47; }
        .event-info p { color: #666; margin-bottom: 8px; display: flex; align-items: center; gap: 8px; font-size: 0.95rem; }
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-bottom: 15px; display: inline-block; }
        .badge-success { background: rgba(34, 197, 94, 0.15); color: #166534; }
        .badge-warning { background: rgba(234, 179, 8, 0.15); color: #92400e; }
        .badge-secondary { background: rgba(107, 114, 128, 0.15); color: #4b5563; }
        .badge-info { background: rgba(59, 130, 246, 0.15); color: #1e40af; }
        .action-buttons { display: flex; gap: 10px; margin-top: 10px; }
        .recently-ended-item { border-left: 4px solid #10b981; }
        .time-ago { font-size: 0.85rem; color: #6b7280; font-style: italic; }
        .revenue-info { background: #f0fdf4; padding: 8px 12px; border-radius: 8px; margin-top: 8px; text-align: center; }
        .revenue-info strong { color: #059669; font-size: 1.1rem; }
        .empty-state { text-align: center; padding: 3rem 2rem; }
        .empty-state i { color: #8a2be2; margin-bottom: 20px; }
        .empty-state h3 { font-family: 'Montserrat', sans-serif; font-size: 1.8rem; margin-bottom: 12px; color: #2d0b47; }
        .empty-state p { color: #666; margin-bottom: 24px; max-width: 600px; margin-left: auto; margin-right: auto; }
        .quick-actions h3 { font-family: 'Montserrat', sans-serif; font-size: 1.5rem; margin-bottom: 20px; color: #2d0b47; }
        .actions-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .action-card { background: white; border-radius: 16px; padding: 24px 20px; text-align: center; text-decoration: none; color: #2d0b47; box-shadow: 0 4px 12px rgba(0,0,0,0.06); transition: all 0.3s ease; border: 1px solid #f0e6ff; }
        .action-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(138, 43, 226, 0.2); border-color: #d8b4fe; }
        .action-card i { font-size: 2.2rem; color: #8a2be2; margin-bottom: 14px; }
        .action-card span { font-weight: 600; font-size: 1.05rem; }
        footer { background: #0f0519; color: #d8b4fe; padding: 3rem 0 2rem; margin-top: 3rem; }
        .footer-content { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 40px; margin-bottom: 2.5rem; }
        .footer-section h3 { color: white; margin-bottom: 1.2rem; font-size: 1.4rem; }
        .footer-section ul { list-style: none; }
        .footer-section ul li { margin-bottom: 0.8rem; }
        .footer-section a { color: #d8b4fe; text-decoration: none; transition: color 0.2s; }
        .footer-section a:hover { color: #e0b0ff; }
        .footer-bottom { text-align: center; padding-top: 1.8rem; border-top: 1px solid rgba(255,255,255,0.08); color: #a98eda; }
        @media (max-width: 992px) { .dashboard-content { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .event-item { flex-direction: column; } .event-image { width: 100%; height: 180px; } .header-content { flex-wrap: wrap; gap: 15px; } nav ul { gap: 12px; } .actions-grid { grid-template-columns: 1fr; } }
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
                        <li><a href="dashboard_organizer.php" class="active">Dashboard</a></li>
                        <li><a href="organizer_upload.php">Create Event</a></li>
                        <li><a href="my_events.php">My Events</a></li>
                        <li><a href="reports.php">Reports</a></li>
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
                <h1>Organizer Dashboard</h1>
                <p>Manage your events and track performance</p>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $stats['total_events'] ?? 0; ?></h3>
                    <p>Total Events</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['active_events'] ?? 0; ?></h3>
                    <p>Active Events</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['tickets_sold'] ?? 0; ?></h3>
                    <p>Tickets Sold</p>
                </div>
                <div class="stat-card">
                    <h3>$<?php echo number_format($stats['total_revenue'] ?? 0, 2); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>

            <div class="dashboard-content">
                <div class="card">
                    <div class="card-header">
                        <h3>My Recent Events</h3>
                        <a href="organizer_upload.php" class="btn btn-primary">Create New Event</a>
                    </div>
                    <div class="card-body">
                        <?php if (count($events) > 0): ?>
                            <div class="events-list">
                                <?php foreach (array_slice($events, 0, 5) as $event): 
                                    $event_start = strtotime($event['date']);
                                    $is_ongoing = $event_start <= time() && (time() < $event_start + 3600); // Assume 1-hour duration
                                    $is_completed = $event_start + 3600 <= time();
                                ?>
                                    <div class="event-item">
                                        <div class="event-image">
                                            <?php if (!empty($event['image_path'])): ?>
                                                <img src="<?php echo htmlspecialchars($event['image_path']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
                                            <?php else: ?>
                                                <i class="fas fa-<?php 
                                                    $icons = ['concert' => 'music', 'conference' => 'users', 'workshop' => 'lightbulb', 'sports' => 'running', 'festival' => 'glass-cheers', 'other' => 'calendar'];
                                                    echo $icons[$event['category']] ?? 'calendar';
                                                ?>"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="event-info">
                                            <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                            <p><i class="fas fa-calendar"></i> <?php echo date('M j, Y g:i A', $event_start); ?></p>
                                            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['venue']); ?></p>
                                            <p><i class="fas fa-ticket-alt"></i> <?php echo ($event['total_tickets'] - $event['available_tickets']); ?>/<?php echo $event['total_tickets']; ?> sold</p>
                                            <p><i class="fas fa-dollar-sign"></i> Revenue: $<?php echo number_format(($event['total_tickets'] - $event['available_tickets']) * $event['price'], 2); ?></p>
                                            <span class="badge badge-<?php 
                                                if ($event_start > time()) echo 'success';
                                                elseif ($is_ongoing) echo 'warning';
                                                else echo 'secondary';
                                            ?>">
                                                <?php 
                                                if ($event_start > time()) echo 'Upcoming';
                                                elseif ($is_ongoing) echo 'Ongoing';
                                                else echo 'Completed';
                                                ?>
                                            </span>
                                            <div class="action-buttons">
                                                <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-small">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="event_details.php?id=<?php echo $event['id']; ?>" class="btn btn-small">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($events) > 5): ?>
                                <div class="text-center" style="margin-top: 20px;">
                                    <a href="my_events.php" class="btn btn-secondary">View All Events</a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-plus fa-3x"></i>
                                <h3>No Events Yet</h3>
                                <p>You haven't created any events yet. Start by creating your first event!</p>
                                <a href="organizer_upload.php" class="btn btn-primary">Create Your First Event</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <h3>Quick Actions</h3>
                    <div class="actions-grid">
                        <a href="organizer_upload.php" class="action-card">
                            <i class="fas fa-plus-circle"></i>
                            <span>Create Event</span>
                        </a>
                        <a href="my_events.php" class="action-card">
                            <i class="fas fa-list"></i>
                            <span>Manage Events</span>
                        </a>
                        <a href="reports.php" class="action-card">
                            <i class="fas fa-chart-bar"></i>
                            <span>View Reports</span>
                        </a>
                    </div>

                    <!-- Recently Ended Events -->
                    <?php if (count($recently_ended_events) > 0): ?>
                        <div style="margin-top: 30px;">
                            <h3 style="margin-bottom: 20px;">Recently Completed</h3>
                            <div class="events-list">
                                <?php foreach ($recently_ended_events as $event): 
                                    $ended_seconds_ago = time() - strtotime($event['date']);
                                    $ended_hours_ago = floor($ended_seconds_ago / 3600);
                                    $ended_minutes_ago = floor(($ended_seconds_ago % 3600) / 60);
                                ?>
                                    <div class="event-item recently-ended-item">
                                        <div class="event-info">
                                            <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                            <p><i class="fas fa-calendar"></i> <?php echo date('M j, Y g:i A', strtotime($event['date'])); ?></p>
                                            <p class="time-ago"><i class="fas fa-clock"></i> Completed <?php echo $ended_hours_ago > 0 ? "$ended_hours_ago hour" . ($ended_hours_ago > 1 ? 's' : '') : "$ended_minutes_ago minute" . ($ended_minutes_ago > 1 ? 's' : ''); ?> ago</p>
                                            <div class="revenue-info">
                                                <strong>$<?php echo number_format(($event['tickets_sold'] ?? 0) * $event['price'], 2); ?></strong>
                                                <div style="font-size: 0.8rem; color: #6b7280;"><?php echo $event['tickets_sold'] ?? 0; ?> tickets sold</div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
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
                        <li><a href="my_events.php">My Events</a></li>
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
</body>
</html>