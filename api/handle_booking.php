<?php
session_start();
require_once '../db.php';

// Set header to return JSON
header('Content-Type: application/json');

// Authenticate user
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- CORRECTED VALIDATION ---
    // Check for event_id and EITHER quantity (for new) OR new_quantity (for update)
    if (!isset($_POST['event_id']) || (!isset($_POST['quantity']) && !isset($_POST['new_quantity']))) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking request. Missing required data.']);
        exit();
    }

    $event_id = (int)$_POST['event_id'];
    $user_id = $_SESSION['user_id'];
    
    // Determine if this is a new booking or an update
    $is_update = isset($_POST['new_quantity']);
    $tickets_to_book = $is_update ? (int)$_POST['new_quantity'] : (int)$_POST['quantity'];

    if ($tickets_to_book <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid number of tickets.']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        // Lock both event and booking rows to prevent race conditions
        $event_stmt = $pdo->prepare("SELECT available_tickets, price FROM events WHERE id = ? FOR UPDATE");
        $event_stmt->execute([$event_id]);
        $event = $event_stmt->fetch();

        if (!$event) {
            throw new Exception('Event not found.');
        }

        $booking_stmt = $pdo->prepare("SELECT id, tickets FROM bookings WHERE user_id = ? AND event_id = ? AND status = 'confirmed' FOR UPDATE");
        $booking_stmt->execute([$user_id, $event_id]);
        $existing_booking = $booking_stmt->fetch();

        if ($is_update) {
            // --- UPDATE LOGIC ---
            if (!$existing_booking) {
                throw new Exception('Original booking not found to update.');
            }
            
            $tickets_difference = $tickets_to_book - $existing_booking['tickets'];

            // Check if enough tickets are available for the change
            if ($event['available_tickets'] < $tickets_difference) {
                throw new Exception('Not enough tickets available for this update.');
            }

            $new_total_price = $event['price'] * $tickets_to_book;
            
            $update_booking_stmt = $pdo->prepare("UPDATE bookings SET tickets = ?, total_price = ? WHERE id = ?");
            $update_booking_stmt->execute([$tickets_to_book, $new_total_price, $existing_booking['id']]);

            $update_event_stmt = $pdo->prepare("UPDATE events SET available_tickets = available_tickets - ? WHERE id = ?");
            $update_event_stmt->execute([$tickets_difference, $event_id]);
            
            $message = 'Booking updated successfully to ' . $tickets_to_book . ' tickets!';

        } else {
            // --- NEW BOOKING LOGIC ---
            if ($existing_booking) {
                // If user tries to book again, show them the update prompt page
                // We need to stop the transaction and show the HTML page
                $pdo->rollBack();
                // This part of the code now lives in its own file: update_prompt.php
                // We redirect the user to it.
                header('Location: ../update_prompt.php?event_id=' . $event_id);
                exit();
            }

            if ($event['available_tickets'] < $tickets_to_book) {
                throw new Exception('Not enough tickets available.');
            }
            
            $total_price = $event['price'] * $tickets_to_book;
            
            $insert_stmt = $pdo->prepare(
                "INSERT INTO bookings (user_id, event_id, tickets, total_price, status) 
                 VALUES (?, ?, ?, ?, 'confirmed')"
            );
            $insert_stmt->execute([$user_id, $event_id, $tickets_to_book, $total_price]);
            
            $update_event_stmt = $pdo->prepare("UPDATE events SET available_tickets = available_tickets - ? WHERE id = ?");
            $update_event_stmt->execute([$tickets_to_book, $event_id]);

            $message = 'Booking confirmed successfully with ' . $tickets_to_book . ' tickets!';
        }
        
        $pdo->commit();
        $_SESSION['booking_message'] = ['success' => true, 'message' => $message];
        
    } catch(Exception $e) {
        $pdo->rollBack();
        $_SESSION['booking_message'] = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
    
    // Redirect to a result page to show the message
    header('Location: ../booking_result.php');
    exit();
}
?>