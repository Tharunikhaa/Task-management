<?php
// Display pending tasks from both tasks and daily_tasks tables
session_start();

// Check if user is logged in, redirect to login page if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root"; // Change as per your database credentials
$password = ""; // Change as per your database credentials
$dbname = "task_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";
$success_task = "";

// Handle task completion or status update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['complete_task'])) {
        // Mark task as complete
        $task_id = $_POST['task_id'];
        $table = $_POST['table_name'];
        
        // Validate table name first
        $allowed_tables = ['tasks', 'daily_tasks'];
        if (!in_array($table, $allowed_tables)) {
            $error_message = "Invalid table specified.";
        } else {
            $sql = "UPDATE $table SET status = 'Completed' WHERE id = ? AND user_id = ?";
            
            // Prepare statement
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                $error_message = "Prepare failed: " . $conn->error;
                error_log("SQL prepare error: " . $conn->error . " for query: " . $sql);
            } else {
                try {
                    $stmt->bind_param("ii", $task_id, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        if ($stmt->affected_rows > 0) {
                            $success_message = "Task marked as completed!";
                            $success_task = $task_id;
                        } else {
                            $error_message = "No changes made. Task may not exist or you don't have permission.";
                        }
                    } else {
                        $error_message = "Error updating task: " . $stmt->error;
                        error_log("SQL execute error: " . $stmt->error);
                    }
                } catch (Exception $e) {
                    $error_message = "An error occurred: " . $e->getMessage();
                    error_log("Exception in task update: " . $e->getMessage());
                }
                
                $stmt->close();
            }
        }
    } elseif (isset($_POST['update_status'])) {
        // Update task status
        $task_id = $_POST['task_id'];
        $table = $_POST['table_name'];
        $new_status = $_POST['status'];
        
        // Validate table name first
        $allowed_tables = ['tasks', 'daily_tasks'];
        if (!in_array($table, $allowed_tables)) {
            $error_message = "Invalid table specified.";
        } else {
            $sql = "UPDATE $table SET status = ? WHERE id = ? AND user_id = ?";
            
            // Prepare statement
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                $error_message = "Prepare failed: " . $conn->error;
                error_log("SQL prepare error: " . $conn->error . " for query: " . $sql);
            } else {
                try {
                    $stmt->bind_param("sii", $new_status, $task_id, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        // Check if any rows were actually updated
                        if ($stmt->affected_rows > 0) {
                            $success_message = "Task status updated to $new_status!";
                            $success_task = $task_id;
                        } else {
                            $error_message = "No changes made. Task may not exist or you don't have permission.";
                        }
                    } else {
                        $error_message = "Error updating task status: " . $stmt->error;
                        error_log("SQL execute error: " . $stmt->error);
                    }
                } catch (Exception $e) {
                    $error_message = "An error occurred: " . $e->getMessage();
                    error_log("Exception in task update: " . $e->getMessage());
                }
                
                $stmt->close();
            }
        }
    }
}

// Get user information
$user_id = $_SESSION['user_id'];
$username = "User"; // Default fallback

// Get user's name
$user_sql = "SELECT name FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
if ($user_stmt === false) {
    $error_message = "Prepare failed for user query: " . $conn->error;
} else {
    $user_stmt->bind_param("i", $user_id);
    if ($user_stmt->execute()) {
        $user_result = $user_stmt->get_result();
        if ($user_row = $user_result->fetch_assoc()) {
            $username = $user_row['name'];
        }
    } else {
        error_log("Error executing user query: " . $user_stmt->error);
    }
    $user_stmt->close();
}

// Get pending tasks from tasks table
$tasks = [];
$tasks_sql = "SELECT id, task_name, description, start_date, due_date, status, 'tasks' as table_name 
              FROM tasks 
              WHERE user_id = ? AND status != 'Completed' 
              ORDER BY due_date ASC";

