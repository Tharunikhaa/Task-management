<?php
// daily_add.php - Task addition page for Task Management System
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

// Check if database exists, if not create it
$sql_create_db = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql_create_db) !== TRUE) {
    echo "Error creating database: " . $conn->error;
}

// Select the database
$conn->select_db($dbname);

// Check if users table exists, if not create it
$sql_check_users = "SHOW TABLES LIKE 'users'";
$result_users = $conn->query($sql_check_users);
if ($result_users->num_rows == 0) {
    $sql_create_users = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        full_name VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql_create_users) !== TRUE) {
        echo "Error creating users table: " . $conn->error;
    }
}

// Check if daily_tasks table exists
$sql_check_tasks = "SHOW TABLES LIKE 'daily_tasks'";
$result_tasks = $conn->query($sql_check_tasks);

// If the table exists, drop it to avoid structure issues
if ($result_tasks->num_rows > 0) {
    $sql_drop_table = "DROP TABLE daily_tasks";
    if ($conn->query($sql_drop_table) !== TRUE) {
        echo "Error dropping table: " . $conn->error;
    }
}

// Create daily_tasks table with the correct structure
$sql_create_table = "CREATE TABLE daily_tasks (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    task_name VARCHAR(255) NOT NULL,
    description TEXT,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status VARCHAR(50) DEFAULT 'Not Started',
    category VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql_create_table) !== TRUE) {
    echo "Error creating table: " . $conn->error;
}

