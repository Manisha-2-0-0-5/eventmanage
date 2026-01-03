<?php
session_start();
require_once 'db.php';

$events = []; // Placeholder for event data from database
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'organizer') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $date = $_POST['date'] ?? '';
    $location = $_POST['location'] ?? '';

    if ($title && $date && $location) {
        $stmt = $pdo->prepare("INSERT INTO events (title, description, date, location, organizer_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $date, $location, $_SESSION['user_id']]);
        header('Location: events.php');
        exit();
    } else {
        $error = "All fields are required.";
    }
}

// Fetch events (placeholder query)
$stmt = $pdo->query("SELECT * FROM events");
$events = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventHub - Events</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="margin: 0; font-family: 'Arial', sans-serif; background-color: #f4f4f4; color: #333;">
    <header style="background-color: #8a2be2; padding: 1rem; color: #fff; display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center;">
            <i class="fas fa-ticket-alt" style="margin-right: 0.5rem;"></i>
            <span style="font-size: 1.5rem; font-weight: bold;">EventHub</span>
        </div>
        <nav style="display: flex; gap: 1rem;">
            <a href="index.php" style="color: #fff; text-decoration: none; font-weight: 500;">Home</a>
            <a href="events.php" style="color: #fff; text-decoration: none; font-weight: 500;">Events</a>
            <a href="about.php" style="color: #fff; text-decoration: none; font-weight: 500;">About</a>
        </nav>
        <div style="display: flex; gap: 1rem;">
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard_<?php echo $_SESSION['user_role'] == 'organizer' ? 'organizer' : 'user'; ?>.php" style="color: #fff; text-decoration: none; padding: 0.5rem 1rem; border: 2px solid #fff; border-radius: 5px;">Dashboard</a>
                <a href="auth/logout.php" style="color: #8a2be2; text-decoration: none; background-color: #fff; padding: 0.5rem 1rem; border-radius: 5px;">Logout</a>
            <?php else: ?>
                <a href="auth/login.php" style="color: #fff; text-decoration: none; padding: 0.5rem 1rem; border: 2px solid #fff; border-radius: 5px;">Login</a>
                <a href="auth/register.php" style="color: #8a2be2; text-decoration: none; background-color: #fff; padding: 0.5rem 1rem; border-radius: 5px;">Sign Up</a>
            <?php endif; ?>
        </div>
    </header>

    <main style="padding: 2rem;">
        <h1 style="text-align: center; color: #4b0082; margin-bottom: 2rem;">All Events</h1>

        <?php if ($error): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem; text-align: center;"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'organizer'): ?>
            <div style="background-color: #fff; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); margin-bottom: 2rem;">
                <h2 style="color: #4b0082; margin-bottom: 1rem;">Create New Event</h2>
                <form method="POST" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Event Title</label>
                        <input type="text" name="title" style="width: 100%; padding: 0.75rem; border: 2px solid #8a2be2; border-radius: 5px; font-size: 1rem;" required>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Description</label>
                        <textarea name="description" style="width: 100%; padding: 0.75rem; border: 2px solid #8a2be2; border-radius: 5px; font-size: 1rem; resize: vertical; min-height: 100px;"></textarea>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Date</label>
                        <input type="date" name="date" style="width: 100%; padding: 0.75rem; border: 2px solid #8a2be2; border-radius: 5px; font-size: 1rem;" required>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Location</label>
                        <input type="text" name="location" style="width: 100%; padding: 0.75rem; border: 2px solid #8a2be2; border-radius: 5px; font-size: 1rem;" required>
                    </div>
                    <button type="submit" style="background-color: #8a2be2; color: #fff; padding: 0.75rem 1.5rem; border: none; border-radius: 5px; cursor: pointer; font-size: 1rem; transition: background-color 0.3s;">Create Event</button>
                </form>
            </div>
        <?php endif; ?>

        <div style="display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
            <?php foreach ($events as $event): ?>
                <div style="background-color: #fff; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                    <h3 style="color: #4b0082; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($event['title']); ?></h3>
                    <p style="margin-bottom: 0.5rem; color: #555;"><?php echo htmlspecialchars($event['description']); ?></p>
                    <p style="font-weight: 500; color: #666;">Date: <?php echo htmlspecialchars($event['date']); ?></p>
                    <p style="font-weight: 500; color: #666;">Location: <?php echo htmlspecialchars($event['location']); ?></p>
                    <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] === 'organizer' && $event['organizer_id'] == $_SESSION['user_id'])): ?>
                        <a href="edit_event.php?id=<?php echo $event['id']; ?>" style="color: #8a2be2; text-decoration: none; font-weight: 500;">Edit</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <footer style="background-color: #4b0082; color: #fff; padding: 2rem 0; text-align: center; margin-top: 2rem;">
        <div style="max-width: 1200px; margin: 0 auto; padding: 0 1rem;">
            <p>&copy; 2025 EventHub. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>