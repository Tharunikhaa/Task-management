<?php
// Dashboard page for Task Management System with dark mode theme
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information from session
$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'];
$email = $_SESSION['email'];

// Function to count tasks in different categories
function countTasks($user_id, $category) {
    // Database configuration
    global $db_host, $db_user, $db_pass, $db_name;
    
    // Default database credentials - Update these with your actual values
    $db_host = "localhost"; 
    $db_user = "root";
    $db_pass = "";
    $db_name = "task_management";
    
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_error) {
        return 0;
    }
    
    $query = "";
    switch ($category) {
        case 'important':
            $query = "SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND priority = 'high'";
            break;
        case 'daily':
            $query = "SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND category = 'daily'";
            break;
        case 'pending':
            $query = "SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND status = 'pending'";
            break;
        case 'completed':
            $query = "SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND status = 'completed'";
            break;
        default:
            return 0;
    }
    
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        $stmt->close();
        $conn->close();
        
        return $row['count'] ?? 0;
    }
    
    $conn->close();
    return 0;
}

// Get count of tasks for each category - will default to 0 until database setup
$importantCount = countTasks($user_id, 'important');
$dailyCount = countTasks($user_id, 'daily');
$pendingCount = countTasks($user_id, 'pending');
$completedCount = countTasks($user_id, 'completed');

