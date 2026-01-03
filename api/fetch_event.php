<?php
require_once '../db.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Event ID required']);
    exit();
}

$event_id = $_GET['id'];

try {
    $stmt = $pdo->prepare("
        SELECT e.*, u.name as organizer_name 
        FROM events e 
        JOIN users u ON e.organizer_id = u.id 
        WHERE e.id = ?
    ");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($event) {
        echo json_encode(['success' => true, 'event' => $event]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error fetching event']);
}
?>