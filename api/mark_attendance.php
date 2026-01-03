<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = $_POST['booking_id'];
    
    try {
        // Check if booking exists and belongs to organizer's event
        $stmt = $pdo->prepare("
            SELECT b.id 
            FROM bookings b 
            JOIN events e ON b.event_id = e.id 
            WHERE b.id = ? AND e.organizer_id = ?
        ");
        $stmt->execute([$booking_id, $_SESSION['user_id']]);
        $booking = $stmt->fetch();
        
        if (!$booking) {
            echo json_encode(['success' => false, 'message' => 'Booking not found or unauthorized']);
            exit();
        }
        
        // Mark attendance
        $stmt = $pdo->prepare("INSERT INTO attendance (booking_id) VALUES (?)");
        $stmt->execute([$booking_id]);
        
        echo json_encode(['success' => true, 'message' => 'Attendance marked successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error marking attendance']);
    }
}
?>