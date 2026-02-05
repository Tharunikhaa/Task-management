<?php
// Display dashboard page for Daily Tasks in Task Management System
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
        $sql = "UPDATE daily_tasks SET status = 'Completed' WHERE id = ? AND user_id = ?";
        
        // Prepare statement - check if preparation was successful
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $error_message = "Prepare failed: " . $conn->error;
        } else {
            $stmt->bind_param("ii", $task_id, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success_message = "Task marked as completed!";
                $success_task = $task_id;
            } else {
                $error_message = "Error updating task: " . $stmt->error;
            }
            
            $stmt->close();
        }
    } elseif (isset($_POST['update_status'])) {
        // Update task status
        $task_id = $_POST['task_id'];
        $new_status = $_POST['status'];
        $sql = "UPDATE daily_tasks SET status = ? WHERE id = ? AND user_id = ?";
        
        // Prepare statement - check if preparation was successful
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $error_message = "Prepare failed: " . $conn->error;
        } else {
            $stmt->bind_param("sii", $new_status, $task_id, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success_message = "Task status updated to $new_status!";
                $success_task = $task_id;
            } else {
                $error_message = "Error updating task status: " . $stmt->error;
            }
            
            $stmt->close();
        }
    }
}

// Get all tasks for the current user
$user_id = $_SESSION['user_id'];

