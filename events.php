<?php
session_start();
require_once 'db.php';

// Initial data fetch for rendering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$limit = 9;
$offset = ($page - 1) * $limit;

$where = "e.date > NOW() AND e.status = 'active'";
$params = [];

if ($category) {
    $where .= " AND e.category = ?";
    $params[] = $category;
}

if ($search) {
    $where .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$filter_params = $params;

$sql = "
    SELECT e.*, u.name as organizer_name 
    FROM events e 
    JOIN users u ON e.organizer_id = u.id 
    WHERE $where 
    ORDER BY e.date ASC 
    LIMIT ? OFFSET ?
";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
foreach ($params as $index => $value) {
    if ($index >= count($params) - 2) {
        $stmt->bindValue($index + 1, $value, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($index + 1, $value);
    }
}

try {
    $stmt->execute();
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching events: " . $e->getMessage());
}

$count_sql = "SELECT COUNT(*) as total FROM events e WHERE $where";
$count_stmt = $pdo->prepare($count_sql);
try {
    $count_stmt->execute($filter_params);
    $total_events = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_events / $limit);
} catch (PDOException $e) {
    die("Error counting events: " . $e->getMessage());
}

$categories = $pdo->query("SELECT DISTINCT category FROM events WHERE category IS NOT NULL")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Events - EventHub</title>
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
            position: sticky;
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
            gap: 28px;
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
            gap: 12px;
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
            background: linear-gradient(135deg, #6a1b9a, #8a2be2);
            color: white;
        }

        /* ===== MAIN CONTENT ===== */
        main {
            padding-top: 100px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .page-header h1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 2.6rem;
            color: #2d0b47;
            margin-bottom: 12px;
        }

        .page-header p {
            color: #6b46c1;
            font-size: 1.15rem;
        }

        /* Filters Card */
        .filters-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 2.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(138, 43, 226, 0.1);
        }

        .filters-form {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: end;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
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

        /* Events Grid */
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 28px;
            margin-bottom: 2.5rem;
        }

        /* === EVENT CARD === */
        .event-card {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            cursor: pointer;
            position: relative;
        }

        .event-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(138, 43, 226, 0.25);
        }

        .event-image-container {
            height: 160px;
            overflow: hidden;
            position: relative;
            background: #f0e6ff;
        }

        .event-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .event-image-container i {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 2.5rem;
            color: #8a2be2;
        }

        .event-content {
            padding: 22px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .event-content h3 {
            font-size: 1.4rem;
            margin-bottom: 12px;
            color: #2d0b47;
        }

        .event-content p {
            color: #666;
            margin-bottom: 16px;
            font-size: 0.98rem;
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .event-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.92rem;
            color: #8a2be2;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 8px;
        }

        .event-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .event-price {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: #8a2be2;
            margin: 12px 0;
            text-align: center;
        }

        .btn-block {
            width: 100%;
            padding: 12px;
            font-size: 1.05rem;
        }

        /* Sold out badge */
        .sold-out-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(239, 68, 68, 0.9);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }

        /* No Events */
        .no-events {
            text-align: center;
            padding: 3rem 2rem;
            grid-column: 1 / -1;
        }

        .no-events i {
            color: #8a2be2;
            margin-bottom: 20px;
        }

        .no-events h3 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            margin-bottom: 12px;
            color: #2d0b47;
        }

        .no-events p {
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

        /* Modal */
        .modal {
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 18px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(138, 43, 226, 0.4);
            position: relative;
            /* ✅ MATCHES YOUR CARD STYLING */
            border: 1px solid rgba(138, 43, 226, 0.1);
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }

        .close {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            transition: color 0.2s;
        }

        .close:hover {
            color: #8a2be2;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d0b47;
            /* ✅ MATCHES YOUR INPUT LABELS */
            font-size: 1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .filters-form {
                flex-direction: column;
            }

            .filter-group {
                min-width: 100%;
            }

            .event-meta {
                flex-direction: column;
                align-items: flex-start;
            }

            .pagination .btn {
                padding: 8px 14px;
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
                        <li><a href="events.php" class="active">Events</a></li>
                        <li><a href="about.php">About</a></li>
                    </ul>
                </nav>
                <div class="auth-buttons">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="dashboard_<?php echo $_SESSION['user_role'] == 'organizer' ? 'organizer' : 'user'; ?>.php" class="btn btn-outline">Dashboard</a>
                        <a href="auth/logout.php" class="btn btn-primary">Logout</a>
                    <?php else: ?>
                        <a href="auth/login.php" class="btn btn-outline">Login</a>
                        <a href="auth/register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main>
        <section class="events-page">
            <div class="container">
                <div class="page-header">
                    <h1>All Events</h1>
                    <p>Discover amazing events happening around you</p>
                </div>

                <!-- Filters -->
                <div class="filters-card">
                    <form method="GET" class="filters-form" id="filters-form">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Search events..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        <div class="filter-group">
                            <select name="category" class="form-control">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category == $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(ucfirst($cat['category'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group" style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <?php if ($search || $category): ?>
                                <a href="events.php" class="btn btn-outline">Clear Filters</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Events Grid -->
                <div class="events-grid" id="events-grid">
                    <?php if (count($events) > 0): ?>
                        <?php foreach ($events as $event): ?>
                            <div class="event-card" data-event-id="<?php echo (int)$event['id']; ?>">
                                <?php if ((int)$event['available_tickets'] === 0): ?>
                                    <div class="sold-out-badge">SOLD OUT</div>
                                <?php endif; ?>
                                <div class="event-image-container">
                                    <?php if (!empty($event['image_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($event['image_path']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-<?php 
                                            $icons = ['concert' => 'music', 'conference' => 'users', 'workshop' => 'lightbulb', 'sports' => 'running', 'festival' => 'glass-cheers', 'other' => 'calendar'];
                                            echo $icons[$event['category']] ?? 'calendar';
                                        ?>"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="event-content">
                                    <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                                    <p><?php echo htmlspecialchars(substr($event['description'] ?? '', 0, 100) . '...'); ?></p>
                                    <div class="event-meta">
                                        <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y g:i A', strtotime($event['date'])); ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['venue'] ?? 'TBA'); ?></span>
                                    </div>
                                    <div class="event-meta">
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($event['organizer_name'] ?? 'Organizer'); ?></span>
                                        <span class="available-tickets"><i class="fas fa-ticket-alt"></i> <?php echo (int)($event['available_tickets'] ?? 0); ?> available</span>
                                    </div>
                                    <div class="event-price">$<?php echo number_format($event['price'] ?? 0, 2); ?></div>
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <?php if (($_SESSION['user_role'] ?? '') === 'user'): ?>
                                            <?php if ((int)$event['available_tickets'] > 0): ?>
                                                <button class="btn btn-primary btn-block book-btn"
                                                    data-event-id="<?php echo (int)$event['id']; ?>"
                                                    data-title="<?php echo addslashes(htmlspecialchars($event['title'])); ?>"
                                                    data-price="<?php echo $event['price'] ?? 0; ?>"
                                                    data-available="<?php echo (int)($event['available_tickets'] ?? 10); ?>">
                                                    Book Tickets
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-secondary btn-block waitlist-btn"
                                                    data-event-id="<?php echo (int)$event['id']; ?>"
                                                    data-title="<?php echo addslashes(htmlspecialchars($event['title'])); ?>">
                                                    <i class="fas fa-list"></i> Join Waitlist
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="btn btn-outline btn-block" style="cursor: not-allowed; opacity: 0.6;" disabled>Booking Not Available</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a href="auth/login.php" class="btn btn-primary btn-block">Login to Book Tickets</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-events">
                            <i class="fas fa-calendar-times fa-3x"></i>
                            <h3>No Events Found</h3>
                            <p>Try adjusting your search filters or check back later for new events.</p>
                            <a href="events.php" class="btn btn-primary">View All Events</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination" id="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn">Previous</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn">Next</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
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
                        <li><a href="events.php">Events</a></li>
                        <li><a href="about.php">About Us</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Connect With Us</h3>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 EventHub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeBookingModal()">&times;</span>
            <h2 id="modal-event-title" style="font-family: 'Montserrat', sans-serif; color: #2d0b47; margin-bottom: 20px;"></h2>
            <div class="form-group">
                <label>Ticket Price: <strong id="modal-price"></strong></label>
            </div>
            <div class="form-group">
                <label for="ticket-quantity">Number of Tickets</label>
                <input type="number" id="ticket-quantity" min="1" max="10" value="1" class="form-control" onchange="updateTotal()">
            </div>
            <div class="form-group">
                <label>Total: <strong id="total-price"></strong></label>
            </div>
            <input type="hidden" id="event-id" name="event_id">
            <button class="btn btn-primary" onclick="submitBooking()">Confirm Booking</button>
            <button class="btn btn-outline" onclick="closeBookingModal()" style="margin-left: 10px;">Cancel</button>
        </div>
    </div>

    <!-- Waitlist Modal -->
    <div id="waitlistModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeWaitlistModal()">&times;</span>
            <h2 id="waitlist-event-title" style="font-family: 'Montserrat', sans-serif; color: #2d0b47; margin-bottom: 20px;"></h2>
            <p>You'll be notified if tickets become available for this event.</p>
            <button class="btn btn-secondary" onclick="joinWaitlist()">Join Waitlist</button>
            <button class="btn btn-outline" onclick="closeWaitlistModal()" style="margin-left: 10px;">Cancel</button>
        </div>
    </div>

    <script>
        let currentEventId = 0;
        let currentPrice = 0;
        let maxTickets = 10;
        let currentWaitlistTitle = '';

        // Make entire event card clickable (except buttons)
        document.addEventListener('click', function(e) {
            const card = e.target.closest('.event-card');
            if (card && !e.target.closest('.book-btn, .waitlist-btn')) {
                const eventId = card.getAttribute('data-event-id');
                window.location.href = 'event_details.php?id=' + encodeURIComponent(eventId);
            }
        });

        // Handle booking button click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('book-btn')) {
                e.stopPropagation();
                const btn = e.target;
                const eventId = btn.getAttribute('data-event-id');
                const title = btn.getAttribute('data-title');
                const price = parseFloat(btn.getAttribute('data-price'));
                const available = parseInt(btn.getAttribute('data-available'));
                openBookingModal(eventId, title, price, available);
            }
        });

        // Handle waitlist button click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('waitlist-btn') || e.target.closest('.waitlist-btn')) {
                e.stopPropagation();
                const btn = e.target.closest('.waitlist-btn');
                const eventId = btn.getAttribute('data-event-id');
                const title = btn.getAttribute('data-title');
                openWaitlistModal(eventId, title);
            }
        });

        // Booking Modal Functions
        function openBookingModal(eventId, title, price, available) {
            document.getElementById('modal-event-title').textContent = title;
            document.getElementById('modal-price').textContent = '$' + price.toFixed(2);
            document.getElementById('event-id').value = eventId;
            maxTickets = Math.min(available, 10);
            const quantityInput = document.getElementById('ticket-quantity');
            quantityInput.max = maxTickets;
            quantityInput.value = 1;
            document.getElementById('total-price').textContent = '$' + price.toFixed(2);
            currentEventId = eventId;
            currentPrice = price;
            document.getElementById('bookingModal').style.display = 'flex';
        }

        function closeBookingModal() {
            document.getElementById('bookingModal').style.display = 'none';
        }

        function updateTotal() {
            const qty = parseInt(document.getElementById('ticket-quantity').value) || 1;
            const total = (qty * currentPrice).toFixed(2);
            document.getElementById('total-price').textContent = '$' + total;
        }

        function submitBooking() {
            const qty = parseInt(document.getElementById('ticket-quantity').value) || 1;
            if (qty < 1 || qty > maxTickets) {
                alert('Please select a valid number of tickets (1–' + maxTickets + ')');
                return;
            }
            
            // Create form for submission
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'api/handle_booking.php';
            
            const eventIdField = document.createElement('input');
            eventIdField.type = 'hidden';
            eventIdField.name = 'event_id';
            eventIdField.value = currentEventId;
            
            const qtyField = document.createElement('input');
            qtyField.type = 'hidden';
            qtyField.name = 'quantity';
            qtyField.value = qty;
            
            form.appendChild(eventIdField);
            form.appendChild(qtyField);
            document.body.appendChild(form);
            form.submit();
        }

        // Waitlist Modal Functions
        function openWaitlistModal(eventId, title) {
            document.getElementById('waitlist-event-title').textContent = title;
            currentEventId = eventId;
            currentWaitlistTitle = title;
            document.getElementById('waitlistModal').style.display = 'flex';
        }

        function closeWaitlistModal() {
            document.getElementById('waitlistModal').style.display = 'none';
        }

        function joinWaitlist() {
            fetch('auth/join_waitlist.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ event_id: currentEventId })
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    closeWaitlistModal();
                    // Refresh the page to update UI
                    location.reload();
                }
            })
            .catch(err => {
                alert('Error joining waitlist. Please try again.');
            });
        }

        // Real-time availability updates
        function updateAvailability() {
            document.querySelectorAll('.event-card').forEach(card => {
                const eventId = card.getAttribute('data-event-id');
                fetch(`api/availability.php?event_id=${eventId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.available !== undefined) {
                            const availableEl = card.querySelector('.available-tickets');
                            if (availableEl) {
                                availableEl.innerHTML = `<i class="fas fa-ticket-alt"></i> ${data.available} available`;
                                
                                const bookBtn = card.querySelector('.book-btn');
                                const waitlistBtn = card.querySelector('.waitlist-btn');
                                const soldOutBadge = card.querySelector('.sold-out-badge');
                                
                                if (data.available > 0) {
                                    if (waitlistBtn) {
                                        const newBtn = document.createElement('button');
                                        newBtn.className = 'btn btn-primary btn-block book-btn';
                                        newBtn.setAttribute('data-event-id', eventId);
                                        newBtn.setAttribute('data-title', currentWaitlistTitle || card.querySelector('h3').textContent);
                                        newBtn.setAttribute('data-price', card.querySelector('.event-price').textContent.replace('$', ''));
                                        newBtn.setAttribute('data-available', data.available);
                                        newBtn.textContent = 'Book Tickets';
                                        waitlistBtn.parentNode.replaceChild(newBtn, waitlistBtn);
                                    }
                                    if (soldOutBadge) soldOutBadge.remove();
                                } else {
                                    if (bookBtn) {
                                        const newBtn = document.createElement('button');
                                        newBtn.className = 'btn btn-secondary btn-block waitlist-btn';
                                        newBtn.setAttribute('data-event-id', eventId);
                                        newBtn.setAttribute('data-title', card.querySelector('h3').textContent);
                                        newBtn.innerHTML = '<i class="fas fa-list"></i> Join Waitlist';
                                        bookBtn.parentNode.replaceChild(newBtn, bookBtn);
                                    }
                                    if (!soldOutBadge) {
                                        const badge = document.createElement('div');
                                        badge.className = 'sold-out-badge';
                                        badge.textContent = 'SOLD OUT';
                                        card.insertBefore(badge, card.firstChild);
                                    }
                                }
                            }
                        }
                    })
                    .catch(err => console.log(`Failed to update availability for event ${eventId}: ${err}`));
            });
        }

        // Initialize and periodic updates
        document.addEventListener('DOMContentLoaded', function() {
            if (document.querySelector('.event-card')) {
                updateAvailability();
                setInterval(updateAvailability, 30000); // Update every 30 seconds
            }
        });
    </script>
</body>
</html>