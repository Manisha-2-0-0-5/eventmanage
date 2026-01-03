<?php
session_start();
require_once 'db.php';

// Authenticate user
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

// Get the event ID from the URL
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$user_id = $_SESSION['user_id'];

if (!$event_id) {
    // Redirect if the event ID is missing
    header('Location: events.php');
    exit();
}

// Fetch details of the existing booking
$stmt = $pdo->prepare("
    SELECT b.tickets, e.title, e.available_tickets 
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    WHERE b.user_id = ? AND b.event_id = ? AND b.status = 'confirmed'
");
$stmt->execute([$user_id, $event_id]);
$booking_details = $stmt->fetch();

if (!$booking_details) {
    // If no existing booking is found, redirect away
    header('Location: event_details.php?id=' . $event_id);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Booking - EventHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f8f5ff; color: #2d0b47; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background: white; border-radius: 18px; padding: 30px; box-shadow: 0 6px 25px rgba(0,0,0,0.1); text-align: center; max-width: 500px; width: 90%; }
        h2 { font-family: 'Montserrat', sans-serif; font-size: 1.8rem; margin-bottom: 1rem; }
        p { color: #666; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        label { font-weight: 600; display: block; margin-bottom: 0.5rem; }
        input[type="number"] { padding: 12px; font-size: 1rem; border: 1px solid #d8b4fe; border-radius: 8px; width: 120px; text-align: center; }
        .btn { padding: 9px 22px; border-radius: 10px; font-weight: 600; text-decoration: none; font-size: 0.98rem; transition: all 0.3s ease; display: inline-block; text-align: center; cursor: pointer; border: none; margin: 0 10px; }
        .btn-primary { background: linear-gradient(135deg, #8a2be2, #e040fb); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(138,43,226,0.4); }
        .btn-secondary { background: transparent; border: 2px solid #8a2be2; color: #8a2be2; }
        .btn-secondary:hover { background: rgba(138, 43, 226, 0.08); }
    </style>
</head>
<body>
    <div class="container">
        <h2>Booking Already Exists</h2>
        <p>You have a booking for "<?php echo htmlspecialchars($booking_details['title']); ?>" with <?php echo $booking_details['tickets']; ?> ticket(s).</p>
        <p>Would you like to update the quantity?</p>
        
        <form method="POST" action="api/handle_booking.php">
            <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
            <div class="form-group">
                <label for="new_quantity">New Quantity:</label>
                <input type="number" name="new_quantity" id="new_quantity" min="1" max="<?php echo $booking_details['available_tickets'] + $booking_details['tickets']; ?>" value="<?php echo $booking_details['tickets']; ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Booking</button>
            <a href="events.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>