<?php
session_start();
require_once 'db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - EventHub</title>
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

        /* ===== HERO SECTION ===== */
        .hero {
            background: linear-gradient(rgba(10, 5, 20, 0.85), rgba(20, 10, 40, 0.92)), 
                        url('https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding-top: 80px;
        }

        .hero h1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 3.2rem;
            font-weight: 800;
            margin-bottom: 16px;
            background: linear-gradient(90deg, #e0b0ff, #8a2be2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero p {
            font-size: 1.25rem;
            color: #d8b4fe;
            max-width: 700px;
            margin: 0 auto;
        }

        /* ===== MAIN CONTENT ===== */
        main {
            padding-top: 100px;
        }

        .about-content {
            max-width: 900px;
            margin: 0 auto;
            padding: 3rem 0;
        }

        .about-section {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 2.5rem;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(138, 43, 226, 0.1);
        }

        .about-section h2 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            color: #2d0b47;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .about-section h2 i {
            color: #8a2be2;
        }

        .about-section p {
            color: #555;
            font-size: 1.05rem;
            line-height: 1.7;
        }

        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-top: 20px;
        }

        .feature-card {
            text-align: center;
            padding: 24px 16px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            transition: transform 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        .feature-card i {
            font-size: 2.2rem;
            color: #8a2be2;
            margin-bottom: 16px;
        }

        .feature-card h3 {
            font-size: 1.25rem;
            margin-bottom: 12px;
            color: #2d0b47;
        }

        .feature-card p {
            font-size: 0.98rem;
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
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.4rem;
            }

            .hero p {
                font-size: 1.1rem;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .header-content {
                flex-wrap: wrap;
                gap: 15px;
            }

            nav ul {
                gap: 18px;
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
                        <li><a href="events.php">Events</a></li>
                        <li><a href="about.php" class="active">About</a></li>
                    </ul>
                </nav>
                <div class="auth-buttons">
                    <?php if(isset($_SESSION['user_id'])): ?>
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

    <section class="hero">
        <div>
            <h1>About EventHub</h1>
            <p>Your trusted partner for event management and ticketing</p>
        </div>
    </section>

    <main>
        <div class="container">
            <div class="about-content">
                <div class="about-section">
                    <h2><i class="fas fa-history"></i> Our Story</h2>
                    <p>
                        EventHub was founded in 2025 with a simple mission: to make event management and ticket booking accessible to everyone. 
                        We believe that organizing and attending events should be seamless, secure, and enjoyable — whether you're hosting a 
                        small workshop or a large music festival.
                    </p>
                </div>

                <div class="about-section">
                    <h2><i class="fas fa-star"></i> What We Offer</h2>
                    <div class="features-grid">
                        <div class="feature-card">
                            <i class="fas fa-calendar-plus"></i>
                            <h3>Event Creation</h3>
                            <p>Easy-to-use tools for organizers to create and manage events</p>
                        </div>
                        <div class="feature-card">
                            <i class="fas fa-ticket-alt"></i>
                            <h3>Ticket Booking</h3>
                            <p>Secure and convenient ticket purchasing for attendees</p>
                        </div>
                        <div class="feature-card">
                            <i class="fas fa-chart-bar"></i>
                            <h3>Analytics</h3>
                            <p>Detailed insights and reporting for event organizers</p>
                        </div>
                        <div class="feature-card">
                            <i class="fas fa-mobile-alt"></i>
                            <h3>Mobile Friendly</h3>
                            <p>Access your events and tickets from any device</p>
                        </div>
                    </div>
                </div>

                <div class="about-section">
                    <h2><i class="fas fa-users"></i> Our Team</h2>
                    <p>
                        We're a passionate team of developers, designers, and event professionals dedicated to creating the best event management platform. 
                        Every feature we build is inspired by real user needs and the vibrant world of live experiences.
                    </p>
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
</body>
</html>