$success_message = "";
$error_message = "";
$category = isset($_GET['category']) ? $_GET['category'] : 'Morning';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $task_name = $_POST['task_name'];
    $description = $_POST['description'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $status = $_POST['status'];
    $category = $_POST['category'];
    $user_id = $_SESSION['user_id'];
    
    // Validate input
    if (empty($task_name) || empty($start_time) || empty($end_time)) {
        $error_message = "Task name, start time, and end time are required!";
    } elseif ($start_time >= $end_time) {
        $error_message = "End time must be after start time!";
    } else {
        // Insert task into database
        $sql = "INSERT INTO daily_tasks (user_id, task_name, description, start_time, end_time, status, category) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        // Check if prepare was successful
        if ($stmt === false) {
            $error_message = "Error preparing statement: " . $conn->error;
        } else {
            $stmt->bind_param("issssss", $user_id, $task_name, $description, $start_time, $end_time, $status, $category);
            
            if ($stmt->execute()) {
                $success_message = "Task added successfully!";
                // Reset form fields
                $task_name = $description = $start_time = $end_time = "";
                $status = "Not Started";
            } else {
                $error_message = "Error: " . $stmt->error;
            }
            
            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Task - Task Management System</title>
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
            overflow-x: hidden;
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
            margin-bottom: 40px;
            font-size: 2.2rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-align: center;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .form-group {
            margin-bottom: 25px;
            width: 100%;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 1rem;
            color: #00b4d8;
            letter-spacing: 1px;
        }

        .form-group input, 
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            background: rgba(30, 30, 45, 0.5);
            border: 1px solid rgba(0, 180, 216, 0.3);
            border-radius: 10px;
            color: #e4e4e4;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus, 
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: rgba(0, 180, 216, 0.7);
            box-shadow: 0 0 10px rgba(0, 180, 216, 0.3);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-group select option {
            background: #1a1a2e;
            color: #e4e4e4;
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
            width: auto;
            min-width: 150px;
            text-align: center;
            display: inline-flex;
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

        .buttons {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }

        .message {
            padding: 15px;
            margin: 20px 0;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .success {
            background: rgba(39, 174, 96, 0.2);
            border: 1px solid rgba(39, 174, 96, 0.3);
            color: #2ecc71;
            animation: success-animation 0.5s ease;
        }

        @keyframes success-animation {
            0% {
                transform: scale(0.8);
                opacity: 0;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .error {
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid rgba(231, 76, 60, 0.3);
            color: #e74c3c;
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

        /* Time duration display */
        .time-duration {
            text-align: center;
            margin-top: 10px;
            font-size: 0.9rem;
            color: #90e0ef;
            font-style: italic;
        }

        /* Sparkle animation */
        .sparkle {
            position: absolute;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.8);
            box-shadow: 0 0 10px 2px rgba(255, 255, 255, 0.8);
            pointer-events: none;
            z-index: 10;
            opacity: 0;
        }

        @keyframes sparkle-animation {
            0% {
                transform: scale(0) rotate(0deg);
                opacity: 0;
            }
            50% {
                transform: scale(1) rotate(180deg);
                opacity: 1;
            }
            100% {
                transform: scale(0) rotate(360deg);
                opacity: 0;
            }
        }

        /* Category icons */
        .category-icon {
            margin-right: 8px;
        }

        @media (max-width: 768px) {
            .container {
                width: 90%;
                padding: 30px 20px;
            }
            h1 {
                font-size: 1.8rem;
            }
            .form-row {
                flex-direction: column;
                gap: 25px;
            }
            .buttons {
                flex-direction: column;
            }
            .btn {
                width: 100%;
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
        <a href="daily_tasks.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Daily Tasks
        </a>
        
        <h1>
            <?php if($category == 'Morning'): ?>
                <i class="fas fa-sun category-icon"></i> MORNING TASKS
            <?php elseif($category == 'Evening'): ?>
                <i class="fas fa-moon category-icon"></i> EVENING TASKS
            <?php else: ?>
                <i class="fas fa-calendar-day category-icon"></i> GENERAL TASKS
            <?php endif; ?>
        </h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="message success" id="success-message">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="Morning" <?php echo ($category == 'Morning') ? 'selected' : ''; ?>>Morning</option>
                    <option value="Evening" <?php echo ($category == 'Evening') ? 'selected' : ''; ?>>Evening</option>
                    <option value="General" <?php echo ($category == 'General') ? 'selected' : ''; ?>>General</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="task_name">Task Name</label>
                <input type="text" id="task_name" name="task_name" placeholder="Enter task name" value="<?php echo isset($task_name) ? htmlspecialchars($task_name) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" placeholder="Enter task description"><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="start_time">Start Time</label>
                    <input type="time" id="start_time" name="start_time" value="<?php echo isset($start_time) ? $start_time : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="end_time">End Time</label>
                    <input type="time" id="end_time" name="end_time" value="<?php echo isset($end_time) ? $end_time : ''; ?>" required>
                </div>
            </div>

            <div class="time-duration" id="time-duration"></div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="Not Started" <?php echo (isset($status) && $status == 'Not Started') ? 'selected' : ''; ?>>Not Started</option>
                    <option value="In Progress" <?php echo (isset($status) && $status == 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                    <option value="Completed" <?php echo (isset($status) && $status == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                </select>
            </div>
            
            <div class="buttons">
                <button type="submit" class="btn">
                    <i class="fas fa-plus" style="margin-right: 8px;"></i> ADD TASK
                </button>
            </div>
        </form>
    </div>

    <script>
        // Add subtle interactions
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('mouseenter', () => {
                // Subtle hover effect
                button.style.transition = 'all 0.3s ease';
            });
        });

        // Sparkle effect for success message
        function createSparkles() {
            const successMessage = document.getElementById('success-message');
            if (successMessage) {
                // Create sparkles
                for (let i = 0; i < 20; i++) {
                    setTimeout(() => {
                        const sparkle = document.createElement('div');
                        sparkle.className = 'sparkle';
                        
                        const rect = successMessage.getBoundingClientRect();
                        const x = Math.random() * rect.width;
                        const y = Math.random() * rect.height;
                        
                        sparkle.style.left = `${x}px`;
                        sparkle.style.top = `${y}px`;
                        sparkle.style.animation = `sparkle-animation ${Math.random() * 1 + 0.5}s ease-out`;
                        
                        successMessage.appendChild(sparkle);
                        
                        setTimeout(() => {
                            sparkle.remove();
                        }, 1500);
                    }, i * 100);
                }

                // Auto-hide success message and sparkles after 5 seconds
                setTimeout(() => {
                    successMessage.style.opacity = '0';
                    successMessage.style.transform = 'translateY(-10px)';
                    successMessage.style.transition = 'all 0.5s ease';
                    setTimeout(() => {
                        successMessage.style.display = 'none';
                    }, 500);
                }, 5000);
            }
        }

        // Display time duration between start and end time
        function updateTimeDuration() {
            const startTime = document.getElementById('start_time').value;
            const endTime = document.getElementById('end_time').value;
            const durationElement = document.getElementById('time-duration');

            if (startTime && endTime) {
                // Convert to Date objects for calculation
                const startDate = new Date(`2000-01-01T${startTime}`);
                const endDate = new Date(`2000-01-01T${endTime}`);
                
                // Calculate the difference in minutes
                let diff = (endDate - startDate) / 60000;
                
                // Handle crossing midnight
                if (diff < 0) {
                    diff += 24 * 60; // Add 24 hours in minutes
                }
                
                // Convert to hours and minutes
                const hours = Math.floor(diff / 60);
                const minutes = Math.floor(diff % 60);
                
                // Format the output
                let durationText = '';
                if (hours > 0) {
                    durationText += `${hours} hour${hours > 1 ? 's' : ''}`;
                }
                if (minutes > 0) {
                    durationText += `${hours > 0 ? ' and ' : ''}${minutes} minute${minutes > 1 ? 's' : ''}`;
                }
                
                durationElement.textContent = `Duration: ${durationText}`;
            } else {
                durationElement.textContent = '';
            }
        }

        // Update page title and icon when category changes
        document.getElementById('category').addEventListener('change', function() {
            const category = this.value;
            const h1 = document.querySelector('h1');
            
            // Clear existing content
            h1.innerHTML = '';
            
            // Add appropriate icon and text
            if (category === 'Morning') {
                h1.innerHTML = '<i class="fas fa-sun category-icon"></i> MORNING TASKS';
            } else if (category === 'Evening') {
                h1.innerHTML = '<i class="fas fa-moon category-icon"></i> EVENING TASKS';
            } else {
                h1.innerHTML = '<i class="fas fa-calendar-day category-icon"></i> GENERAL TASKS';
            }
        });

        // Attach event listeners for time inputs
        document.getElementById('start_time').addEventListener('change', updateTimeDuration);
        document.getElementById('end_time').addEventListener('change', updateTimeDuration);

        // Time validation based on category
        document.querySelector('form').addEventListener('submit', function(e) {
            const startTime = document.getElementById('start_time').value;
            const endTime = document.getElementById('end_time').value;
            const category = document.getElementById('category').value;
            
            // Check if start time is before end time
            if (startTime >= endTime) {
                e.preventDefault();
                alert('End time must be after start time!');
                return false;
            }
            
            const startHour = parseInt(startTime.split(':')[0]);
            const endHour = parseInt(endTime.split(':')[0]);
            
            // Check times based on category
            if (category === 'Morning' && (startHour < 4 || startHour >= 12 || endHour < 4 || endHour > 12)) {
                e.preventDefault();
                alert('Morning tasks should be scheduled between 4:00 AM and 12:00 PM!');
                return false;
            } else if (category === 'Evening' && (startHour < 16 || endHour < 16 || (startHour >= 4 && startHour < 16))) {
                e.preventDefault();
                alert('Evening tasks should be scheduled from 4:00 PM onwards!');
                return false;
            }
        });

        // Call sparkle effect when page loads if success message exists
        window.addEventListener('DOMContentLoaded', () => {
            createSparkles();
            updateTimeDuration();
        });
    </script>
</body>
</html>