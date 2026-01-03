<?php
session_start();
require_once 'db.php';

// Authenticate and authorize the user
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'organizer') {
    header('Location: auth/login.php');
    exit();
}

// Check if an event ID is provided
if (!isset($_GET['id'])) {
    header('Location: my_events.php?error=missing_id');
    exit();
}

$event_id = (int)$_GET['id'];
$organizer_id = $_SESSION['user_id'];

try {
    // Check if the event exists and belongs to the organizer
    $check_stmt = $pdo->prepare("SELECT id, title FROM events WHERE id = ? AND organizer_id = ?");
    $check_stmt->execute([$event_id, $organizer_id]);
    $event = $check_stmt->fetch();

    if (!$event) {
        header('Location: my_events.php?error=event_not_found');
        exit();
    }

    // Delete the event (cascading deletes will handle related records)
    $delete_stmt = $pdo->prepare("DELETE FROM events WHERE id = ? AND organizer_id = ?");
    $delete_stmt->execute([$event_id, $organizer_id]);

    if ($delete_stmt->rowCount() > 0) {
        header('Location: my_events.php?success=event_deleted');
    } else {
        header('Location: my_events.php?error=delete_failed');
    }

} catch (PDOException $e) {
    error_log("Event deletion error: " . $e->getMessage());
    header('Location: my_events.php?error=db_error');
}

exit();