// Handle logout
if (isset($_GET['logout'])) {
    // Clear session variables
    session_unset();
    // Destroy the session
    session_destroy();
    // Redirect to login page
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Task Management System</title>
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
            color: #e4e4e4;
            overflow-x: hidden;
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

        .dashboard-container {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Header Styling */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 30px;
            background: rgba(30, 30, 45, 0.3);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(60, 60, 80, 0.3);
            position: relative;
            z-index: 10;
        }

        .profile-section {
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 8px 15px;
            border-radius: 50px;
            background: rgba(30, 30, 45, 0.5);
            border: 1px solid rgba(60, 60, 80, 0.3);
            text-decoration: none;
        }

        .profile-section:hover {
            background: rgba(0, 180, 216, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .profile-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(45deg, #00b4d8, #48cae4);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right: 10px;
            font-size: 1.2rem;
            color: #1a1a2e;
        }

        .user-info h3 {
            font-size: 1rem;
            font-weight: 500;
            margin-bottom: 2px;
            color: #e4e4e4;
        }

        .user-info p {
            font-size: 0.8rem;
            color: #a0a0a0;
        }

        .logout-btn {
            background: rgba(220, 53, 69, 0.2);
            color: #ff6b6b;
            border: 1px solid rgba(220, 53, 69, 0.3);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
            text-decoration: none;
            display: inline-block;
        }

        .logout-btn:hover {
            background: rgba(220, 53, 69, 0.4);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 40px;
            animation: fadeIn 1s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .welcome-section h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #00b4d8;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .welcome-section p {
            font-size: 1.1rem;
            color: #a0a0a0;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Task Categories Grid */
        .task-categories {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            width: 100%;
            max-width: 1200px;
        }

        .task-card {
            position: relative;
            padding: 30px;
            background: rgba(30, 30, 45, 0.3);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(60, 60, 80, 0.3);
            transition: all 0.4s ease;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            cursor: pointer;
            height: 100%;
            min-height: 230px;
            text-decoration: none;
        }

        .task-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, transparent, rgba(30, 30, 45, 0));
            opacity: 0;
            transition: all 0.6s ease;
            z-index: -1;
        }

        /* Special brightness effect when hovering cards */
        .task-card:hover {
            transform: translateY(-10px) scale(1.03);
            border: 1px solid rgba(0, 180, 216, 0.5);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            background: rgba(30, 30, 45, 0.5);
        }

        .task-card:hover::before {
            opacity: 1;
        }

        .task-card i {
            font-size: 3rem;
            margin-bottom: 20px;
            transition: all 0.4s ease;
        }

        .task-card h2 {
            font-size: 1.5rem;
            font-weight: 500;
            margin-bottom: 20px;
            color: #e4e4e4;
            transition: all 0.4s ease;
        }

        .task-card p {
            color: #a0a0a0;
            font-size: 0.9rem;
            margin-top: auto;
        }

        .task-card:hover i,
        .task-card:hover h2 {
            color: #00b4d8;
            text-shadow: 0 0 15px rgba(0, 180, 216, 0.5);
        }

        /* Card colors */
        .important-card i { color: #ff6b6b; }
        .daily-card i { color: #48cae4; }
        .pending-card i { color: #ffd166; }
        .completed-card i { color: #06d6a0; }

        .important-card:hover { border-color: rgba(255, 107, 107, 0.5); }
        .daily-card:hover { border-color: rgba(72, 202, 228, 0.5); }
        .pending-card:hover { border-color: rgba(255, 209, 102, 0.5); }
        .completed-card:hover { border-color: rgba(6, 214, 160, 0.5); }

        /* Floating shapes background */
        .floating-shapes {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -1;
            overflow: hidden;
        }

        .floating-shapes div {
            position: absolute;
            background: rgba(0, 180, 216, 0.05);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(0, 180, 216, 0.1);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation: floating 20s linear infinite;
        }

        .floating-shapes div:nth-child(1) {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
            animation-duration: 25s;
        }

        .floating-shapes div:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 60%;
            left: 80%;
            animation-delay: 2s;
            animation-duration: 22s;
        }

        .floating-shapes div:nth-child(3) {
            width: 120px;
            height: 120px;
            top: 80%;
            left: 20%;
            animation-delay: 4s;
            animation-duration: 28s;
        }

        .floating-shapes div:nth-child(4) {
            width: 180px;
            height: 180px;
            top: 5%;
            left: 70%;
            animation-delay: 6s;
            animation-duration: 30s;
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

        /* Responsive styles */
        @media (max-width: 768px) {
            header {
                padding: 15px;
                flex-direction: column;
                gap: 15px;
            }
            
            .main-content {
                padding: 20px;
            }
            
            .welcome-section h1 {
                font-size: 2rem;
            }
            
            .task-categories {
                grid-template-columns: 1fr;
            }
            
            .task-card {
                padding: 20px;
                min-height: 200px;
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

    <div class="dashboard-container">
        <header>
            <a href="profile.php" class="profile-section">
                <div class="profile-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-info">
                    <h3><?php echo htmlspecialchars($name); ?></h3>
                    <p><?php echo htmlspecialchars($email); ?></p>
                </div>
            </a>
            
            <a href="?logout=true" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </header>

        <div class="main-content">
            <div class="welcome-section">
                <h1>Welcome, <?php echo htmlspecialchars($name); ?>!</h1>
                <p>Manage your tasks efficiently with our beautiful task management system. Select a category below to get started.</p>
            </div>

            <div class="task-categories">
                <a href="important_tasks.php" class="task-card important-card">
                    <i class="fas fa-star"></i>
                    <h2>Important Tasks</h2>
                    <p>High priority tasks that need immediate attention</p>
                </a>

                <a href="daily_tasks.php" class="task-card daily-card">
                    <i class="fas fa-calendar-day"></i>
                    <h2>Daily Routine</h2>
                    <p>Regular tasks you need to complete every day</p>
                </a>

                <a href="pending_tasks.php" class="task-card pending-card">
                    <i class="fas fa-clock"></i>
                    <h2>Pending Tasks</h2>
                    <p>Tasks that are waiting to be completed</p>
                </a>

                <a href="completed_tasks.php" class="task-card completed-card">
                    <i class="fas fa-check-circle"></i>
                    <h2>Completed Tasks</h2>
                    <p>Tasks you've successfully finished</p>
                </a>
            </div>
        </div>
    </div>

    <script>
        // Add enhanced brightness effect to task cards
        const taskCards = document.querySelectorAll('.task-card');
        
        taskCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.boxShadow = '0 20px 40px rgba(0, 0, 0, 0.4), 0 0 30px rgba(0, 180, 216, 0.3)';
                this.style.filter = 'brightness(1.2)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.boxShadow = '0 15px 35px rgba(0, 0, 0, 0.2)';
                this.style.filter = 'brightness(1)';
            });
        });
    </script>
</body>
</html>