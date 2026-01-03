<?php
session_start();
require_once 'db.php';

// --- Authentication and Authorization ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    header('Location: auth/login.php');
    exit();
}

// --- Get and Validate Event ID ---
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$event_id) {
    header('Location: my_events.php?error=invalid_event');
    exit();
}

// --- Fetch Event Details and Verify Ownership ---
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
$stmt->execute([$event_id, $_SESSION['user_id']]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: my_events.php?error=event_not_found');
    exit();
}

$success = '';
$error = '';

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Form Data Retrieval ---
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $date = $_POST['date'];
    $venue = trim($_POST['venue']);
    $total_tickets = (int)$_POST['total_tickets'];
    $price = floatval($_POST['price']);
    $category = $_POST['category'];
    $status = $_POST['status'];
    
    // --- Ticket Calculation ---
    $tickets_sold = $event['total_tickets'] - $event['available_tickets'];
    $new_available_tickets = $total_tickets - $tickets_sold;

    // --- Input Validation ---
    if (empty($title) || empty($description) || empty($date) || empty($venue) || $total_tickets <= 0 || $price < 0) {
        $error = "Please fill in all required fields correctly.";
    } elseif (strtotime($date) <= time()) {
        $error = "Event date must be in the future.";
    } elseif ($new_available_tickets < 0) {
        $error = "Cannot reduce total tickets below the number already sold ($tickets_sold).";
    } else {
        // --- Image Upload Handling ---
        $image_path = $event['image_path']; // Default to the existing image path

        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['event_image'];
            $upload_dir = 'uploads/events/';
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5 MB

            if (!in_array($file['type'], $allowed_types)) {
                $error = "Invalid file type. Please upload a JPG, PNG, or GIF.";
            } elseif ($file['size'] > $max_size) {
                $error = "File is too large. Maximum size is 5MB.";
            } else {
                $filename = uniqid() . '_' . basename($file['name']);
                $new_image_path = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $new_image_path)) {
                    if (!empty($image_path) && file_exists($image_path)) {
                        unlink($image_path);
                    }
                    $image_path = $new_image_path;
                } else {
                    $error = "Failed to upload the image. Please check directory permissions.";
                }
            }
        }

        // --- Proceed with DB update only if there's no error ---
        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE events 
                    SET title = ?, description = ?, date = ?, venue = ?, 
                        total_tickets = ?, available_tickets = ?, price = ?, 
                        category = ?, image_path = ?, status = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND organizer_id = ?
                ");
                $stmt->execute([
                    $title, $description, $date, $venue, 
                    $total_tickets, $new_available_tickets, $price, 
                    $category, $image_path, $status,
                    $event_id, $_SESSION['user_id']
                ]);
                
                $success = "Event updated successfully!";
                
                // Refresh event data to show the latest changes
                $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
                $stmt->execute([$event_id]);
                $event = $stmt->fetch();
                
            } catch(PDOException $e) {
                $error = "Error updating event: " . $e->getMessage();
            }
        }
    }
}

