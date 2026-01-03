<?php
session_start();
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $password, $role]);
        
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['user_name'] = $name;
        $_SESSION['user_role'] = $role;
        
        header('Location: ../dashboard_' . $role . '.php');
        exit();
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "An account with this email already exists.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join EventHub — Create Your Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            /* Clean layered background: image + subtle dark gradient for readability */
            background: 
                linear-gradient(125deg, rgba(15, 5, 25, 0.85), rgba(25, 10, 40, 0.92)),
                url('https://images.unsplash.com/photo-1506157786151-b8491531f063?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #fff;
            padding: 20px;
            overflow-x: hidden;
        }

        .register-container {
            width: 100%;
            max-width: 520px;
            z-index: 2;
        }

        .register-card {
            background: rgba(20, 8, 35, 0.78);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: 28px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 
                0 20px 50px rgba(0, 0, 0, 0.5),
                inset 0 0 0 1px rgba(138, 43, 226, 0.15);
            padding: 50px 40px 40px;
            position: relative;
            overflow: hidden;
            /* Ticket stub shape — subtle but effective */
            clip-path: polygon(
                0% 0%, 
                100% 0%, 
                100% 85%, 
                95% 90%, 
                100% 95%, 
                100% 100%, 
                0% 100%, 
                5% 95%, 
                0% 90%
            );
        }

        .logo {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            font-size: 2.8rem;
            margin-bottom: 8px;
            background: linear-gradient(90deg, #e040fb, #8a2be2, #4a00e0);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -1px;
        }

        .tagline {
            font-size: 1.15rem;
            color: #e0b0ff;
            margin-bottom: 32px;
            font-weight: 500;
            line-height: 1.5;
            max-width: 90%;
            margin-left: auto;
            margin-right: auto;
        }

        .error {
            background: rgba(220, 38, 38, 0.25);
            border: 1px solid rgba(220, 38, 38, 0.5);
            color: #fecdd3;
            padding: 14px;
            border-radius: 14px;
            margin-bottom: 28px;
            font-size: 0.98rem;
            font-weight: 500;
            backdrop-filter: blur(4px);
        }

        .form-group {
            text-align: left;
            margin-bottom: 26px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-size: 0.98rem;
            font-weight: 600;
            color: #f3e8ff;
        }

        input,
        select {
            width: 100%;
            padding: 16px;
            border-radius: 16px;
            border: 1px solid rgba(138, 43, 226, 0.3);
            background: rgba(30, 10, 50, 0.6);
            color: white;
            font-size: 1.05rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: #e040fb;
            box-shadow: 0 0 0 3px rgba(224, 64, 251, 0.3);
            background: rgba(35, 12, 60, 0.7);
        }

        input::placeholder {
            color: rgba(220, 190, 255, 0.6);
        }

        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%23e0b0ff' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.414 0L7.247 11.14z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            padding-right: 50px;
        }

        button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #8a2be2, #e040fb);
            color: white;
            border: none;
            border-radius: 16px;
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(138, 43, 226, 0.4);
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 1.05rem;
        }

        button:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(224, 64, 251, 0.6);
            background: linear-gradient(135deg, #9a3bf0, #f062ff);
        }

        .login-link {
            margin-top: 32px;
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.85);
            font-weight: 500;
        }

        .login-link a {
            color: #e0b0ff;
            text-decoration: none;
            font-weight: 600;
            position: relative;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        /* Decorative dots — now safely inside card */
        .deco-dot {
            position: absolute;
            border-radius: 50%;
            z-index: 1;
        }
        .dot-1 { top: 25px; right: 30px; width: 10px; height: 10px; background: #e040fb; opacity: 0.8; }
        .dot-2 { top: 80px; left: 25px; width: 8px; height: 8px; background: #8a2be2; opacity: 0.6; }
        .dot-3 { bottom: 60px; right: 40px; width: 6px; height: 6px; background: #da70d6; opacity: 0.7; }

        @media (max-width: 480px) {
            .register-card {
                padding: 40px 25px 30px;
                border-radius: 24px;
                clip-path: polygon(
                    0% 0%, 
                    100% 0%, 
                    100% 88%, 
                    92% 92%, 
                    100% 96%, 
                    100% 100%, 
                    0% 100%, 
                    8% 96%, 
                    0% 92%
                );
            }
            .logo {
                font-size: 2.3rem;
            }
            .tagline {
                font-size: 1rem;
            }
            input,
            select,
            button {
                padding: 14px;
                font-size: 1rem;
                border-radius: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <!-- Decorative dots inside the card (won't block bg) -->
            <div class="deco-dot dot-1"></div>
            <div class="deco-dot dot-2"></div>
            <div class="deco-dot dot-3"></div>

            <div class="logo">EventHub</div>
            <p class="tagline">Create your account and start discovering, creating, and sharing unforgettable events.</p>

            <?php if (isset($error)): ?>
                <div class="error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="Alex Morgan" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="alex@eventhub.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="••••••••••" required>
                </div>

                <div class="form-group">
                    <label for="role">I want to</label>
                    <select id="role" name="role" required>
                        <option value="">Choose your path</option>
                        <option value="user">Attend amazing events</option>
                        <option value="organizer">Create & manage events</option>
                    </select>
                </div>

                <button type="submit">Join EventHub</button>
            </form>

            <p class="login-link">
                Already have an account? <a href="login.php">Sign in</a>
            </p>
        </div>
    </div>
</body>
</html>