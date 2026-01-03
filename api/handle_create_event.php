<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $date = $_POST['date'];
    $venue = $_POST['venue'];
    $total_tickets = $_POST['total_tickets'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO events (organizer_id, title, description, date, venue, total_tickets, available_tickets, price, category) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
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
            $category
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Event created successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error creating event']);
    }
}
?>