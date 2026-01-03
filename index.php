<?php
session_start();
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventHub - Event Management & Ticketing</title>
    <!-- Google Fonts: Poppins (clean) + Montserrat (bold) -->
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
            color: #333;
            overflow-x: hidden;
        }

        /* ===== HEADER ===== */
        header {
            background: rgba(15, 5, 25, 0.92);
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
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(138, 43, 226, 0.4);
        }

        /* ===== HERO SECTION ===== */
        .hero {
            background: linear-gradient(rgba(10, 5, 20, 0.85), rgba(20, 10, 40, 0.95)), 
                        url('https://images.unsplash.com/photo-1506157786151-b8491531f063?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding-top: 80px; /* account for fixed header */
        }

        .hero-content {
            max-width: 800px;
            padding: 0 20px;
        }

        .hero h1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 3.4rem;
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.2;
            background: linear-gradient(90deg, #e0b0ff, #8a2be2, #4a00e0);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.5px;
        }

        .hero p {
            font-size: 1.25rem;
            color: #d8b4fe;
            margin-bottom: 35px;
            line-height: 1.6;
        }

        .search-box {
            display: flex;
            max-width: 650px;
            margin: 0 auto;
        }

        .search-box input {
            flex: 1;
            padding: 16px 24px;
            border: none;
            border-radius: 50px 0 0 50px;
            font-size: 1.05rem;
            font-family: 'Poppins', sans-serif;
            outline: none;
            background: rgba(255, 255, 255, 0.92);
        }

        .search-box button {
            background: linear-gradient(135deg, #8a2be2, #e040fb);
            color: white;
            border: none;
            padding: 0 32px;
            border-radius: 0 50px 50px 0;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-box button:hover {
            transform: scale(1.03);
        }

        /* ===== MAIN CONTENT ===== */
        main {
            margin-top: 100px;
        }

        section {
            padding: 5rem 0;
        }

        .section-title {
            text-align: center;
            margin-bottom: 3.5rem;
        }

        .section-title h2 {
            font-family: 'Montserrat', sans-serif;
            font-size: 2.4rem;
            color: #2d0b47;
            margin-bottom: 16px;
        }

        .section-title p {
            color: #6b46c1;
            font-size: 1.15rem;
            max-width: 650px;
            margin: 0 auto;
        }

        /* Slider */
        .slider {
            position: relative;
            max-width: 1000px;
            margin: 0 auto;
            overflow: hidden;
            border-radius: 16px;
        }

        .slider-container {
            display: flex;
            transition: transform 0.6s cubic-bezier(0.25, 0.8, 0.25, 1);
            width: 500%;
        }

        .slide {
            width: 20%;
            height: 420px;
            flex-shrink: 0;
        }

        .slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .slider-nav {
            text-align: center;
            margin-top: 30px;
        }

        .slider-nav button {
            background: rgba(138, 43, 226, 0.85);
            color: white;
            border: none;
            width: 55px;
            height: 55px;
            border-radius: 50%;
            margin: 0 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }

        .slider-nav button:hover {
            background: #8a2be2;
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(138, 43, 226, 0.5);
        }

        /* Buttons */
        .btn-secondary {
            background: transparent;
            border: 2px solid #8a2be2;
            color: #8a2be2;
            padding: 10px 28px;
        }

        .btn-secondary:hover {
            background: rgba(138, 43, 226, 0.08);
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

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-wrap: wrap;
                gap: 15px;
            }

            nav ul {
                gap: 18px;
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .hero p {
                font-size: 1.1rem;
            }

            .search-box {
                flex-direction: column;
                gap: 12px;
            }

            .search-box input,
            .search-box button {
                border-radius: 12px;
                width: 100%;
                padding: 14px;
            }

            .slide {
                height: 300px;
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
                        <li><a href="index.php" class="active">Home</a></li>
                        <li><a href="events.php">Events</a></li>
                        <li><a href="about.php">About</a></li>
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
        <div class="hero-content">
            <h1>Discover & Create Unforgettable Events</h1>
            <p>From concerts to conferences, find or manage events with our powerful, easy-to-use platform.</p>
            <div class="search-box">
                <input type="text" id="search-input" placeholder="Search events, venues...">
                <button onclick="performSearch()"><i class="fas fa-search"></i> Search</button>
            </div>
        </div>
    </section>

    <main>
        <section class="featured-events">
            <div class="container">
                <div class="section-title">
                    <h2>Featured Events</h2>
                    <p>Join thousands of attendees at these top-rated events</p>
                </div>
                <div id="events-container" class="events-grid">
                    <!-- Events loaded via JS -->
                </div>
                <div class="text-center" style="text-align: center; margin-top: 2rem;">
                    <a href="events.php" class="btn btn-secondary">View All Events</a>
                </div>
            </div>
        </section>

        <section class="slider-section">
            <div class="container">
                <div class="section-title">
                    <h2>EventHub in Action</h2>
                    <p>See how organizers and attendees use our platform</p>
                </div>
                <div class="slider">
                    <div class="slider-container" id="slider-container">
                        <div class="slide"><img src="https://images.pexels.com/photos/3184291/pexels-photo-3184291.jpeg" alt="Concert"></div>
                        <div class="slide"><img src="https://images.pexels.com/photos/3184415/pexels-photo-3184415.jpeg" alt="Conference"></div>
                        <div class="slide"><img src="https://images.pexels.com/photos/3184336/pexels-photo-3184336.jpeg" alt="Workshop"></div>
                        <div class="slide"><img src="https://images.pexels.com/photos/3184461/pexels-photo-3184461.jpeg" alt="Audience"></div>
                        <div class="slide"><img src="https://images.pexels.com/photos/3184442/pexels-photo-3184442.jpeg" alt="Stage"></div>
                    </div>
                </div>
                <div class="slider-nav">
                    <button onclick="moveSlide(-1)" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>
                    <button onclick="moveSlide(1)" aria-label="Next"><i class="fas fa-chevron-right"></i></button>
                </div>
                <div class="text-center" style="margin-top: 2rem;">
                    <a href="about.php" class="btn btn-primary">Learn More</a>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>EventHub</h3>
                    <p>Your all-in-one solution for event discovery, ticketing, and management.</p>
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
                    <h3>Connect</h3>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2023 EventHub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        function performSearch() {
            const query = document.getElementById('search-input').value.trim();
            if (query) {
                window.location.href = `events.php?search=${encodeURIComponent(query)}`;
            } else {
                window.location.href = 'events.php';
            }
        }

        let slideIndex = 0;
        const totalSlides = 5;
        const slider = document.getElementById('slider-container');

        function moveSlide(direction) {
            slideIndex = (slideIndex + direction + totalSlides) % totalSlides;
            slider.style.transform = `translateX(-${slideIndex * 20}%)`;
        }

        // Auto slide
        setInterval(() => moveSlide(1), 4000);
    </script>
</body>
</html>