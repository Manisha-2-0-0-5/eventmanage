<?php
session_start();
require_once '../db.php';

// Authenticate user
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

if (!$booking_id) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid booking ID provided.'];
    // CORRECTED PATH 1
    header('Location: ../dashboard_user.php');
    exit();
}

// Fetch booking details and verify ownership
$stmt = $pdo->prepare("
    SELECT b.*, e.title AS event_title, e.date AS event_date, e.id AS event_id
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Booking not found.'];
    // CORRECTED PATH 2
    header('Location: ../dashboard_user.php');
    exit();
}

// Pre-flight checks before showing the form
if ($booking['status'] === 'cancelled') {
    $_SESSION['flash'] = ['type' => 'warning', 'message' => 'This booking is already cancelled.'];
    // CORRECTED PATH 3
    header('Location: ../dashboard_user.php');
    exit();
}
if (strtotime($booking['event_date']) <= time()) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Cannot cancel a booking for a past event.'];
    // CORRECTED PATH 4
    header('Location: ../dashboard_user.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cancellation_reason = trim($_POST['cancellation_reason']);

    if (empty($cancellation_reason)) {
        $_SESSION['flash_cancel'] = ['type' => 'danger', 'message' => 'Please provide a reason for the cancellation.'];
        header('Location: cancel_booking.php?id=' . $booking_id);
        exit();
    }

    try {
        $pdo->beginTransaction();

        $update_booking = $pdo->prepare("
            UPDATE bookings 
            SET status = 'cancelled', cancellation_reason = ?, cancelled_at = NOW()
            WHERE id = ? AND user_id = ?
        ");
        $update_booking->execute([$cancellation_reason, $booking_id, $user_id]);

        $update_event = $pdo->prepare("
            UPDATE events 
            SET available_tickets = available_tickets + ?
            WHERE id = ?
        ");
        $update_event->execute([$booking['tickets'], $booking['event_id']]);

        $pdo->commit();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Your booking was cancelled successfully.'];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'An error occurred. Please try again.'];
    }

    // CORRECTED PATH 5
    header('Location: ../dashboard_user.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Booking - EventHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* All your existing theme CSS */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f8f5ff; color: #2d0b47; }
        .container { width: 90%; max-width: 800px; margin: 0 auto; }
        header { background: rgba(15, 5, 25, 0.94); backdrop-filter: blur(10px); position: sticky; width: 100%; top: 0; z-index: 1000; }
        .header-content { display: flex; max-width:1200px; margin:0 auto; width:90%; justify-content: space-between; align-items: center; padding: 16px 0; }
        .logo { font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 1.8rem; display: flex; align-items: center; gap: 10px; color: white; text-decoration: none; }
        .logo i { color: #e040fb; }
        nav ul { display: flex; list-style: none; gap: 28px; }
        nav a { color: #e0b0ff; text-decoration: none; font-weight: 600; padding: 6px 12px; border-radius: 8px; transition: all 0.25s ease; }
        nav a:hover, nav a.active { color: white; background: rgba(138, 43, 226, 0.25); }
        .auth-buttons { display: flex; align-items:center; gap: 12px; color: #e0b0ff; }
        .btn { padding: 10px 24px; border-radius: 10px; font-weight: 600; text-decoration: none; transition: all 0.3s ease; display: inline-block; text-align: center; border: none; cursor: pointer; font-size: 1rem; }
        .btn-primary { background: linear-gradient(135deg, #8a2be2, #e040fb); color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; transform: translateY(-2px); }
        .btn-secondary { background: transparent; border: 2px solid #d8b4fe; color: #6b46c1; }
        .btn-secondary:hover { background: #f0e6ff; }
        main { padding-top: 100px; padding-bottom: 3rem; }
        .page-header { text-align: center; margin-bottom: 2.5rem; }
        .page-header h1 { font-family: 'Montserrat', sans-serif; font-size: 2.6rem; color: #2d0b47; }
        .page-header p { color: #6b46c1; font-size: 1.15rem; }
        .card { background: white; border-radius: 18px; padding: 30px; box-shadow: 0 6px 25px rgba(0,0,0,0.1); }
        .booking-details h3 { font-family: 'Montserrat', sans-serif; margin-bottom: 1.5rem; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem; }
        .detail-item { background: #f9f8ff; padding: 12px; border-radius: 8px; border-left: 3px solid #d8b4fe; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; }
        .form-control { width: 100%; padding: 14px; border-radius: 10px; border: 1px solid #ddd; font-size: 1rem; font-family: 'Poppins', sans-serif; }
        .alert { padding: 1rem; border-radius: 10px; margin: 1.5rem 0; display: flex; align-items: center; gap: 10px; font-weight: 500; }
        .alert-warning { background: #fffbeb; color: #b45309; }
        .alert-danger { background: #fdeaea; color: #c82333; }
        .form-actions { display: flex; gap: 1rem; justify-content: flex-end; }
        footer { background: #0f0519; color: #d8b4fe; padding: 3rem 0 2rem; margin-top: 3rem; }
        .footer-content { display: flex; max-width:1200px; margin:0 auto; width:90%; justify-content: space-between; flex-wrap: wrap; gap: 40px; margin-bottom: 2.5rem; }
        .footer-section { flex: 1; min-width: 250px; }
        .footer-section h3 { color: white; margin-bottom: 1.2rem; }
        .footer-section ul { list-style: none; }
        .footer-section ul li { margin-bottom: 0.8rem; }
        .footer-section a { color: #d8b4fe; text-decoration: none; }
        .footer-bottom { text-align: center; padding-top: 1.8rem; border-top: 1px solid rgba(255, 255, 255, 0.08); max-width:1200px; margin:0 auto; width:90%;}
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <a href="../index.php" class="logo">
                <i class="fas fa-ticket-alt"></i>
                <span>EventHub</span>
            </a>
            <nav>
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../events.php">Events</a></li>
                    <li><a href="../dashboard_user.php" class="active">My Events</a></li>
                </ul>
            </nav>
            <div class="auth-buttons">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                 <a href="../auth/logout.php" class="btn btn-primary">Logout</a>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="page-header">
                <h1>Cancel Your Booking</h1>
                <p>Please confirm the details below before cancelling.</p>
            </div>

            <div class="card">
                <?php if (isset($_SESSION['flash_cancel'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['flash_cancel']['type']; ?>">
                        <?php echo $_SESSION['flash_cancel']['message']; ?>
                    </div>
                    <?php unset($_SESSION['flash_cancel']); ?>
                <?php endif; ?>

                <div class="booking-details">
                    <h3>Booking Details</h3>
                    <div class="details-grid">
                        <div class="detail-item"><strong>Event:</strong> <?php echo htmlspecialchars($booking['event_title']); ?></div>
                        <div class="detail-item"><strong>Date:</strong> <?php echo date('M j, Y, g:i A', strtotime($booking['event_date'])); ?></div>
                        <div class="detail-item"><strong>Tickets:</strong> <?php echo $booking['tickets']; ?></div>
                        <div class="detail-item"><strong>Total Paid:</strong> $<?php echo number_format($booking['total_price'], 2); ?></div>
                    </div>
                </div>

                <form method="POST" action="cancel_booking.php?id=<?php echo $booking_id; ?>">
                    <div class="form-group">
                        <label for="cancellation_reason">Reason for Cancellation *</label>
                        <textarea name="cancellation_reason" id="cancellation_reason" class="form-control" rows="4" required placeholder="e.g., Change of plans, scheduling conflict..."></textarea>
                    </div>

                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> 
                        This action is permanent and cannot be undone.
                    </div>

                    <div class="form-actions">
                        <a href="../dashboard_user.php" class="btn btn-secondary">Go Back</a>
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to permanently cancel this booking?')">
                            <i class="fas fa-times-circle"></i> Confirm Cancellation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>EventHub</h3>
                <p>Your one-stop platform for event management and ticketing solutions.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../events.php">Events</a></li>
                    <li><a href="../dashboard_user.php">My Events</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Support</h3>
                <ul>
                    <li><a href="#">Help Center</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> EventHub. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>