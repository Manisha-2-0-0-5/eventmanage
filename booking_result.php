<?php
session_start();
if (!isset($_SESSION['booking_message'])) {
    header('Location: dashboard_user.php');
    exit();
}
$message = $_SESSION['booking_message'];
unset($_SESSION['booking_message']); // Clear the session variable after use
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Result - EventHub</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* All your existing CSS */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f8f5ff; display: flex; flex-direction: column; min-height: 100vh; }
        header { background: rgba(15, 5, 25, 0.95); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; width: 100%; }
        .header-content { display: flex; max-width: 1200px; margin: 0 auto; width: 90%; justify-content: space-between; align-items: center; padding: 1.5rem 0; }
        .logo { font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 1.8rem; display: flex; align-items: center; gap: 0.75rem; color: #fff; text-decoration: none; }
        .logo i { color: #e040fb; }
        .btn { padding: 0.75rem 1.5rem; border-radius: 10px; font-weight: 600; text-decoration: none; display: inline-block; border: none; cursor: pointer; }
        .btn-primary { background: linear-gradient(135deg, #8a2be2, #e040fb); color: #fff; }
        main { flex: 1; display: flex; justify-content: center; align-items: center; padding: 2rem 0; }
        .container { width: 90%; max-width: 500px; margin: 0 auto; text-align: center; }
        .card { background: #fff; border-radius: 20px; padding: 2.5rem; box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1); }
        .alert { padding: 1.25rem; border-radius: 12px; margin-bottom: 2rem; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 0.75rem; font-size: 1.1rem; }
        .alert-success { background: rgba(34, 197, 94, 0.15); color: #166534; }
        .alert-danger { background: rgba(239, 68, 68, 0.15); color: #991b1b; }
        .alert i { font-size: 1.3rem; }
        footer { background: #0f0519; color: #d8b4fe; padding: 2rem 0; margin-top: auto; }
        .footer-content { max-width: 1200px; margin: 0 auto; width: 90%; text-align: center; }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <a href="index.php" class="logo">
                <i class="fas fa-ticket-alt"></i>
                <span>EventHub</span>
            </a>
            <nav>
                </nav>
            <div class="auth-buttons">
                <?php if(isset($_SESSION['user_name'])): ?>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="auth/logout.php" class="btn btn-primary">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="card">
                <?php if ($message['success']): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> 
                        <?php echo htmlspecialchars($message['message']); ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <?php echo htmlspecialchars($message['message']); ?>
                    </div>
                <?php endif; ?>
                
                <a href="dashboard_user.php" class="btn btn-primary">
                    Back to My Events
                </a>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <p>&copy; <?php echo date("Y"); ?> EventHub. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>