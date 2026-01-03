<?php
session_start();
require_once 'db.php';

// Validate session
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: events.php');
    exit();
}

$event_id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT e.*, u.name as organizer_name 
                       FROM events e 
                       JOIN users u ON e.organizer_id = u.id 
                       WHERE e.id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    die("Event not found");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - EventHub</title>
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
            max-width: 1100px;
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
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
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
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.98rem;
            transition: all 0.3s ease;
            display: inline-block;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #8a2be2, #e040fb);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(138, 43, 226, 0.4);
        }

        /* ===== MAIN CONTENT ===== */
        main {
            padding-top: 110px;
            padding-bottom: 3rem;
        }

        .event-card {
            background: white;
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 6px 25px rgba(0,0,0,0.1);
            border: 1px solid rgba(138,43,226,0.1);
        }

        .event-card h1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 2rem;
            margin-bottom: 20px;
            color: #2d0b47;
        }

        .event-image-container {
            margin: 25px 0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            height: 320px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f9f5ff;
        }

        .event-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .event-image-fallback {
            font-size: 5rem;
            color: #8a2be2;
        }

        .event-details p {
            font-size: 1.05rem;
            margin: 12px 0;
            color: #444;
            display: flex;
            gap: 10px;
        }

        .event-details strong {
            color: #6b46c1;
            min-width: 100px;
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

        .footer-bottom {
            text-align: center;
            padding-top: 1.8rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            color: #a98eda;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .event-card {
                padding: 25px;
            }

            .event-card h1 {
                font-size: 1.7rem;
            }

            .event-image-container {
                height: 220px;
            }

            .event-details strong {
                min-width: 80px;
                font-size: 0.95rem;
            }

            .event-details p {
                font-size: 1rem;
            }

            .header-content {
                flex-wrap: wrap;
                gap: 15px;
            }

            nav ul {
                gap: 12px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo">
                    <i class="fas fa-ticket-alt"></i> EventHub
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
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
                    <a href="auth/logout.php" class="btn btn-primary">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Event Details -->
    <main>
        <div class="container">
            <div class="event-card">
                <h1><?php echo htmlspecialchars($event['title']); ?></h1>

                <!-- EVENT IMAGE DISPLAY -->
               <div class="event-image-container">
    <?php if (!empty($event['image_path'])): ?>
        <img src="<?php echo htmlspecialchars($event['image_path']); ?>" 
             alt="<?php echo htmlspecialchars($event['title']); ?>">
    <?php else: ?>
        <i class="fas fa-<?php 
            $icons = [
                'concert' => 'music',
                'conference' => 'users',
                'workshop' => 'lightbulb',
                'sports' => 'running',
                'festival' => 'glass-cheers',
                'other' => 'calendar'
            ];
            echo $icons[$event['category']] ?? 'calendar';
        ?>" class="event-image-fallback"></i>
    <?php endif; ?>
</div>
                <div class="event-details">
                    <p><strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($event['date'])); ?></p>
                    <p><strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?></p>
                    <p><strong>Tickets:</strong> <?php echo $event['available_tickets']; ?> available</p>
                    <p><strong>Price:</strong> $<?php echo number_format($event['price'], 2); ?></p>
                    <p><strong>Status:</strong> <?php echo ucfirst($event['status']); ?></p>
                    <p><strong>Organizer:</strong> <?php echo htmlspecialchars($event['organizer_name']); ?></p>
                </div>
                <br>
                <a href="events.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to My Events</a>
            </div>
        </div>
    </main>

    <!-- Footer -->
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
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 EventHub. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>