// Get tickets sold count for display
$tickets_sold = $event['total_tickets'] - $event['available_tickets'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - EventHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-purple: #8a2be2;
            --secondary-pink: #e040fb;
            --dark-bg: #0f0519;
            --light-text: #e0b0ff;
            --card-bg: #ffffff;
            --input-bg: #f5f5f5;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; color: #333; background-color: #f9f8ff; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }

        /* ===== HEADER ===== */
        header { background: rgba(15, 5, 25, 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); position: sticky; width: 100%; top: 0; z-index: 1000; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .header-content { display: flex; justify-content: space-between; align-items: center; padding: 16px 0; }
        .logo { font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 1.8rem; display: flex; align-items: center; gap: 10px; color: white; text-decoration: none; }
        .logo i { color: var(--secondary-pink); }
        nav ul { display: flex; list-style: none; gap: 28px; }
        nav a { color: var(--light-text); text-decoration: none; font-weight: 600; padding: 6px 12px; border-radius: 8px; transition: all 0.25s ease; }
        nav a:hover, nav a.active { color: white; background: rgba(138, 43, 226, 0.25); }
        .auth-buttons { display: flex; align-items:center; gap: 12px; color: var(--light-text); }

        /* ===== BUTTONS ===== */
        .btn { padding: 9px 22px; border-radius: 10px; font-weight: 600; text-decoration: none; font-size: 0.98rem; transition: all 0.3s ease; display: inline-block; text-align: center; border: none; cursor: pointer; }
        .btn-primary { background: linear-gradient(135deg, var(--primary-purple), var(--secondary-pink)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(138, 43, 226, 0.4); }
        .btn-secondary { background: transparent; border: 2px solid var(--primary-purple); color: var(--primary-purple); }
        .btn-secondary:hover { background: rgba(138, 43, 226, 0.08); }

        /* ===== MAIN CONTENT & FORM ===== */
        main { padding: 4rem 0; }
        .page-header { text-align: center; margin-bottom: 2.5rem; }
        .page-header h1 { font-family: 'Montserrat', sans-serif; font-size: 2.8rem; color: #2d0b47; }
        .page-header p { color: var(--primary-purple); font-size: 1.15rem; }
        
        .card { background: var(--card-bg); border-radius: 20px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08); padding: 2.5rem; }
        .alert { padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px; font-weight: 500; }
        .alert-success { background: #e6f9f1; color: #1e8755; border: 1px solid #b3e6d1; }
        .alert-error { background: #fdeaea; color: #c82333; border: 1px solid #f5c6cb; }

        /* STATS CARDS */
        .event-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem; }
        .stat-card { background: linear-gradient(135deg, #f8f0ff, #e9d8ff); padding: 1.5rem; border-radius: 12px; text-align: center; border: 1px solid #e0b0ff; }
        .stat-card h4 { font-family: 'Montserrat', sans-serif; font-size: 2.2rem; color: var(--primary-purple); }
        .stat-card p { font-weight: 500; color: #6b46c1; }

        /* FORM ELEMENTS */
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #444; }
        .form-control { width: 100%; padding: 14px 18px; border-radius: 10px; border: 1px solid #ddd; font-size: 1rem; font-family: 'Poppins', sans-serif; background: var(--input-bg); transition: border-color 0.3s, box-shadow 0.3s; }
        .form-control:focus { border-color: var(--primary-purple); box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.15); outline: none; }
        textarea.form-control { resize: vertical; min-height: 120px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .form-actions { margin-top: 2rem; display: flex; gap: 1rem; align-items: center; }
        .image-preview { max-width: 200px; margin-top: 10px; border-radius: 8px; border: 1px solid #ddd; }
        
        /* ===== FOOTER ===== */
        footer { background: var(--dark-bg); color: #d8b4fe; padding: 3rem 0 2rem; }
        .footer-content { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 40px; margin-bottom: 2.5rem; }
        .footer-section h3 { color: white; margin-bottom: 1.2rem; }
        .footer-section ul { list-style: none; }
        .footer-section li { margin-bottom: 0.8rem; }
        .footer-section a { color: #d8b4fe; text-decoration: none; transition: color 0.2s; }
        .footer-section a:hover { color: white; }
        .footer-bottom { text-align: center; padding-top: 1.8rem; border-top: 1px solid rgba(255, 255, 255, 0.08); }

        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
            .page-header h1 { font-size: 2.2rem; }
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
                        <li><a href="dashboard_organizer.php" class="active">Dashboard</a></li>
                        <li><a href="my_events.php">My Events</a></li>
                    </ul>
                </nav>
                <div class="auth-buttons">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="page-header">
                <h1>Edit Your Event</h1>
                <p>Fine-tune the details to make your event a stunning success.</p>
            </div>

            <div class="card">
                <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
                <?php if($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>

                <div class="event-stats">
                    <div class="stat-card">
                        <h4><?php echo $tickets_sold; ?></h4>
                        <p>Tickets Sold</p>
                    </div>
                    <div class="stat-card">
                        <h4><?php echo $event['available_tickets']; ?></h4>
                        <p>Tickets Available</p>
                    </div>
                    <div class="stat-card">
                        <h4>$<?php echo number_format($tickets_sold * $event['price'], 2); ?></h4>
                        <p>Total Revenue</p>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="title">Event Title *</label>
                            <input type="text" id="title" name="title" class="form-control" value="<?php echo htmlspecialchars($event['title']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="concert" <?php echo $event['category'] == 'concert' ? 'selected' : ''; ?>>Concert</option>
                                <option value="conference" <?php echo $event['category'] == 'conference' ? 'selected' : ''; ?>>Conference</option>
                                <option value="workshop" <?php echo $event['category'] == 'workshop' ? 'selected' : ''; ?>>Workshop</option>
                                <option value="sports" <?php echo $event['category'] == 'sports' ? 'selected' : ''; ?>>Sports</option>
                                <option value="festival" <?php echo $event['category'] == 'festival' ? 'selected' : ''; ?>>Festival</option>
                                <option value="other" <?php echo $event['category'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" class="form-control" required><?php echo htmlspecialchars($event['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="event_image">Event Image</label>
                        <?php if (!empty($event['image_path']) && file_exists($event['image_path'])): ?>
                            <img src="<?php echo htmlspecialchars($event['image_path']); ?>" alt="Current Event Image" class="image-preview">
                        <?php endif; ?>
                        <input type="file" id="event_image" name="event_image" class="form-control" accept="image/jpeg, image/png, image/gif">
                        <small style="color: #666; margin-top: 5px; display:block;">Optional. Upload a new image to replace the current one. Max size: 5MB.</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="date">Date & Time *</label>
                            <input type="datetime-local" id="date" name="date" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($event['date'])); ?>" required min="<?php echo date('Y-m-d\TH:i'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="venue">Venue *</label>
                            <input type="text" id="venue" name="venue" class="form-control" value="<?php echo htmlspecialchars($event['venue']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                         <div class="form-group">
                            <label for="total_tickets">Total Tickets *</label>
                            <input type="number" id="total_tickets" name="total_tickets" class="form-control" value="<?php echo $event['total_tickets']; ?>" min="<?php echo $tickets_sold; ?>" required>
                            <small style="color: #666; margin-top: 5px; display:block;">Minimum <?php echo $tickets_sold; ?> (already sold).</small>
                        </div>
                        <div class="form-group">
                            <label for="price">Price per Ticket ($) *</label>
                            <input type="number" id="price" name="price" class="form-control" value="<?php echo $event['price']; ?>" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="status">Event Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="active" <?php echo $event['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="cancelled" <?php echo $event['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="completed" <?php echo $event['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Event</button>
                        <a href="my_events.php" class="btn btn-secondary">Back to My Events</a>
                    </div>
                </form>
            </div>
        </div>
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
                    </ul>
                </div>
                 <div class="footer-section">
                    <h3>For Organizers</h3>
                    <ul>
                        <li><a href="dashboard_organizer.php">Organizer Dashboard</a></li>
                        <li><a href="my_events.php">My Events</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> EventHub. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>