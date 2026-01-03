<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    header('Location: auth/login.php');
    exit();
}

// Fetch organizer's events with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$sql = "
    SELECT e.*, 
           COUNT(b.id) as bookings_count,
           SUM(b.tickets) as tickets_sold
    FROM events e 
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    WHERE e.organizer_id = ? 
    GROUP BY e.id
    ORDER BY e.date DESC 
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$events = $stmt->fetchAll();

$count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE organizer_id = ?");
$count_stmt->execute([$_SESSION['user_id']]);
$total_events = $count_stmt->fetch()['total'];
$total_pages = ceil($total_events / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Events - EventHub</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        .btn-small {
            padding: 6px 12px;
            font-size: 0.9rem;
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

        .card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(138, 43, 226, 0.1);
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

        .badge-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #991b1b;
        }

        .badge-secondary {
            background: rgba(107, 114, 128, 0.15);
            color: #4b5563;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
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

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .pagination .btn {
            background: white;
            color: #8a2be2;
            border: 1px solid #d8b4fe;
            min-width: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pagination .btn.active {
            background: #8a2be2;
            color: white;
            border-color: #8a2be2;
        }

        /* Footer */
        footer {
            background: #0f0519;
            color: #d8b4fe;
            padding: 3rem 0 2rem;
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
        .btn-danger {
    background: #ef4444;
    color: white;
}
.btn-danger:hover {
    background: #dc2626;
    box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
    transform: translateY(-2px);
}
        /* Responsive */
        @media (max-width: 768px) {
            .card-header {
                flex-direction: column;
                align-items: stretch;
            }

            .header-content {
                flex-wrap: wrap;
                gap: 15px;
            }

            nav ul {
                gap: 12px;
            }

            th, td {
                padding: 12px 8px;
                font-size: 0.9rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .pagination .btn {
                padding: 6px 12px;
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
                        <li><a href="my_events.php" class="active">My Events</a></li>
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
                <h1>My Events</h1>
                <p>Manage all your events in one place</p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>All Events (<?php echo $total_events; ?>)</h3>
                    <a href="organizer_upload.php" class="btn btn-primary">Create New Event</a>
                </div>
                <div class="card-body">
                    <?php if(count($events) > 0): ?>
                        <div class="events-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Event Title</th>
                                        <th>Date & Time</th>
                                        <th>Venue</th>
                                        <th>Tickets Sold</th>
                                        <th>Revenue</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($events as $event): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($event['title']); ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($event['date'])); ?></td>
                                            <td><?php echo htmlspecialchars($event['venue']); ?></td>
                                            <td><?php echo $event['tickets_sold'] ?: 0; ?>/<?php echo $event['total_tickets']; ?></td>
                                            <td>$<?php echo number_format(($event['tickets_sold'] ?: 0) * $event['price'], 2); ?></td>
                                            <td>
                                                <span class="badge badge-<?php 
                                                    if ($event['status'] == 'active') echo 'success';
                                                    elseif ($event['status'] == 'cancelled') echo 'danger';
                                                    else echo 'secondary';
                                                ?>">
                                                    <?php echo ucfirst($event['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                            <div class="action-buttons">
    <a href="event_details.php?id=<?php echo $event['id']; ?>" class="btn btn-small">
        <i class="fas fa-eye"></i> View
    </a>
    <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-small">
        <i class="fas fa-edit"></i> Edit
    </a>
    
    <a href="delete_event.php?id=<?php echo $event['id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this event? This action cannot be undone.');">
        <i class="fas fa-trash"></i> Delete
    </a>
</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>" class="btn">Previous</a>
                                <?php endif; ?>
                                
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?page=<?php echo $i; ?>" class="btn <?php echo $i == $page ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>" class="btn">Next</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-plus fa-3x"></i>
                            <h3>No Events Found</h3>
                            <p>You haven't created any events yet.</p>
                            <a href="organizer_upload.php" class="btn btn-primary">Create Your First Event</a>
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