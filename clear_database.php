<?php
session_start();
require_once 'db.php'; // Adjust path if necessary

if (!isset($_SESSION['user_id'])) {
    die("Please log in to perform this action.");
}

// Check if the request is intentional
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['confirm'])) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Confirm Database Clear - EventHub</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Poppins', sans-serif; background: #f8f5ff; color: #2d0b47; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
            .container { background: rgba(255,255,255,0.8); backdrop-filter: blur(10px); border-radius: 18px; padding: 30px; box-shadow: 0 6px 25px rgba(0,0,0,0.1); border: 1px solid rgba(138,43,226,0.1); text-align: center; }
            h2 { font-family: 'Montserrat', sans-serif; font-size: 1.8rem; margin-bottom: 1rem; }
            p { color: #666; margin-bottom: 1.5rem; }
            .btn { padding: 9px 22px; border-radius: 10px; font-weight: 600; text-decoration: none; font-size: 0.98rem; transition: all 0.3s ease; display: inline-block; text-align: center; cursor: pointer; border: none; margin: 0 10px; }
            .btn-primary { background: linear-gradient(135deg, #8a2be2, #e040fb); color: white; }
            .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(138,43,226,0.4); }
            .btn-secondary { background: transparent; border: 2px solid #8a2be2; color: #8a2be2; }
            .btn-secondary:hover { background: rgba(138, 43, 226, 0.08); }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>Confirm Database Clear</h2>
            <p>This action will permanently delete all data from all tables (e.g., events, bookings). Are you sure?</p>
            <form method="POST" action="">
                <input type="hidden" name="confirm" value="yes">
                <button type="submit" class="btn btn-primary">Yes, Clear All Data</button>
                <a href="dashboard_user.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit();
}

try {
    $pdo->beginTransaction();

    // List of tables to clear (adjust according to your schema)
    $tables = ['bookings', 'events']; // Add other tables as needed

    foreach ($tables as $table) {
        $stmt = $pdo->prepare("TRUNCATE TABLE $table");
        $stmt->execute();
    }

    $pdo->commit();
    $_SESSION['booking_message'] = ['success' => true, 'message' => 'All data has been successfully cleared from the database.'];
    header('Location:booking_result.php');
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['booking_message'] = ['success' => false, 'message' => 'Error clearing database: ' . $e->getMessage()];
    header('Location:booking_result.php');
    exit();
}
?>