$tasks_stmt = $conn->prepare($tasks_sql);
if ($tasks_stmt === false) {
    $error_message = "Prepare failed for tasks query: " . $conn->error;
    error_log("SQL prepare error for tasks: " . $conn->error);
} else {
    $tasks_stmt->bind_param("i", $user_id);
    if ($tasks_stmt->execute()) {
        $tasks_result = $tasks_stmt->get_result();
        $tasks = $tasks_result->fetch_all(MYSQLI_ASSOC);
    } else {
        error_log("Error executing tasks query: " . $tasks_stmt->error);
    }
    $tasks_stmt->close();
}

// Get pending daily tasks from daily_tasks table
$daily_tasks = [];
$daily_tasks_sql = "SELECT id, task_name, description, start_time, end_time, status, category, 'daily_tasks' as table_name 
                    FROM daily_tasks 
                    WHERE user_id = ? AND status != 'Completed' 
                    ORDER BY start_time ASC";

$daily_tasks_stmt = $conn->prepare($daily_tasks_sql);
if ($daily_tasks_stmt === false) {
    $error_message = "Prepare failed for daily tasks query: " . $conn->error;
    error_log("SQL prepare error for daily_tasks: " . $conn->error);
} else {
    $daily_tasks_stmt->bind_param("i", $user_id);
    if ($daily_tasks_stmt->execute()) {
        $daily_tasks_result = $daily_tasks_stmt->get_result();
        $daily_tasks = $daily_tasks_result->fetch_all(MYSQLI_ASSOC);
    } else {
        error_log("Error executing daily tasks query: " . $daily_tasks_stmt->error);
    }
    $daily_tasks_stmt->close();
}

// Standardize column names for sorting
// Convert tasks to have consistent column names
foreach ($tasks as &$task) {
    $task['start_time'] = $task['start_date'];
    $task['end_time'] = $task['due_date'];
    unset($task['start_date'], $task['due_date']);
}

// Convert daily_tasks time format for proper sorting (assuming they're for today)
$today = date('Y-m-d');
foreach ($daily_tasks as &$daily_task) {
    // Convert TIME to DATETIME for proper sorting
    $daily_task['start_time'] = $today . ' ' . $daily_task['start_time'];
    $daily_task['end_time'] = $today . ' ' . $daily_task['end_time'];
}

// Combine all pending tasks
$pending_tasks = array_merge($tasks, $daily_tasks);

