<?php
// Daily tasks page for Task Management System
session_start();

// Check if user is logged in, redirect to login page if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Tasks - Task Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(45deg, #1a1a2e, #16213e, #0f3460);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            overflow-x: hidden;
            color: #e4e4e4;
            display: flex;
            flex-direction: column;
        }

        @keyframes gradient {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }

        .header {
            padding: 20px;
            background: rgba(20, 20, 35, 0.7);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(60, 60, 80, 0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .logo {
            display: flex;
            align-items: center;
            color: #00b4d8;
            text-decoration: none;
        }

        .logo i {
            font-size: 1.8rem;
            margin-right: 10px;
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 600;
            letter-spacing: 1px;
        }

        .logout-btn {
            padding: 8px 15px;
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid rgba(231, 76, 60, 0.3);
            border-radius: 8px;
            color: #e74c3c;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .logout-btn i {
            margin-right: 8px;
        }

        .logout-btn:hover {
            background: rgba(231, 76, 60, 0.4);
            transform: translateY(-2px);
        }

        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 50px;
            animation: fadeIn 1s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .welcome-section h2 {
            font-size: 2.5rem;
            font-weight: 600;
            color: #00b4d8;
            margin-bottom: 15px;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .welcome-section p {
            font-size: 1.1rem;
            color: #e4e4e4;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .task-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            width: 100%;
            max-width: 800px;
        }

        .task-button {
            height: 200px;
            background: rgba(30, 30, 45, 0.3);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 30px;
            cursor: pointer;
            border: 1px solid rgba(60, 60, 80, 0.5);
            transition: all 0.3s ease;
            text-decoration: none;
            color: #e4e4e4;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }

        .task-button::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(0, 180, 216, 0.1) 0%, transparent 70%);
            opacity: 0;
            transform: scale(0.5);
            transition: all 0.5s ease;
            z-index: 0;
        }

        .task-button:hover {
            transform: translateY(-10px);
            border-color: rgba(0, 180, 216, 0.3);
            box-shadow: 0 20px 35px rgba(0, 0, 0, 0.3);
        }

        .task-button:hover::before {
            opacity: 1;
            transform: scale(1);
        }

        .task-button i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #00b4d8;
            z-index: 1;
            transition: all 0.3s ease;
        }

        .task-button:hover i {
            transform: scale(1.2);
        }

        .task-button h3 {
            font-size: 1.5rem;
            font-weight: 600;
            text-align: center;
            z-index: 1;
            transition: all 0.3s ease;
        }

        .task-button p {
            font-size: 0.9rem;
            text-align: center;
            opacity: 0.7;
            margin-top: 10px;
            z-index: 1;
        }

        .floating-shapes div {
            position: absolute;
            background: rgba(0, 180, 216, 0.1);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(0, 180, 216, 0.1);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation: floating 10s linear infinite;
            z-index: -1;
        }

        .floating-shapes div:nth-child(1) {
            width: 100px;
            height: 100px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
            animation-duration: 15s;
        }

        .floating-shapes div:nth-child(2) {
            width: 80px;
            height: 80px;
            top: 60%;
            left: 80%;
            animation-delay: 2s;
            animation-duration: 12s;
        }

        .floating-shapes div:nth-child(3) {
            width: 60px;
            height: 60px;
            top: 80%;
            left: 20%;
            animation-delay: 4s;
            animation-duration: 18s;
        }

        .floating-shapes div:nth-child(4) {
            width: 120px;
            height: 120px;
            top: 10%;
            left: 70%;
            animation-delay: 6s;
            animation-duration: 20s;
        }

        @keyframes floating {
            0% {
                transform: translate(0, 0) rotate(0deg);
            }
            25% {
                transform: translate(25px, 25px) rotate(90deg);
            }
            50% {
                transform: translate(0, 50px) rotate(180deg);
            }
            75% {
                transform: translate(-25px, 25px) rotate(270deg);
            }
            100% {
                transform: translate(0, 0) rotate(360deg);
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                padding: 15px;
                gap: 15px;
            }

            .welcome-section h2 {
                font-size: 2rem;
            }

            .task-buttons {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .task-button {
                height: 180px;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <div></div>
        <div></div>
        <div></div>
        <div></div>
    </div>

    <header class="header">
        <a href="dashboard.php" class="logo">
            <i class="fas fa-tasks"></i>
            <h1>Task Manager</h1>
        </a>
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </header>

    <div class="container">
        <div class="welcome-section">
            <h2>Daily Tasks Manager</h2>
            <p>Organize your day efficiently by managing different categories of tasks. Select one of the options below to get started.</p>
        </div>

        <div class="task-buttons">
            <a href="cat_tasks.php" class="task-button">
                <i class="fas fa-plus-circle"></i>
                <h3>Add Task</h3>
                <p>Create and categorize new tasks for your day</p>
            </a>

            <a href="display_dashboard.php" class="task-button">
                <i class="fas fa-chart-bar"></i>
                <h3>Display Dashboard</h3>
                <p>Visualize your task progress and productivity stats</p>
            </a>
        </div>
    </div>

    <script>
        // Add subtle hover animations
        document.querySelectorAll('.task-button').forEach(button => {
            button.addEventListener('mouseenter', () => {
                button.querySelector('i').style.transform = 'scale(1.2) rotate(5deg)';
            });
            
            button.addEventListener('mouseleave', () => {
                button.querySelector('i').style.transform = 'scale(1) rotate(0deg)';
            });
        });

        // Dynamic time-based greeting
        const updateGreeting = () => {
            const hour = new Date().getHours();
            const welcomeHeading = document.querySelector('.welcome-section h2');
            
            if (hour >= 5 && hour < 12) {
                welcomeHeading.textContent = 'Good Morning!';
            } else if (hour >= 12 && hour < 18) {
                welcomeHeading.textContent = 'Good Afternoon!';
            } else {
                welcomeHeading.textContent = 'Good Evening!';
            }
        };
        
        updateGreeting();
        setInterval(updateGreeting, 60000); // Update every minute
    </script>
</body>
</html>