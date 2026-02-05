<?php
// Important Tasks page for Task Management System with dark mode theme
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Important Tasks - Task Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(45deg, #1a1a2e, #16213e, #0f3460);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            overflow: hidden;
            color: #e4e4e4;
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

        .container {
            position: relative;
            width: 80%;
            max-width: 800px;
            padding: 50px 30px;
            background: rgba(30, 30, 45, 0.3);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(60, 60, 80, 0.5);
            border-right: 1px solid rgba(60, 60, 80, 0.3);
            border-bottom: 1px solid rgba(60, 60, 80, 0.3);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 1;
        }

        .container::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 100px;
            height: 100px;
            background: rgba(100, 100, 140, 0.1);
            border-radius: 50%;
            pointer-events: none;
        }

        .container::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: -50px;
            width: 150px;
            height: 150px;
            background: rgba(100, 100, 140, 0.1);
            border-radius: 50%;
            pointer-events: none;
        }

        h1 {
            color: #00b4d8;
            margin-bottom: 40px;
            font-size: 2.5rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-align: center;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .buttons {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
            width: 100%;
        }

        .btn {
            padding: 15px 30px;
            background: rgba(0, 180, 216, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 180, 216, 0.3);
            border-right: 1px solid rgba(0, 180, 216, 0.2);
            border-bottom: 1px solid rgba(0, 180, 216, 0.2);
            border-radius: 15px;
            color: #e4e4e4;
            font-size: 1rem;
            letter-spacing: 1px;
            cursor: pointer;
            font-weight: 500;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            width: 150px;
            text-align: center;
            text-decoration: none;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .btn:hover {
            transform: translateY(-5px);
            background: rgba(0, 180, 216, 0.4);
            box-shadow: 0 15px 25px rgba(0, 0, 0, 0.3);
            color: #ffffff;
        }

        .btn:active {
            transform: translateY(0);
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            padding: 10px 15px;
            background: rgba(0, 180, 216, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 180, 216, 0.3);
            border-radius: 10px;
            color: #e4e4e4;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .back-btn:hover {
            background: rgba(0, 180, 216, 0.4);
            color: #ffffff;
        }

        .floating-shapes div {
            position: absolute;
            background: rgba(0, 180, 216, 0.1);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(0, 180, 216, 0.1);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation: floating 10s linear infinite;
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
            .container {
                width: 90%;
                padding: 30px 20px;
            }
            h1 {
                font-size: 1.8rem;
            }
            .buttons {
                flex-direction: column;
                align-items: center;
                gap: 20px;
            }
            .btn {
                width: 80%;
            }
            .back-btn {
                top: 10px;
                left: 10px;
                padding: 8px 12px;
                font-size: 0.8rem;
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

    <a href="dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left" style="margin-right: 8px;"></i>BACK TO DASHBOARD
    </a>

    <div class="container">
        <h1>IMPORTANT TASKS</h1>
        <div class="buttons">
            <a href="add_task.php" class="btn">
                <i class="fas fa-plus" style="margin-right: 8px;"></i>ADD TASK
            </a>
            <a href="display_task.php" class="btn">
                <i class="fas fa-list" style="margin-right: 8px;"></i>DISPLAY TASK
            </a>
        </div>
    </div>

    <script>
        // Add subtle interactions
        document.querySelectorAll('.btn, .back-btn').forEach(button => {
            button.addEventListener('mouseenter', () => {
                // Subtle hover effect
                button.style.transition = 'all 0.3s ease';
            });
        });
    </script>
</body>
</html>