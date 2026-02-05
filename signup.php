<?php
// Signup page for Task Management System with dark mode theme
session_start();

// Initialize variables
$error = "";
$success = false;

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Simple validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } else {
        // Database connection
        $dbHost = "localhost";
        $dbUser = "root";
        $dbPass = "";
        $dbName = "task_management";
        
        // Create connection
        $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
        
        // Check connection
        if ($conn->connect_error) {
            $error = "Database connection failed: " . $conn->connect_error;
        } else {
            // Check if email already exists
            $checkQuery = "SELECT * FROM users WHERE email = ?";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Email already registered";
                $checkStmt->close();
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user data
                $insertQuery = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
                $insertStmt = $conn->prepare($insertQuery);
                $insertStmt->bind_param("sss", $name, $email, $hashed_password);
                
                if ($insertStmt->execute()) {
                    $success = true;
                } else {
                    $error = "Error registering user: " . $conn->error;
                }
                
                $insertStmt->close();
            }
            
            $conn->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup - Task Management System</title>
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
            max-width: 500px;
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

        .signup-btn {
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

        .signup-btn:hover {
            background: rgba(0, 180, 216, 0.4);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .login-link {
            margin-top: 25px;
            color: #a0a0a0;
            text-align: center;
        }

        .login-link a {
            color: #00b4d8;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .login-link a:hover {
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

        .success-message {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #4dff91;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            width: 100%;
            text-align: center;
            font-size: 1rem;
            position: relative;
            overflow: hidden;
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

        /* Sparkle Animation */
        .sparkle {
            position: absolute;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #fff;
            opacity: 0;
            pointer-events: none;
            z-index: 100;
            animation: sparkleAnimation 1.5s ease-in-out;
        }

        @keyframes sparkleAnimation {
            0% {
                transform: scale(0) rotate(0deg);
                opacity: 0;
            }
            20% {
                transform: scale(1) rotate(45deg);
                opacity: 1;
            }
            100% {
                transform: scale(0) rotate(90deg);
                opacity: 0;
            }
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
    <div class="floating-shapes">
        <div></div>
        <div></div>
        <div></div>
        <div></div>
    </div>

    <a href="index.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>

    <div id="sparkle-container"></div>

    <div class="container">
        <h1>SIGN UP</h1>
        
        <?php if (!empty($error)): ?>
        <div class="error-message">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="success-message" id="success-message">
            Successfully registered! <i class="fas fa-check-circle"></i><br>
            You can now <a href="login.php" style="color: #4dff91; text-decoration: underline;">login</a> to your account.
        </div>
        <script>
            // Create sparkles when registration is successful
            window.onload = function() {
                createSparkles();
            };
        </script>
        <?php else: ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <div class="form-group">
                <input type="text" name="name" id="name" required>
                <label for="name">Full Name</label>
                <div class="icon">
                    <i class="fas fa-user"></i>
                </div>
            </div>
            
            <div class="form-group">
                <input type="email" name="email" id="email" required>
                <label for="email">Email Address</label>
                <div class="icon">
                    <i class="fas fa-envelope"></i>
                </div>
            </div>
            
            <div class="form-group">
                <input type="password" name="password" id="password" required>
                <label for="password">Password</label>
                <div class="icon">
                    <i class="fas fa-lock"></i>
                </div>
            </div>
            
            <div class="form-group">
                <input type="password" name="confirm_password" id="confirm_password" required>
                <label for="confirm_password">Confirm Password</label>
                <div class="icon">
                    <i class="fas fa-lock"></i>
                </div>
            </div>
            
            <button type="submit" class="signup-btn">SIGN UP</button>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </form>
        <?php endif; ?>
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
        });

        // Function to create sparkle effects
        function createSparkles() {
            const successMessage = document.getElementById('success-message');
            if (!successMessage) return;
            
            const sparkleContainer = document.getElementById('sparkle-container');
            const rect = successMessage.getBoundingClientRect();
            
            // Create multiple sparkles
            for (let i = 0; i < 50; i++) {
                setTimeout(() => {
                    const sparkle = document.createElement('div');
                    sparkle.className = 'sparkle';
                    
                    // Random position around the success message
                    const x = rect.left + Math.random() * rect.width;
                    const y = rect.top + Math.random() * rect.height;
                    
                    sparkle.style.left = `${x}px`;
                    sparkle.style.top = `${y}px`;
                    
                    // Random color
                    const colors = ['#4dff91', '#48cae4', '#00b4d8', '#ffffff'];
                    sparkle.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                    
                    // Random size
                    const size = 3 + Math.random() * 8;
                    sparkle.style.width = `${size}px`;
                    sparkle.style.height = `${size}px`;
                    
                    sparkleContainer.appendChild(sparkle);
                    
                    // Remove sparkle after animation ends
                    setTimeout(() => {
                        sparkle.remove();
                    }, 1500);
                }, Math.random() * 2000); // Random delay for each sparkle
            }
        }
    </script>
</body>
</html>