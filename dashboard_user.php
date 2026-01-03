<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

// Initial data fetch for rendering
$stmt = $pdo->prepare("
    SELECT 
        b.*, 
        e.title, 
        e.date, 
        e.venue, 
        e.price, 
        e.category,
        e.image_path
    FROM bookings b 
    JOIN events e ON b.event_id = e.id 
    WHERE b.user_id = ? 
    ORDER BY b.booking_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

$recently_attended_sql = "
    SELECT 
        b.*, 
        e.title, 
        e.date, 
        e.venue, 
        e.price, 
        e.category,
        e.image_path
    FROM bookings b 
    JOIN events e ON b.event_id = e.id 
    WHERE b.user_id = ? 
    AND e.date BETWEEN DATE_SUB(NOW(), INTERVAL 6 HOUR) AND NOW()
    AND b.status = 'confirmed'
    ORDER BY e.date DESC
    LIMIT 5
";
$recently_attended_stmt = $pdo->prepare($recently_attended_sql);
$recently_attended_stmt->execute([$_SESSION['user_id']]);
$recently_attended = $recently_attended_stmt->fetchAll();

$upcoming_stmt = $pdo->prepare("
    SELECT COUNT(*) as upcoming_count
    FROM bookings b 
    JOIN events e ON b.event_id = e.id 
    WHERE b.user_id = ? AND e.date > NOW() AND b.status = 'confirmed'
");
$upcoming_stmt->execute([$_SESSION['user_id']]);
$upcoming_count = $upcoming_stmt->fetch()['upcoming_count'];

$nearest_stmt = $pdo->prepare("
    SELECT e.title, e.date
    FROM bookings b 
    JOIN events e ON b.event_id = e.id 
    WHERE b.user_id = ? AND e.date > NOW() AND b.status = 'confirmed'
    ORDER BY e.date ASC 
    LIMIT 1
");
$nearest_stmt->execute([$_SESSION['user_id']]);
$nearest_event = $nearest_stmt->fetch();
$nearest_event_name = $nearest_event ? $nearest_event['title'] : 'No upcoming events';
$nearest_event_date = $nearest_event ? $nearest_event['date'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Events - EventHub</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin">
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
        .live-clock { color: #e0b0ff; font-weight: 500; font-size: 0.95rem; text-align: right; background: rgba(138, 43, 226, 0.1); padding: 4px 8px; border-radius: 4px; }
        .btn { padding: 9px 22px; border-radius: 10px; font-weight: 600; text-decoration: none; font-size: 0.98rem; transition: all 0.3s ease; display: inline-block; text-align: center; cursor: pointer; border: none; }
        .btn-outline { background: transparent; border: 2px solid #e0b0ff; color: #e0b0ff; }
        .btn-outline:hover { background: rgba(224, 176, 255, 0.15); }
        .btn-primary { background: linear-gradient(135deg, #8a2be2, #e040fb); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(138,43,226,0.4); }
        .btn-danger { background: linear-gradient(135deg, #ff416c, #ff4b2b); color: white; }
        .btn-danger:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(255,65,108,0.4); }
        .btn-small { padding: 6px 12px; font-size: 0.9rem; }
        main { padding-top: 100px; padding-bottom: 3rem; }
        .dashboard-header { text-align: center; margin-bottom: 2.5rem; position: relative; }
        .dashboard-header h1 { font-family: 'Montserrat', sans-serif; font-size: 2.4rem; color: #2d0b47; margin-bottom: 12px; }
        .dashboard-header p { color: #6b46c1; font-size: 1.15rem; }
        .dashboard-header .upcoming-info { margin-top: 1rem; font-size: 1rem; color: #4a2c6a; background: rgba(138, 43, 226, 0.05); padding: 1rem; border-radius: 10px; display: inline-block; }
        .dashboard-header .countdown { font-size: 0.9rem; color: #6b46c1; margin-top: 0.5rem; }
        .card { background: rgba(255,255,255,0.8); backdrop-filter: blur(10px); border-radius: 18px; padding: 30px; box-shadow: 0 6px 25px rgba(0,0,0,0.1); border: 1px solid rgba(138,43,226,0.1); margin-bottom: 2rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .card-header h3 { font-family: 'Montserrat', sans-serif; font-size: 1.5rem; color: #2d0b47; }
        .bookings-list { display: flex; flex-direction: column; gap: 20px; }
        .booking-item { display: flex; gap: 20px; padding: 20px; border-radius: 16px; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.06); transition: box-shadow 0.3s ease; }
        .booking-item:hover { box-shadow: 0 6px 18px rgba(138,43,226,0.15); }
        .recently-attended { border-left: 4px solid #10b981; }
        .booking-image { width: 120px; height: 120px; border-radius: 12px; overflow: hidden; flex-shrink: 0; background: #f0e6ff; display: flex; align-items: center; justify-content: center; }
        .booking-image img { width: 100%; height: 100%; object-fit: cover; }
        .booking-image i { font-size: 2.5rem; color: #8a2be2; }
        .booking-info { flex: 1; }
        .booking-info h4 { font-size: 1.25rem; margin-bottom: 12px; color: #2d0b47; }
        .booking-info p { color: #666; margin-bottom: 8px; display: flex; align-items: center; gap: 8px; font-size: 0.95rem; }
        .time-ago { font-size: 0.85rem; color: #6b7280; font-style: italic; }
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-top: 10px; display: inline-block; }
        .badge-success { background: rgba(34,197,94,0.15); color: #166534; }
        .badge-danger { background: rgba(239,68,68,0.15); color: #991b1b; }
        .badge-info { background: rgba(59,130,246,0.15); color: #1e40af; }
        .booking-actions { display: flex; gap: 10px; align-items: center; margin-top: 10px; }
        @media (max-width:768px) { .booking-item { flex-direction:column; } .booking-image { width:100%; height:180px; } .header-content { flex-wrap:wrap; gap:15px; } nav ul { gap:12px; } .booking-actions { flex-direction:column; align-items:stretch; } }
        .empty-state { text-align: center; padding: 3rem 2rem; }
        .empty-state i { color: #8a2be2; margin-bottom: 20px; font-size: 3rem; }
        .empty-state h3 { font-family: 'Montserrat', sans-serif; font-size: 1.8rem; margin-bottom: 12px; color: #2d0b47; }
        .empty-state p { color: #666; margin-bottom: 24px; max-width: 600px; margin-left:auto; margin-right:auto; }
        footer { background: #0f0519; color: #d8b4fe; padding: 3rem 0 2rem; margin-top: 3rem; }
        .footer-content { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 40px; margin-bottom: 2.5rem; }
        .footer-section h3 { color: white; margin-bottom: 1.2rem; font-size: 1.4rem; }
        .footer-section ul { list-style: none; }
        .footer-section ul li { margin-bottom: 0.8rem; }
        .footer-section a { color: #d8b4fe; text-decoration: none; transition: color 0.2s; }
        .footer-section a:hover { color: #e0b0ff; }
        .footer-bottom { text-align: center; padding-top: 1.8rem; border-top: 1px solid rgba(255,255,255,0.08); color: #a98eda; }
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
                        <li><a href="dashboard_user.php" class="active">My Events</a></li>
                        <li><a href="events.php">Events</a></li>
                    </ul>
                </nav>
                <div class="auth-buttons">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <div class="live-clock" id="live-clock"></div>
                    <a href="auth/logout.php" class="btn btn-primary">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="dashboard-header">
                <h1>My Events</h1>
                <p>Manage your event bookings and tickets</p>
                <div class="upcoming-info" id="upcoming-info" style="display: <?php echo $upcoming_count > 0 ? 'block' : 'none'; ?>;">
                    <i class="fas fa-calendar-check"></i> 
                    You have <strong id="upcoming-count"><?php echo $upcoming_count; ?></strong> upcoming event<?php echo $upcoming_count > 1 ? 's' : ''; ?>. 
                    Nearest event: <strong id="nearest-event"><?php echo htmlspecialchars($nearest_event_name); ?></strong>.
                    <div class="countdown" id="countdown"></div>
                </div>
            </div>

            <!-- Recently Attended Events -->
            <div class="card" id="recently-attended-card" style="display: <?php echo count($recently_attended) > 0 ? 'block' : 'none'; ?>;">
                <div class="card-header">
                    <h3>Recently Attended Events</h3>
                    <span class="badge badge-info">Last 6 Hours</span>
                </div>
                <div class="card-body">
                    <div class="bookings-list" id="recently-attended-list">
                        <?php foreach ($recently_attended as $booking): 
                            $ended_seconds_ago = time() - strtotime($booking['date']);
                            $ended_hours_ago = floor($ended_seconds_ago / 3600);
                            $ended_minutes_ago = floor(($ended_seconds_ago % 3600) / 60);
                        ?>
                            <div class="booking-item recently-attended" data-booking-id="<?php echo $booking['id']; ?>">
                                <div class="booking-image">
                                    <?php if (!empty($booking['image_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($booking['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($booking['title']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-<?php 
                                            $icons = ['concert' => 'music', 'conference' => 'users', 'workshop' => 'lightbulb', 'sports' => 'running', 'festival' => 'glass-cheers', 'other' => 'calendar'];
                                            echo $icons[$booking['category']] ?? 'calendar';
                                        ?>"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="booking-info">
                                    <h4><?php echo htmlspecialchars($booking['title']); ?></h4>
                                    <p><i class="fas fa-calendar"></i> <?php echo date('M j, Y g:i A', strtotime($booking['date'])); ?></p>
                                    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['venue']); ?></p>
                                    <p class="time-ago"><i class="fas fa-clock"></i> Attended <?php echo $ended_hours_ago > 0 ? "$ended_hours_ago hour" . ($ended_hours_ago > 1 ? 's' : '') : "$ended_minutes_ago minute" . ($ended_minutes_ago > 1 ? 's' : ''); ?> ago</p>
                                    <div class="booking-actions">
                                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> Attended</span>
                                        <a href="api/feedback.php?event_id=<?php echo $booking['event_id']; ?>" class="btn btn-primary btn-small">
                                            <i class="fas fa-comment"></i> Provide Feedback
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- All Bookings -->
            <div class="card">
                <div class="card-header">
                    <h3>All My Bookings</h3>
                </div>
                <div class="card-body">
                    <div class="bookings-list" id="all-bookings-list">
                        <?php foreach ($bookings as $booking): ?>
                            <div class="booking-item" data-booking-id="<?php echo $booking['id']; ?>">
                                <div class="booking-image">
                                    <?php if (!empty($booking['image_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($booking['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($booking['title']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-<?php 
                                            $icons = ['concert' => 'music', 'conference' => 'users', 'workshop' => 'lightbulb', 'sports' => 'running', 'festival' => 'glass-cheers', 'other' => 'calendar'];
                                            echo $icons[$booking['category']] ?? 'calendar';
                                        ?>"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="booking-info">
                                    <h4><?php echo htmlspecialchars($booking['title']); ?></h4>
                                    <p><i class="fas fa-calendar"></i> <?php echo date('M j, Y g:i A', strtotime($booking['date'])); ?></p>
                                    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['venue']); ?></p>
                                    <p><i class="fas fa-ticket-alt"></i> <?php echo $booking['tickets']; ?> tickets • Total: $<?php echo number_format($booking['total_price'], 2); ?></p>
                                    <div class="booking-actions">
                                        <span class="badge badge-<?php echo $booking['status'] == 'confirmed' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                        <?php 
                                        $event_started = strtotime($booking['date']) <= time();
                                        if ($booking['status'] == 'confirmed' && !$event_started): ?>
                                            <a href="auth/cancel_booking.php?id=<?php echo $booking['id']; ?>" 
                                               class="btn btn-danger btn-small"
                                               onclick="return confirm('Are you sure you want to cancel this booking?')">
                                                <i class="fas fa-times"></i> Cancel
                                            </a>
                                        <?php elseif ($event_started): ?>
                                            <span class="badge badge-info">Event has started, cancellation not allowed</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($bookings) == 0): ?>
                        <div class="empty-state">
                            <i class="fas fa-ticket-alt"></i>
                            <h3>No Events Booked Yet</h3>
                            <p>You haven't booked any events yet.</p>
                            <a href="events.php" class="btn btn-primary">Browse & Book Events</a>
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
                        <li><a href="dashboard_user.php">My Events</a></li>
                        <li><a href="events.php">Events</a></li>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function updateDashboard() {
            $.ajax({
                url: 'api/update_data.php',
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.error) {
                        console.error('Error:', response.error);
                        return;
                    }

                    // Update live clock
                    $('#live-clock').text(response.current_time);

                    // Update upcoming info
                    const upcomingCount = response.upcoming_count;
                    const nearestEvent = response.nearest_event_name || 'No upcoming events';
                    $('#upcoming-count').text(upcomingCount);
                    $('#nearest-event').text(nearestEvent);
                    $('#upcoming-info').css('display', upcomingCount > 0 ? 'block' : 'none');
                    $('#countdown').text(response.countdown);

                    // Update recently attended events
                    const recentlyAttendedHtml = response.recently_attended.map(booking => `
                        <div class="booking-item recently-attended" data-booking-id="${booking.id}">
                            <div class="booking-image">
                                ${booking.image_path ? `<img src="${booking.image_path}" alt="${booking.title}">` : 
                                    `<i class="fas fa-${['concert', 'conference', 'workshop', 'sports', 'festival', 'other'].includes(booking.category) ? booking.category : 'calendar'}"></i>`}
                            </div>
                            <div class="booking-info">
                                <h4>${booking.title}</h4>
                                <p><i class="fas fa-calendar"></i> ${new Date(booking.date).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true })}</p>
                                <p><i class="fas fa-map-marker-alt"></i> ${booking.venue}</p>
                                <p class="time-ago"><i class="fas fa-clock"></i> Attended ${booking.time_ago}</p>
                                <div class="booking-actions">
                                    <span class="badge badge-success"><i class="fas fa-check-circle"></i> Attended</span>
                                    <a href="api/feedback.php?event_id=${booking.event_id}" class="btn btn-primary btn-small">
                                        <i class="fas fa-comment"></i> Provide Feedback
                                    </a>
                                </div>
                            </div>
                        </div>
                    `).join('');
                    $('#recently-attended-list').html(recentlyAttendedHtml);
                    $('#recently-attended-card').css('display', response.recently_attended.length > 0 ? 'block' : 'none');

                    // Update all bookings
                    const allBookingsHtml = response.bookings.map(booking => `
                        <div class="booking-item" data-booking-id="${booking.id}">
                            <div class="booking-image">
                                ${booking.image_path ? `<img src="${booking.image_path}" alt="${booking.title}">` : 
                                    `<i class="fas fa-${['concert', 'conference', 'workshop', 'sports', 'festival', 'other'].includes(booking.category) ? booking.category : 'calendar'}"></i>`}
                            </div>
                            <div class="booking-info">
                                <h4>${booking.title}</h4>
                                <p><i class="fas fa-calendar"></i> ${new Date(booking.date).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true })}</p>
                                <p><i class="fas fa-map-marker-alt"></i> ${booking.venue}</p>
                                <p><i class="fas fa-ticket-alt"></i> ${booking.tickets} tickets • Total: $${booking.total_price.toFixed(2)}</p>
                                <div class="booking-actions">
                                    <span class="badge badge-${booking.status === 'confirmed' ? 'success' : 'danger'}">${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}</span>
                                    ${booking.status === 'confirmed' && !booking.event_started ? 
                                        `<a href="auth/cancel_booking.php?id=${booking.id}" class="btn btn-danger btn-small" 
                                            onclick="return confirm('Are you sure you want to cancel this booking?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>` : 
                                        booking.event_started ? '<span class="badge badge-info">Event has started, cancellation not allowed</span>' : ''}
                                </div>
                            </div>
                        </div>
                    `).join('');
                    $('#all-bookings-list').html(allBookingsHtml);
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                }
            });
        }

        // Initial load and periodic updates every 10 seconds
        $(document).ready(function() {
            updateDashboard();
            setInterval(updateDashboard, 10000); // Update every 10 seconds
        });
    </script>
</body>
</html>