// Check the table structure to correctly use columns that exist
$check_sql = "DESCRIBE daily_tasks";
$check_result = $conn->query($check_sql);
$columns = [];
if ($check_result) {
    while ($row = $check_result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
}

// Determine sort column (use start_time if end_time doesn't exist)
$sort_column = "start_time"; // Default fallback
if (in_array("end_time", $columns)) {
    $sort_column = "end_time";
}

$sql = "SELECT * FROM daily_tasks WHERE user_id = ? ORDER BY $sort_column ASC";

// Prepare statement - check if preparation was successful
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    $error_message = "Prepare failed: " . $conn->error;
    $tasks = array(); // Empty array to avoid undefined variable error
} else {
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $tasks = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $error_message = "Error fetching tasks: " . $stmt->error;
        $tasks = array(); // Empty array to avoid undefined variable error
    }
    
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Dashboard - Task Management System</title>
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
        
        .task-category {
            font-size: 0.85rem;
            background: rgba(0, 180, 216, 0.2);
            color: #00b4d8;
            padding: 3px 10px;
            border-radius: 15px;
            margin-bottom: 10px;
            display: inline-block;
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
        }

        /* Due date warning colors */
        .due-soon {
            color: #f39c12;
        }
        .overdue {
            color: #e74c3c;
        }
        
        /* Animation for update button */
        .animate-pulse {
            animation: button-pulse 0.3s ease;
        }
        
        @keyframes button-pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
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
            <h1>MY TASKS</h1>
            <a href="cat_tasks.php" class="add-task-btn">
                <i class="fas fa-plus"></i> Add New Task
            </a>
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
            <?php if (empty($tasks)): ?>
                <div class="no-tasks">
                    <i class="fas fa-tasks"></i>
                    <p>You don't have any tasks yet. Start by adding a new task!</p>
                </div>
            <?php else: ?>
                <?php foreach ($tasks as $task): 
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
                    
                    if ($due_date && $due_date < $now && $task['status'] != 'Completed') {
                        $due_class = 'overdue';
                    } elseif ($due_date && $due_date->diff($now)->days <= 2 && $task['status'] != 'Completed') {
                        $due_class = 'due-soon';
                    }
                ?>
                <div class="task-card <?php echo $status_class; ?>" id="task-<?php echo $task['id']; ?>">
                    <div class="task-header">
                        <h3 class="task-title"><?php echo htmlspecialchars($task['task_name']); ?></h3>
                        <div class="status-badge <?php echo $status_class; ?>">
                            <i class="fas <?php echo $status_icon; ?>"></i> <?php echo $status_text; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($task['category'])): ?>
                    <div class="task-category">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($task['category']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="task-dates">
                        <span><i class="fas fa-play"></i> Start: <?php echo date('M d, Y - h:i A', strtotime($task['start_time'])); ?></span>
                        <?php if (isset($task['end_time'])): ?>
                            <span class="<?php echo $due_class; ?>"><i class="fas fa-flag"></i> Due: <?php echo date('M d, Y - h:i A', strtotime($task['end_time'])); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="task-description">
                        <?php echo nl2br(htmlspecialchars($task['description'])); ?>
                    </div>
                    
                    <div class="task-actions">
                        <?php if ($task['status'] != 'Completed'): ?>
                            <form method="post" action="" class="status-form">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <div class="action-buttons">
                                    <select name="status" class="status-dropdown" id="status-dropdown-<?php echo $task['id']; ?>">
                                        <option value="Not Started" <?php echo ($task['status'] == 'Not Started') ? 'selected' : ''; ?>>Not Started</option>
                                        <option value="In Progress" <?php echo ($task['status'] == 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="Completed" <?php echo ($task['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn update-btn" id="update-btn-<?php echo $task['id']; ?>">
                                        <i class="fas fa-sync"></i> Update Status
                                    </button>
                                    <button type="submit" name="complete_task" class="btn complete-btn">
                                        <i class="fas fa-check"></i> Mark Complete
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="completed-info">
                                <i class="fas fa-check-circle"></i> Completed
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Completion Overlay -->
    <div class="completion-overlay" id="completionOverlay">
        <div class="completion-message">
            <div class="sparkles" id="sparklesContainer"></div>
            <i class="fas fa-check-circle completion-icon"></i>
            <h2>Task Completed!</h2>
            <p>Great job! You've successfully completed the task.</p>
            <button class="close-btn" onclick="closeCompletionOverlay()">Continue</button>
        </div>
    </div>

    <script>
        // Highlight the task that was just updated
        const successTask = "<?php echo $success_task; ?>";
        if (successTask) {
            const taskElement = document.getElementById('task-' + successTask);
            if (taskElement) {
                taskElement.style.transition = 'background 1s ease';
                taskElement.style.background = 'rgba(46, 204, 113, 0.2)';
                setTimeout(() => {
                    taskElement.style.background = '';
                }, 2000);
            }
        }

        // Auto-hide success message after 5 seconds
        const successMessage = document.querySelector('.success');
        if (successMessage) {
            setTimeout(() => {
                successMessage.style.opacity = '0';
                successMessage.style.transform = 'translateY(-10px)';
                setTimeout(() => {
                    successMessage.style.display = 'none';
                }, 500);
            }, 5000);
        }

        // Status dropdown auto-submit
        document.addEventListener('DOMContentLoaded', function() {
            // Add event listeners to all status dropdowns
            document.querySelectorAll('.status-dropdown').forEach(dropdown => {
                dropdown.addEventListener('change', function() {
                    // Get the task ID from the dropdown ID
                    const taskId = this.id.split('-').pop();
                    const updateBtn = document.getElementById('update-btn-' + taskId);
                    
                    if (updateBtn) {
                        // Add pulse animation to the update button
                        updateBtn.classList.add('animate-pulse');
                        
                        // Wait a brief moment before submitting the form
                        setTimeout(() => {
                            this.closest('form').submit();
                        }, 300);
                    }
                });
            });
        });

        // Show completion overlay if task was marked as completed
        function showCompletionOverlay() {
            const overlay = document.getElementById('completionOverlay');
            overlay.style.visibility = 'visible';
            overlay.style.opacity = '1';
            
            // Create sparkle effect
            createSparkles();
        }

        function closeCompletionOverlay() {
    const overlay = document.getElementById('completionOverlay');
    overlay.style.opacity = '0';
    setTimeout(() => {
        overlay.style.visibility = 'hidden';
    }, 500);
}

function createSparkles() {
    const sparklesContainer = document.getElementById('sparklesContainer');
    sparklesContainer.innerHTML = '';
    
    for (let i = 0; i < 30; i++) {
        const sparkle = document.createElement('div');
        sparkle.className = 'sparkle';
        
        // Random position within the container
        const top = Math.random() * 100;
        const left = Math.random() * 100;
        
        // Random size
        const size = Math.random() * 8 + 2;
        
        // Random delay
        const delay = Math.random() * 1;
        
        sparkle.style.top = top + '%';
        sparkle.style.left = left + '%';
        sparkle.style.width = size + 'px';
        sparkle.style.height = size + 'px';
        sparkle.style.animationDelay = delay + 's';
        
        sparklesContainer.appendChild(sparkle);
    }
}

// Check if we need to show the completion overlay
document.addEventListener('DOMContentLoaded', function() {
    const successMessage = document.querySelector('.success');
    if (successMessage && successMessage.textContent.includes('marked as completed')) {
        setTimeout(() => {
            showCompletionOverlay();
        }, 1000);
    }
});