// Sort by end_time
if (!empty($pending_tasks)) {
    usort($pending_tasks, function($a, $b) {
        $time_a = strtotime($a['end_time']);
        $time_b = strtotime($b['end_time']);
        
        // Handle invalid dates
        if ($time_a === false) $time_a = 0;
        if ($time_b === false) $time_b = 0;
        
        return $time_a - $time_b;
    });
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Tasks - Task Management System</title>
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
            color: #e4e4e4;
            padding: 20px 0;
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
            width: 90%;
            max-width: 1000px;
            padding: 40px 30px;
            background: rgba(30, 30, 45, 0.3);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(60, 60, 80, 0.5);
            border-right: 1px solid rgba(60, 60, 80, 0.3);
            border-bottom: 1px solid rgba(60, 60, 80, 0.3);
            z-index: 1;
            margin: 40px 0;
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
            margin-bottom: 30px;
            font-size: 2.2rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-align: center;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .tasks-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .add-task-btn {
            padding: 10px 20px;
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

        .add-task-btn:hover {
            background: rgba(0, 180, 216, 0.4);
            transform: translateY(-3px);
        }

        .add-task-btn i {
            margin-right: 8px;
        }

        .tasks-container {
            margin-top: 20px;
        }

        .task-card {
            position: relative;
            background: rgba(40, 40, 60, 0.4);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #00b4d8;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .task-card.completed {
            border-left: 4px solid #2ecc71;
            background: rgba(40, 60, 40, 0.4);
        }

        .task-card.in-progress {
            border-left: 4px solid #f39c12;
        }

        .task-card.not-started {
            border-left: 4px solid #e74c3c;
        }

        .task-card.ended {
            border-left: 4px solid #e74c3c;
            background: rgba(60, 40, 40, 0.4);
        }

        .task-card.active {
            border-left: 4px solid #f39c12;
            background: rgba(60, 50, 30, 0.4);
        }

        .task-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .task-title {
            font-size: 1.3rem;
            font-weight: 500;
            color: #fff;
            margin-bottom: 5px;
        }

        .task-dates {
            font-size: 0.85rem;
            color: #aaa;
            margin-bottom: 15px;
        }

        .task-dates span {
            margin-right: 15px;
        }

        .task-dates i {
            margin-right: 5px;
            color: #00b4d8;
        }
        
        .task-source {
            font-size: 0.85rem;
            background: rgba(0, 150, 200, 0.2);
            color: #00b4d8;
            padding: 3px 10px;
            border-radius: 15px;
            margin-bottom: 10px;
            display: inline-block;
        }
        
        .task-category {
            font-size: 0.85rem;
            background: rgba(0, 180, 216, 0.2);
            color: #00b4d8;
            padding: 3px 10px;
            border-radius: 15px;
            margin-bottom: 10px;
            display: inline-block;
            margin-left: 10px;
        }

        .task-description {
            color: #ddd;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .task-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
        }

        .status-badge.completed {
            background: rgba(46, 204, 113, 0.2);
            color: #2ecc71;
            border: 1px solid rgba(46, 204, 113, 0.3);
        }

        .status-badge.in-progress {
            background: rgba(243, 156, 18, 0.2);
            color: #f39c12;
            border: 1px solid rgba(243, 156, 18, 0.3);
        }

        .status-badge.not-started {
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .status-badge.ended {
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .status-badge.active {
            background: rgba(243, 156, 18, 0.2);
            color: #f39c12;
            border: 1px solid rgba(243, 156, 18, 0.3);
        }

        .status-badge i {
            margin-right: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
        }

        .complete-btn {
            background: rgba(46, 204, 113, 0.2);
            color: #2ecc71;
            border: 1px solid rgba(46, 204, 113, 0.3);
        }

        .complete-btn:hover {
            background: rgba(46, 204, 113, 0.4);
        }

        .update-btn {
            background: rgba(52, 152, 219, 0.2);
            color: #3498db;
            border: 1px solid rgba(52, 152, 219, 0.3);
        }

        .update-btn:hover {
            background: rgba(52, 152, 219, 0.4);
        }

        .btn i {
            margin-right: 5px;
        }

        .status-dropdown {
            background: rgba(30, 30, 45, 0.8);
            color: #e4e4e4;
            border: 1px solid rgba(0, 180, 216, 0.3);
            border-radius: 8px;
            padding: 8px 12px;
            margin-right: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .status-dropdown:focus {
            outline: none;
            border-color: rgba(0, 180, 216, 0.7);
            box-shadow: 0 0 5px rgba(0, 180, 216, 0.3);
        }

        .status-dropdown option {
            background: #1a1a2e;
            color: #e4e4e4;
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success {
            background: rgba(39, 174, 96, 0.2);
            border: 1px solid rgba(39, 174, 96, 0.3);
            color: #2ecc71;
        }

        .error {
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid rgba(231, 76, 60, 0.3);
            color: #e74c3c;
        }

        .no-tasks {
            text-align: center;
            padding: 40px 0;
            color: #aaa;
            font-size: 1.1rem;
        }

        .no-tasks i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #00b4d8;
        }

        .completion-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(20, 20, 35, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.5s ease;
        }

        .completion-message {
            text-align: center;
            padding: 40px;
            background: rgba(40, 40, 60, 0.8);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 1px solid rgba(46, 204, 113, 0.5);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            max-width: 500px;
            width: 90%;
            position: relative;
            animation: scale 0.5s ease forwards;
            transform: scale(0.8);
        }

        @keyframes scale {
            to {
                transform: scale(1);
            }
        }

        .completion-message h2 {
            color: #2ecc71;
            font-size: 2rem;
            margin-bottom: 20px;
        }

        .completion-message p {
            color: #e4e4e4;
            font-size: 1.2rem;
            margin-bottom: 30px;
        }

        .completion-icon {
            font-size: 5rem;
            color: #2ecc71;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.2);
                opacity: 0.8;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .close-btn {
            display: inline-block;
            padding: 12px 25px;
            background: rgba(46, 204, 113, 0.3);
            border: 1px solid rgba(46, 204, 113, 0.5);
            border-radius: 10px;
            color: #fff;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: rgba(46, 204, 113, 0.5);
            transform: translateY(-3px);
        }

        .sparkles {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
            z-index: -1;
        }

        .sparkle {
            position: absolute;
            width: 10px;
            height: 10px;
            background: #2ecc71;
            border-radius: 50%;
            animation: sparkle-fade 1.5s ease-in forwards;
        }

        @keyframes sparkle-fade {
            0% {
                transform: scale(0) rotate(0deg);
                opacity: 0;
            }
            50% {
                opacity: 1;
            }
            100% {
                transform: scale(1) rotate(180deg);
                opacity: 0;
            }
        }

        .floating-shapes div {
            position: absolute;
            background: rgba(0, 180, 216, 0.1);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(0, 180, 216, 0.1);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation: floating 10s linear infinite;
            z-index: 0;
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

        .back-link {
            color: #00b4d8;
            text-decoration: none;
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            color: #90e0ef;
        }

        .back-link i {
            margin-right: 8px;
        }

        .user-info {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00b4d8, #0077b6);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-weight: 600;
            color: #fff;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2);
        }

        .username {
            color: #fff;
            font-size: 1.1rem;
        }

        .task-time-indicator {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .time-ended {
            background-color: #e74c3c;
            box-shadow: 0 0 10px rgba(231, 76, 60, 0.6);
        }

        .time-active {
            background-color: #f39c12;
            box-shadow: 0 0 10px rgba(243, 156, 18, 0.6);
        }

        .due-soon {
            color: #f39c12;
        }

        .overdue {
            color: #e74c3c;
        }

        .time-tag {
            position: absolute;
            top: 10px;
            right: 30px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
        }

        .time-tag.ended {
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .time-tag.active {
            background: rgba(243, 156, 18, 0.2);
            color: #f39c12;
            border: 1px solid rgba(243, 156, 18, 0.3);
        }

        .filters {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 15px;
            background: rgba(30, 30, 45, 0.6);
            border: 1px solid rgba(0, 180, 216, 0.3);
            border-radius: 20px;
            color: #e4e4e4;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-btn:hover, .filter-btn.active {
            background: rgba(0, 180, 216, 0.2);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .container {
                width: 95%;
                padding: 30px 15px;
            }
            h1 {
                font-size: 1.8rem;
            }
            .task-actions {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            .action-buttons {
                width: 100%;
                justify-content: space-between;
            }
            .task-header {
                flex-direction: column;
            }
            .task-title {
                margin-bottom: 10px;
            }
            .filters {
                gap: 10px;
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

    <div class="container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="tasks-header">
            <h1>PENDING TASKS</h1>
            <a href="cat_tasks.php" class="add-task-btn">
                <i class="fas fa-plus"></i> Add New Task
            </a>
        </div>
        
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
            <div class="username"><?php echo htmlspecialchars($username); ?>'s Tasks</div>
        </div>
        
        <div class="filters">
            <button class="filter-btn active" data-filter="all">All Pending</button>
            <button class="filter-btn" data-filter="ended">Ended Tasks</button>
            <button class="filter-btn" data-filter="active">Active Tasks</button>
            <button class="filter-btn" data-filter="daily">Daily Tasks</button>
            <button class="filter-btn" data-filter="regular">Regular Tasks</button>
        </div>
        
        <?php if (!empty($success_message)): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <div class="tasks-container">
            <?php if (empty($pending_tasks)): ?>
                <div class="no-tasks">
                    <i class="fas fa-check-double"></i>
                    <p>You don't have any pending tasks. Great job!</p>
                </div>
            <?php else: ?>
                <?php foreach ($pending_tasks as $task): 
                    $status_class = '';
                    $status_icon = '';
                    $status_text = '';
                    
                    switch ($task['status']) {
                        case 'Completed':
                            $status_class = 'completed';
                            $status_icon = 'fa-check-circle';
                            $status_text = 'Completed';
                            break;
                        case 'In Progress':
                            $status_class = 'in-progress';
                            $status_icon = 'fa-spinner';
                            $status_text = 'In Progress';
                            break;
                        default:
                            $status_class = 'not-started';
                            $status_icon = 'fa-clock';
                            $status_text = 'Not Started';
                    }
                    
                    // Check if task is due soon or overdue
                    $due_date = isset($task['end_time']) ? new DateTime($task['end_time']) : null;
                    $now = new DateTime();
                    $due_class = '';
                    $time_status = '';
                    $time_class = '';
                    
                    if ($due_date && $due_date < $now) {
                        $due_class = 'overdue';
                        $time_status = 'ended';
                        $time_class = 'time-ended';
                    } else {
                        $time_status = 'active';
                        $time_class = 'time-active';
                    }
                    
                    $task_type = ($task['table_name'] === 'daily_tasks') ? 'daily' : 'regular';
                ?>
               <div class="task-card <?php echo $status_class; ?> <?php echo $time_status; ?>" 
     data-filter-status="<?php echo $time_status; ?>" 
     data-filter-type="<?php echo $task_type; ?>"
     data-importance="<?php echo isset($task['importance']) ? $task['importance'] : 'normal'; ?>">
    
    <div class="task-time-indicator <?php echo $time_class; ?>" 
         title="<?php echo ($time_status === 'ended') ? 'This task is overdue' : 'This task is currently active'; ?>">
    </div>
                <div class="task-header">
                    <h2 class="task-title"><?php echo htmlspecialchars($task['task_name']); ?></h2>
                </div>
                
                <div class="task-source">
                    <?php echo ($task['table_name'] === 'daily_tasks') ? 'Daily Task' : 'Regular Task'; ?>
                </div>
                
                <?php if (!empty($task['category'])): ?>
                <div class="task-category">
                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($task['category']); ?>
                </div>
                <?php endif; ?>
                
                <div class="task-dates">
                    <span><i class="fas fa-calendar-alt"></i> Start: <?php echo date('M d, Y h:i A', strtotime($task['start_time'])); ?></span>
                    <span class="<?php echo $due_class; ?>"><i class="fas fa-hourglass-end"></i> End: <?php echo date('M d, Y h:i A', strtotime($task['end_time'])); ?></span>
                </div>
                
                <div class="task-description">
                    <?php echo nl2br(htmlspecialchars($task['description'])); ?>
                </div>
                
                <div class="task-actions">
                    <div class="status-badge <?php echo $status_class; ?>">
                        <i class="fas <?php echo $status_icon; ?>"></i> <?php echo $status_text; ?>
                    </div>
                    
                    <div class="action-buttons">
                        <form method="POST" class="status-form">
                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                            <input type="hidden" name="table_name" value="<?php echo $task['table_name']; ?>">
                            
                            <select name="status" class="status-dropdown">
                                <option value="">Update Status</option>
                                <option value="Not Started" <?php if ($task['status'] === 'Not Started') echo 'selected'; ?>>Not Started</option>
                                <option value="In Progress" <?php if ($task['status'] === 'In Progress') echo 'selected'; ?>>In Progress</option>
                                <option value="Completed" <?php if ($task['status'] === 'Completed') echo 'selected'; ?>>Completed</option>
                            </select>
                            
                            <button type="submit" name="update_status" class="btn update-btn">
                                <i class="fas fa-sync-alt"></i> Update
                            </button>
                        </form>
                        
                        <form method="POST">
                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                            <input type="hidden" name="table_name" value="<?php echo $task['table_name']; ?>">
                            
                            <button type="submit" name="complete_task" class="btn complete-btn">
                                <i class="fas fa-check"></i> Complete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div class="completion-overlay" id="completionOverlay">
    <div class="completion-message">
        <i class="fas fa-check-circle completion-icon"></i>
        <h2>Task Completed!</h2>
        <p>Great job! You've successfully completed this task.</p>
        <button class="close-btn" id="closeOverlay">Continue</button>
        <div class="sparkles" id="sparklesContainer"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle status form submission
        const statusForms = document.querySelectorAll('.status-form');
        statusForms.forEach(form => {
            const dropdown = form.querySelector('.status-dropdown');
            dropdown.addEventListener('change', function() {
                if (this.value) {
                    form.submit();
                }
            });
        });
        
        // Filter tasks functionality
        const filterBtns = document.querySelectorAll('.filter-btn');
        const tasks = document.querySelectorAll('.task-card');
        
        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const filterValue = this.getAttribute('data-filter');
                
                // Update active class
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Filter tasks
                tasks.forEach(task => {
                    if (filterValue === 'all') {
                        task.style.display = 'block';
                    } else if (filterValue === 'ended' && task.getAttribute('data-filter-status') === 'ended') {
                        task.style.display = 'block';
                    } else if (filterValue === 'active' && task.getAttribute('data-filter-status') === 'active') {
                        task.style.display = 'block';
                    } else if (filterValue === 'daily' && task.getAttribute('data-filter-type') === 'daily') {
                        task.style.display = 'block';
                    } else if (filterValue === 'regular' && task.getAttribute('data-filter-type') === 'regular') {
                        task.style.display = 'block';
                    } else {
                        task.style.display = 'none';
                    }
                });
            });
        });
        
        // Handle completion overlay
        const completionOverlay = document.getElementById('completionOverlay');
        const closeOverlayBtn = document.getElementById('closeOverlay');
        const sparklesContainer = document.getElementById('sparklesContainer');
        
        <?php if (!empty($success_message) && !empty($success_task)): ?>
        // Create sparkles
        function createSparkles() {
            for (let i = 0; i < 40; i++) {
                const sparkle = document.createElement('div');
                sparkle.classList.add('sparkle');
                sparkle.style.left = Math.random() * 100 + '%';
                sparkle.style.top = Math.random() * 100 + '%';
                sparkle.style.width = Math.random() * 8 + 3 + 'px';
                sparkle.style.height = sparkle.style.width;
                sparkle.style.animationDelay = Math.random() * 1.5 + 's';
                sparklesContainer.appendChild(sparkle);
            }
        }
        
        // Show completion overlay
        setTimeout(() => {
            completionOverlay.style.opacity = '1';
            completionOverlay.style.visibility = 'visible';
            createSparkles();
        }, 500);
        <?php endif; ?>
        
        // Close overlay
        closeOverlayBtn.addEventListener('click', function() {
            completionOverlay.style.opacity = '0';
            completionOverlay.style.visibility = 'hidden';
        });
        
        // Auto fade out success/error messages
        const messages = document.querySelectorAll('.message');
        if (messages.length > 0) {
            setTimeout(() => {
                messages.forEach(msg => {
                    msg.style.opacity = '0';
                    setTimeout(() => {
                        msg.style.display = 'none';
                    }, 500);
                });
            }, 5000);
        }
    });
</script>
</body>
</html>