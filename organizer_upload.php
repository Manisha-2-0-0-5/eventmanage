<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    header('Location: auth/login.php');
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['date'] ?? '';
    $venue = trim($_POST['venue'] ?? '');
    $total_tickets = (int)($_POST['total_tickets'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $category = $_POST['category'] ?? '';
    
    // Handle image upload
    $imagePath = null;
    if (!empty($_FILES['event_image']['name'])) {
        $uploadDir = 'uploads/events/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['event_image']['name']));
        $targetPath = $uploadDir . $fileName;
        $fileType = mime_content_type($_FILES['event_image']['tmp_name']);
        
        if (strpos($fileType, 'image/') !== 0) {
            $error = "Only image files (JPG, PNG) are allowed.";
        } elseif ($_FILES['event_image']['size'] > 5 * 1024 * 1024) {
            $error = "File too large. Maximum size is 5MB.";
        } else {
            if (!move_uploaded_file($_FILES['event_image']['tmp_name'], $targetPath)) {
                $error = "Failed to upload image.";
            } else {
                $imagePath = $targetPath;
            }
        }
    }

    // Validation
    if (empty($title) || empty($description) || empty($date) || empty($venue) || $total_tickets <= 0 || $price < 0) {
        $error = "Please fill in all required fields correctly.";
    } elseif (strtotime($date) <= time()) {
        $error = "Event date must be in the future.";
    } elseif (empty($error)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO events (organizer_id, title, description, date, venue, total_tickets, available_tickets, price, category, image_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'], 
                $title, 
                $description, 
                $date, 
                $venue, 
                $total_tickets, 
                $total_tickets, 
                $price, 
                $category,
                $imagePath
            ]);
            
            $success = "Event created successfully!";
            $_POST = []; // Clear form
            
        } catch(PDOException $e) {
            $error = "Error creating event: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Event - EventHub</title>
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

        .alert {
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            border: 1px solid #22c55e;
            color: #166534;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid #ef4444;
            color: #991b1b;
        }

        .event-form {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-group {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d0b47;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        label::after {
            content: "*";
            color: #e040fb;
            font-size: 1.2rem;
        }

        .form-control {
            width: 100%;
            padding: 14px;
            border: 1px solid #d8b4fe;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #8a2be2;
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        .text-muted {
            font-size: 0.85rem;
            color: #888;
            margin-top: 6px;
            display: block;
        }

        /* Image Upload */
        .image-upload {
            border: 2px dashed #d8b4fe;
            border-radius: 14px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            background: rgba(240, 230, 255, 0.3);
            cursor: pointer;
        }

        .image-upload:hover {
            border-color: #8a2be2;
            background: rgba(230, 214, 255, 0.4);
        }

        .image-upload i {
            font-size: 3rem;
            color: #8a2be2;
            margin-bottom: 16px;
        }

        .image-preview {
            margin-top: 16px;
            max-width: 200px;
            max-height: 150px;
            display: none;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .form-actions {
            display: flex;
            gap: 16px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .btn-large {
            padding: 12px 28px;
            font-size: 1.05rem;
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
            .form-row {
                flex-direction: column;
                gap: 16px;
            }

            .header-content {
                flex-wrap: wrap;
                gap: 15px;
            }

            nav ul {
                gap: 12px;
            }

            .auth-buttons {
                font-size: 0.95rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn-large {
                width: 100%;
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
                        <li><a href="organizer_upload.php" class="active">Create Event</a></li>
                        <li><a href="my_events.php">My Events</a></li>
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
                <h1>Create New Event</h1>
                <p>Fill in the details below to list your event</p>
            </div>

            <div class="card">
                <div class="card-body">
                    <?php if($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="event-form" enctype="multipart/form-data">
                        <!-- Image Upload -->
                        <div class="form-group">
                            <label for="event-image">Event Image <span style="color:#666; font-weight:normal;">(Optional)</span></label>
                            <div class="image-upload" onclick="document.getElementById('event-image').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload an image (JPG, PNG, max 5MB)</p>
                                <input type="file" id="event-image" name="event_image" accept="image/jpeg,image/png,image/jpg" style="display: none;" onchange="previewImage(event)">
                            </div>
                            <img id="image-preview" class="image-preview" alt="Event preview">
                            <small class="text-muted">Recommended: 1200x630 pixels (16:9 ratio)</small>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Event Title</label>
                                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required placeholder="Enter event title">
                            </div>
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <option value="concert" <?php echo ($_POST['category'] ?? '') == 'concert' ? 'selected' : ''; ?>>Concert</option>
                                    <option value="conference" <?php echo ($_POST['category'] ?? '') == 'conference' ? 'selected' : ''; ?>>Conference</option>
                                    <option value="workshop" <?php echo ($_POST['category'] ?? '') == 'workshop' ? 'selected' : ''; ?>>Workshop</option>
                                    <option value="sports" <?php echo ($_POST['category'] ?? '') == 'sports' ? 'selected' : ''; ?>>Sports</option>
                                    <option value="festival" <?php echo ($_POST['category'] ?? '') == 'festival' ? 'selected' : ''; ?>>Festival</option>
                                    <option value="other" <?php echo ($_POST['category'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="4" required placeholder="Describe your event..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Date & Time</label>
                                <input type="datetime-local" name="date" class="form-control" value="<?php echo htmlspecialchars($_POST['date'] ?? ''); ?>" required min="<?php echo date('Y-m-d\TH:i'); ?>">
                                <small class="text-muted">Select a future date and time</small>
                            </div>
                            <div class="form-group">
                                <label>Venue</label>
                                <input type="text" name="venue" class="form-control" value="<?php echo htmlspecialchars($_POST['venue'] ?? ''); ?>" required placeholder="Enter venue address">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Total Tickets</label>
                                <input type="number" name="total_tickets" class="form-control" value="<?php echo htmlspecialchars($_POST['total_tickets'] ?? '100'); ?>" min="1" max="10000" required>
                                <small class="text-muted">Maximum 10,000 tickets</small>
                            </div>
                            <div class="form-group">
                                <label>Price per Ticket ($)</label>
                                <input type="number" name="price" class="form-control" value="<?php echo htmlspecialchars($_POST['price'] ?? '0'); ?>" min="0" step="0.01" required>
                                <small class="text-muted">Enter 0 for free events</small>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-large">
                                <i class="fas fa-plus-circle"></i> Create Event
                            </button>
                            <a href="dashboard_organizer.php" class="btn btn-secondary btn-large">Cancel</a>
                        </div>
                    </form>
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

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('image-preview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }
    </script>
</body>
</html>