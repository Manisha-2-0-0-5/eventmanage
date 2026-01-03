<?php
require_once '../db.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT e.*, u.name as organizer_name 
        FROM events e 
        JOIN users u ON e.organizer_id = u.id 
        WHERE e.date > NOW() 
        ORDER BY e.date ASC
    ");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'events' => $events]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error fetching events']);
}
?>