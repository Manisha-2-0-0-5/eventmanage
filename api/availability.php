<?php
header('Content-Type: application/json');
require_once '../db.php';

$event_id = (int)($_GET['event_id'] ?? 0);
$stmt = $pdo->prepare("SELECT available_tickets FROM events WHERE id = ? AND status = 'active'");
$stmt->execute([$event_id]);
$result = $stmt->fetch();

echo json_encode(['available' => $result ? (int)$result['available_tickets'] : 0]);
?>