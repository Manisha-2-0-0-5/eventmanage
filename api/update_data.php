<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

try {
    $user_id = $_SESSION['user_id'];

    // Current time
    $current_time = date('M d, Y h:i:s A', time());

    // Upcoming count and nearest event
    $upcoming_stmt = $pdo->prepare("
        SELECT COUNT(*) as upcoming_count
        FROM bookings b 
        JOIN events e ON b.event_id = e.id 
        WHERE b.user_id = ? AND e.date > NOW() AND b.status = 'confirmed'
    ");
    $upcoming_stmt->execute([$user_id]);
    $upcoming_count = $upcoming_stmt->fetch()['upcoming_count'];

    $nearest_stmt = $pdo->prepare("
        SELECT e.title, e.date
        FROM bookings b 
        JOIN events e ON b.event_id = e.id 
        WHERE b.user_id = ? AND e.date > NOW() AND b.status = 'confirmed'
        ORDER BY e.date ASC 
        LIMIT 1
    ");
    $nearest_stmt->execute([$user_id]);
    $nearest_event = $nearest_stmt->fetch();
    $nearest_event_name = $nearest_event ? $nearest_event['title'] : 'No upcoming events';
    $nearest_event_date = $nearest_event ? $nearest_event['date'] : null;

    // Countdown
    $countdown = $nearest_event_date ? (strtotime($nearest_event_date) > time() ? 
        gmdate('d\d h\h i\m s\s', strtotime($nearest_event_date) - time()) : 'Event has started!') : '';

    // Recently attended events
    $recently_attended_stmt = $pdo->prepare("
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
    ");
    $recently_attended_stmt->execute([$user_id]);
    $recently_attended = $recently_attended_stmt->fetchAll();
    $recently_attended_data = array_map(function($booking) {
        $ended_seconds_ago = time() - strtotime($booking['date']);
        $ended_hours_ago = floor($ended_seconds_ago / 3600);
        $ended_minutes_ago = floor(($ended_seconds_ago % 3600) / 60);
        return [
            'id' => $booking['id'],
            'event_id' => $booking['event_id'],
            'title' => $booking['title'],
            'date' => $booking['date'],
            'venue' => $booking['venue'],
            'image_path' => $booking['image_path'],
            'category' => $booking['category'],
            'time_ago' => $ended_hours_ago > 0 ? "$ended_hours_ago hour" . ($ended_hours_ago > 1 ? 's' : '') : "$ended_minutes_ago minute" . ($ended_minutes_ago > 1 ? 's' : '')
        ];
    }, $recently_attended);

    // All bookings
    $bookings_stmt = $pdo->prepare("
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
    $bookings_stmt->execute([$user_id]);
    $bookings = $bookings_stmt->fetchAll();
    $bookings_data = array_map(function($booking) {
        return [
            'id' => $booking['id'],
            'event_id' => $booking['event_id'],
            'title' => $booking['title'],
            'date' => $booking['date'],
            'venue' => $booking['venue'],
            'tickets' => $booking['tickets'],
            'total_price' => $booking['total_price'],
            'status' => $booking['status'],
            'image_path' => $booking['image_path'],
            'category' => $booking['category'],
            'event_started' => strtotime($booking['date']) <= time()
        ];
    }, $bookings);

    echo json_encode([
        'current_time' => $current_time,
        'upcoming_count' => $upcoming_count,
        'nearest_event_name' => $nearest_event_name,
        'countdown' => $countdown,
        'recently_attended' => $recently_attended_data,
        'bookings' => $bookings_data
    ]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}