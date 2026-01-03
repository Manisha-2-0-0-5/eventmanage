<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

$data = json_decode(file_get_contents('php://input'), true);
$event_id = (int)($data['event_id'] ?? 0);

try {
    // Check if event exists and is sold out
    $stmt = $pdo->prepare("SELECT id FROM events WHERE id = ? AND available_tickets = 0 AND status = 'active'");
    $stmt->execute([$event_id]);
    if (!$stmt->fetch()) {
        throw new Exception('Event not available for waitlist.');
    }

    // Add to waitlist
    $stmt = $pdo->prepare("INSERT IGNORE INTO waitlist (user_id, event_id) VALUES (?, ?)");
    $stmt->execute([$_SESSION['user_id'], $event_id]);

    echo json_encode(['success' => true, 'message' => 'You’ve joined the waitlist!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>