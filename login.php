<?php
// Login page for Task Management System with dark mode theme
session_start();

// Initialize variables
$error = "";

// Database configuration - UPDATE THESE WITH YOUR ACTUAL DATABASE CREDENTIALS
$db_host = "localhost";     // Usually "localhost" or "127.0.0.1"
$db_user = "root";          // Your database username (often "root" for local development)
$db_pass = "";              // Your database password (often empty for local development)
$db_name = "task_management"; // Your database name

// Connect to database
function connectDB() {
    global $db_host, $db_user, $db_pass, $db_name, $error;
    
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    // Check connection
    if ($conn->connect_error) {
        $error = "Database connection failed: " . $conn->connect_error;
        return false;
    }
    
    return $conn;
}

// Validate user credentials
function validateUser($username, $password) {
    global $error;
    $conn = connectDB();
    
    if (!$conn) {
        return false;
    }
    
    // First check if the table exists - for debugging purposes
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows == 0) {
        $error = "Users table does not exist";
        $conn->close();
        return false;
    }
    
    // Check the structure of the users table
    $stmt = $conn->prepare("SELECT * FROM users WHERE name = ?");
    
    // Check if prepare was successful
    if ($stmt === false) {
        $error = "SQL Error: " . $conn->error;
        $conn->close();
        return false;
    }
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password with password_verify (assuming passwords are hashed)
        if (password_verify($password, $user['password'])) {
            $stmt->close();
            $conn->close();
            return $user;
        } else {
            // For debugging, you can check if passwords are properly hashed
            $error = "Invalid username or password";
        }
    } else {
        $error = "Invalid username or password";
    }
    
    $stmt->close();
    $conn->close();
    return false;
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = "Username and password are required";
    } else {
        // Authenticate user
        $user = validateUser($username, $password);
        
        if ($user) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            
            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        }
        // Error message is set in validateUser function
    }
}

// For debugging - display database tables
function displayTables() {
    $conn = connectDB();
    if (!$conn) return "Cannot connect to database";
    
    $output = "<div style='display:none;'>";
    $result = $conn->query("SHOW TABLES");
    
    if ($result->num_rows > 0) {
        $output .= "<p>Database tables:</p><ul>";
        while($row = $result->fetch_row()) {
            $output .= "<li>" . $row[0] . "</li>";
        }
        $output .= "</ul>";
    } else {
        $output .= "<p>No tables found in database</p>";
    }
    
    $conn->close();
    $output .= "</div>";
    return $output;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Task Management System</title>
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
            max-width: 450px;
            padding: 40px 30px;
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
            margin-bottom: 30px;
            font-size: 2rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-align: center;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .form-group {
            position: relative;
            width: 100%;
            margin-bottom: 25px;
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px;
            background: rgba(30, 30, 45, 0.5);
            border: none;
            outline: none;
            border-radius: 10px;
            font-size: 1rem;
            color: #e4e4e4;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            letter-spacing: 1px;
            border: 1px solid rgba(60, 60, 80, 0.3);
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            border: 1px solid rgba(0, 180, 216, 0.5);
            box-shadow: 0 0 10px rgba(0, 180, 216, 0.3);
        }

        .form-group label {
            position: absolute;
            top: 15px;
            left: 20px;
            font-size: 1rem;
            color: #a0a0a0;
            pointer-events: none;
            transition: all 0.3s ease;
        }

        .form-group input:focus ~ label,
        .form-group input:valid ~ label {
            top: -10px;
            left: 15px;
            font-size: 0.8rem;
            padding: 0 5px;
            background: rgba(30, 30, 45, 0.8);
            border-radius: 5px;
            color: #00b4d8;
        }

        .form-group .icon {
            position: absolute;
            top: 15px;
            right: 20px;
            color: #a0a0a0;
            transition: all 0.3s ease;
        }

        .form-group input:focus ~ .icon,
        .form-group input:valid ~ .icon {
            color: #00b4d8;
        }

        .login-btn {
            width: 100%;
            padding: 15px 0;
            background: rgba(0, 180, 216, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 180, 216, 0.3);
            border-radius: 10px;
            color: #e4e4e4;
            font-size: 1rem;
            font-weight: 500;
            letter-spacing: 1px;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .login-btn:hover {
            background: rgba(0, 180, 216, 0.4);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .signup-link {
            margin-top: 25px;
            color: #a0a0a0;
            text-align: center;
        }

        .signup-link a {
            color: #00b4d8;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .signup-link a:hover {
            text-decoration: underline;
        }

        .error-message {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #ff6b6b;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            width: 100%;
            text-align: center;
            font-size: 0.9rem;
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            color: #00b4d8;
            text-decoration: none;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            color: #48cae4;
            transform: translateX(-5px);
        }

        .back-btn i {
            margin-right: 5px;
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
        }
    </style>
</head>
<body>
    <?php echo displayTables(); ?>

    <div class="floating-shapes">
        <div></div>
        <div></div>
        <div></div>
        <div></div>
    </div>

    <a href="index.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>

    <div class="container">
        <h1>LOGIN</h1>
        
        <?php if (!empty($error)): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <div class="form-group">
                <input type="text" name="username" id="username" required>
                <label for="username">Username</label>
                <div class="icon">
                    <i class="fas fa-user"></i>
                </div>
            </div>
            
            <div class="form-group">
                <input type="password" name="password" id="password" required>
                <label for="password">Password</label>
                <div class="icon">
                    <i class="fas fa-lock"></i>
                </div>
            </div>
            
            <button type="submit" class="login-btn">LOGIN</button>
            
            <div class="signup-link">
                Not registered yet? <a href="signup.php">Create an account</a>
            </div>
        </form>
    </div>

    <script>
        // Floating label effect
        const inputs = document.querySelectorAll('.form-group input');
        
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                if (this.value.length > 0) {
                    this.classList.add('has-content');
                } else {
                    this.classList.remove('has-content');
                }
            });
            
            // Check initial content (in case of form resubmission)
            if (input.value.length > 0) {
                input.classList.add('has-content');
            }
        });
    </script>
</body>
</html>