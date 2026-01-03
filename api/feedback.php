<?php
session_start();
require_once '../db.php';

// Redirect if not logged in or not a user
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'user') {
    header('Location: ../auth/login.php');
    exit;
}

$event_id = $_GET['event_id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Fetch event and check eligibility
$stmt = $pdo->prepare("
    SELECT e.id, e.title, e.date
    FROM events e
    JOIN bookings b ON e.id = b.event_id
    WHERE e.id = ? AND b.user_id = ? AND e.date < NOW()
");
$stmt->execute([$event_id, $user_id]);
$event = $stmt->fetch();

if (!$event) {
    die("<h2 style='text-align:center; padding:2rem; font-family: Poppins, sans-serif; color:#8a2be2;'>You are not eligible to submit feedback for this event.</h2>");
}

// Check if feedback already exists
$feedback_stmt = $pdo->prepare("SELECT * FROM feedback WHERE event_id = ? AND user_id = ?");
$feedback_stmt->execute([$event_id, $user_id]);
$existing_feedback = $feedback_stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing_feedback) {
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a rating by clicking on a star.";
    } elseif (strlen($comment) < 10) {
        $error = "Your comment must be at least 10 characters long.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$event_id, $user_id, $rating, $comment]);
        $success = "Thank you for your valuable feedback!";
        // Set this to true to immediately hide the form after successful submission
        $existing_feedback = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback for <?= htmlspecialchars($event['title']) ?> - EventHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f8f5ff; color: #2d0b47; line-height: 1.6; }
        .container { width: 90%; max-width: 900px; margin: 0 auto; padding: 2rem 0; }

        /* ===== HEADER ===== */
        header { background: rgba(15, 5, 25, 0.95); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; }
        .header-content { display: flex; max-width: 1200px; margin: 0 auto; width: 90%; justify-content: space-between; align-items: center; padding: 1.5rem 0; }
        .logo { font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 2rem; display: flex; align-items: center; gap: 0.5rem; color: #fff; text-decoration: none; transition: color 0.3s; }
        .logo i { color: #e040fb; font-size: 1.5rem; }
        .logo:hover { color: #e0b0ff; }
        nav ul { display: flex; list-style: none; gap: 1.5rem; }
        nav a { color: #e0b0ff; text-decoration: none; font-weight: 600; padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.3s ease; }
        nav a:hover, nav a.active { color: #fff; background: rgba(138, 43, 226, 0.3); }
        .auth-buttons { display: flex; align-items: center; gap: 1rem; }
        .auth-buttons span { color: #e0b0ff; font-weight: 500; }
        .btn { padding: 0.75rem 1.5rem; border-radius: 10px; font-weight: 600; text-decoration: none; transition: all 0.3s ease; display: inline-block; text-align: center; border: none; cursor: pointer; font-size: 1rem; }
        .btn-primary { background: linear-gradient(135deg, #8a2be2, #e040fb); color: #fff; }
        .btn-primary:hover { background: linear-gradient(135deg, #6a1b9a, #c32bd0); }
        .btn-secondary { background: transparent; border: 2px solid #d8b4fe; color: #6b46c1; }
        .btn-secondary:hover { background: #d8b4fe; color: #2d0b47; }

        main { padding-top: 6rem; padding-bottom: 3rem; }
        .page-header { text-align: center; margin-bottom: 3rem; }
        .page-header h1 { font-family: 'Montserrat', sans-serif; font-size: 2.8rem; color: #2d0b47; margin-bottom: 0.5rem; }
        .page-header p { color: #6b46c1; font-size: 1.2rem; font-weight: 500; }
        .card { background: #fff; border-radius: 20px; padding: 2.5rem; box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1); text-align: center; animation: fadeIn 0.5s ease-in; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .form-group { margin-bottom: 2rem; text-align: left; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.75rem; color: #4a2c6a; }
        .form-control { width: 100%; padding: 1rem; border-radius: 12px; border: 2px solid #e0d6f5; font-size: 1rem; font-family: 'Poppins', sans-serif; resize: vertical; transition: border-color 0.3s, box-shadow 0.3s; }
        .form-control:focus { outline: none; border-color: #8a2be2; box-shadow: 0 0 10px rgba(138, 43, 226, 0.2); }
        .alert { padding: 1.25rem; border-radius: 12px; margin-bottom: 2rem; font-weight: 500; display: flex; align-items: center; gap: 0.5rem; }
        .alert-success { background-color: #e8f5e9; color: #2e7d32; }
        .alert-danger { background-color: #fce4e4; color: #c62828; }
        .form-actions { display: flex; gap: 1.5rem; justify-content: flex-end; }
        
        /* Star Rating */
        .rating { display: flex; justify-content: center; gap: 0.5rem; margin-bottom: 2rem; }
        .star { font-size: 2.5rem; color: #ddd; cursor: pointer; transition: color 0.2s, transform 0.2s; }
        .star:hover { transform: scale(1.2); color: #ffd700; }
        .rating:not(:hover) .star.active, .rating:hover .star:hover, .rating:hover .star:hover ~ .star { color: #ffd700; }
        .back-link { text-decoration: none; font-weight: 500; color: #8a2be2; transition: color 0.3s; }
        .back-link:hover { color: #6a1b9a; }

        footer { background: #0f0519; color: #d8b4fe; padding: 3rem 0 2rem; margin-top: 3rem; text-align: center; }
        footer .container { max-width: 1200px; }

        @media (max-width: 768px) {
            .header-content { flex-direction: column; gap: 1rem; }
            .page-header h1 { font-size: 2.2rem; }
            .card { padding: 1.5rem; }
            .form-group { margin-bottom: 1.5rem; }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <a href="../index.php" class="logo">
                <i class="fas fa-ticket-alt"></i>
                <span>EventHub</span>
            </a>
            <nav>
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="../events.php">Events</a></li>
                    <li><a href="../dashboard_user.php" class="active">My Events</a></li>
                </ul>
            </nav>
            <div class="auth-buttons">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="../auth/logout.php" class="btn btn-primary">Logout</a>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="page-header">
                <h1>Event Feedback</h1>
                <p>How was your experience at "<?= htmlspecialchars($event['title']) ?>"?</p>
            </div>

            <div class="card">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
                    <a href="../dashboard_user.php" class="btn btn-primary">Back to My Events</a>
                
                <?php elseif ($existing_feedback): ?>
                    <div class="alert alert-success"><i class="fas fa-info-circle"></i> You have already submitted feedback for this event. Thank you!</div>
                    <a href="../dashboard_user.php" class="btn btn-primary">Back to My Events</a>

                <?php else: ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label>Your Rating</label>
                            <div class="rating" id="rating-stars">
                                <span class="star" data-value="1">★</span>
                                <span class="star" data-value="2">★</span>
                                <span class="star" data-value="3">★</span>
                                <span class="star" data-value="4">★</span>
                                <span class="star" data-value="5">★</span>
                            </div>
                            <input type="hidden" id="rating-input" name="rating" value="0">
                        </div>

                        <div class="form-group">
                            <label for="comment">Your Feedback (min. 10 characters)</label>
                            <textarea name="comment" id="comment" class="form-control" required placeholder="Tell us about your experience..."><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Submit Feedback</button>
                            <a href="../dashboard_user.php" class="back-link">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2023 EventHub. All rights reserved.</p>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('rating-stars')) {
                const stars = document.querySelectorAll('.star');
                const ratingInput = document.getElementById('rating-input');

                function updateStars(rating) {
                    stars.forEach(star => {
                        star.classList.toggle('active', star.dataset.value <= rating);
                    });
                }

                stars.forEach(star => {
                    star.addEventListener('click', function() {
                        ratingInput.value = this.dataset.value;
                        updateStars(this.dataset.value);
                    });
                });

                const ratingContainer = document.querySelector('.rating');
                ratingContainer.addEventListener('mouseleave', function() {
                    updateStars(ratingInput.value);
                });

                stars.forEach(star => {
                    star.addEventListener('mouseover', function() {
                        updateStars(this.dataset.value);
                    });
                });

                updateStars(ratingInput.value);
            }
        });
    </script>
</body>
</html>