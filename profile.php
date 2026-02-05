<?php
// Profile page for Task Management System with dark mode theme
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

// Database configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "task_management";

// Establish database connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables for form data and messages
$success_message = '';
$error_message = '';
$phone = '';
$address = '';
$bio = '';
$join_date = date('Y-m-d'); // Default value

// Fetch complete user data from database
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        // Additional user details that might not be in session
        $phone = $user_data['phone'] ?? '';
        $address = $user_data['address'] ?? '';
        $bio = $user_data['bio'] ?? '';
        $join_date = $user_data['created_at'] ?? date('Y-m-d');
    } else {
        $error_message = "Could not retrieve user data";
    }
    $stmt->close();
} else {
    $error_message = "Database error: " . $conn->error;
}

// Handle form submission for profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    // Get form data
    $updated_name = trim($_POST['name']);
    $updated_email = trim($_POST['email']);
    $updated_phone = trim($_POST['phone'] ?? '');
    $updated_address = trim($_POST['address'] ?? '');
    $updated_bio = trim($_POST['bio'] ?? '');
    $current_password = trim($_POST['current_password'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    
    // Validate form data
    if (empty($updated_name) || empty($updated_email)) {
        $error_message = "Name and email are required fields";
    } else {
        // Start transaction
        $conn->begin_transaction();
        try {
            // Check if email already exists for another user
            if ($updated_email !== $email) {
                $email_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                if (!$email_check) {
                    throw new Exception("Database error: " . $conn->error);
                }
                
                $email_check->bind_param("si", $updated_email, $user_id);
                $email_check->execute();
                $email_result = $email_check->get_result();
                
                if ($email_result->num_rows > 0) {
                    throw new Exception("Email already in use by another account");
                }
                $email_check->close();
            }
            
            // Update user information
            $update_query = "UPDATE users SET name = ?, email = ?";
            $param_types = "ss";
            $params = [$updated_name, $updated_email];
            
            // Check if the columns exist before adding them to the query
            // This helps when the database table might not have all the fields
            $check_columns = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
            if ($check_columns->num_rows > 0) {
                $update_query .= ", phone = ?";
                $param_types .= "s";
                $params[] = $updated_phone;
            }
            
            $check_columns = $conn->query("SHOW COLUMNS FROM users LIKE 'address'");
            if ($check_columns->num_rows > 0) {
                $update_query .= ", address = ?";
                $param_types .= "s";
                $params[] = $updated_address;
            }
            
            $check_columns = $conn->query("SHOW COLUMNS FROM users LIKE 'bio'");
            if ($check_columns->num_rows > 0) {
                $update_query .= ", bio = ?";
                $param_types .= "s";
                $params[] = $updated_bio;
            }
            
            // Handle password update if provided
            if (!empty($new_password)) {
                // Verify current password
                $password_check = $conn->prepare("SELECT password FROM users WHERE id = ?");
                if (!$password_check) {
                    throw new Exception("Database error: " . $conn->error);
                }
                
                $password_check->bind_param("i", $user_id);
                $password_check->execute();
                $password_result = $password_check->get_result();
                
                if ($password_result->num_rows === 0) {
                    throw new Exception("User not found");
                }
                
                $user_password = $password_result->fetch_assoc()['password'];
                $password_check->close();
                
                if (empty($current_password) || !password_verify($current_password, $user_password)) {
                    throw new Exception("Current password is incorrect");
                }
                
                // Validate new password
                if (strlen($new_password) < 8) {
                    throw new Exception("New password must be at least 8 characters long");
                }
                
                if ($new_password !== $confirm_password) {
                    throw new Exception("New password and confirmation do not match");
                }
                
                // Add password to update query
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query .= ", password = ?";
                $param_types .= "s";
                $params[] = $hashed_password;
            }
            
            $update_query .= " WHERE id = ?";
            $param_types .= "i";
            $params[] = $user_id;
            
            $stmt = $conn->prepare($update_query);
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            
            // Create a reference array for bind_param
            $refs = [];
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key]; 
            }
            
            // Insert $param_types at the beginning of the array
            array_unshift($refs, $param_types);
            
            // Call bind_param with references
            call_user_func_array([$stmt, 'bind_param'], $refs);
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating profile: " . $stmt->error);
            }
            
            // Update session variables
            $_SESSION['name'] = $updated_name;
            $_SESSION['email'] = $updated_email;
            
            // Update local variables
            $name = $updated_name;
            $email = $updated_email;
            $phone = $updated_phone;
            $address = $updated_address;
            $bio = $updated_bio;
            
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            $success_message = "Profile updated successfully!";
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $error_message = $e->getMessage();
        }
    }
}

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
    <title>My Profile - Task Management System</title>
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

        .profile-container {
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

        .header-buttons {
            display: flex;
            gap: 15px;
        }

        .dashboard-btn {
            background: rgba(0, 180, 216, 0.2);
            color: #00b4d8;
            border: 1px solid rgba(0, 180, 216, 0.3);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
            text-decoration: none;
            display: inline-block;
        }

        .dashboard-btn:hover {
            background: rgba(0, 180, 216, 0.4);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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

        .profile-header {
            text-align: center;
            margin-bottom: 40px;
            animation: fadeIn 1s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .profile-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #00b4d8;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .profile-header p {
            font-size: 1.1rem;
            color: #a0a0a0;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Profile Content */
        .profile-content {
            width: 100%;
            max-width: 900px;
            background: rgba(30, 30, 45, 0.3);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(60, 60, 80, 0.3);
            padding: 40px;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(45deg, #00b4d8, #48cae4);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 30px;
            font-size: 3rem;
            color: #1a1a2e;
            box-shadow: 0 10px 25px rgba(0, 180, 216, 0.4);
            position: relative;
            overflow: hidden;
            transition: all 0.4s ease;
        }

        .profile-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 35px rgba(0, 180, 216, 0.6);
        }

        /* Profile Form */
        .profile-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.95rem;
            color: #a0a0a0;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            background: rgba(30, 30, 45, 0.5);
            border: 1px solid rgba(60, 60, 80, 0.3);
            border-radius: 8px;
            color: #e4e4e4;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: rgba(0, 180, 216, 0.6);
            box-shadow: 0 0 0 2px rgba(0, 180, 216, 0.2);
            background: rgba(30, 30, 45, 0.7);
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .password-toggle {
            color: #00b4d8;
            margin-top: 15px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .password-toggle:hover {
            color: #48cae4;
        }

        .password-toggle i {
            margin-right: 5px;
        }

        .password-fields {
            display: none;
            margin-top: 15px;
            animation: fadeIn 0.5s ease;
        }

        .update-btn {
            background: linear-gradient(45deg, #00b4d8, #48cae4);
            color: #1a1a2e;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            box-shadow: 0 5px 15px rgba(0, 180, 216, 0.3);
            display: block;
            width: 100%;
        }

        .update-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 180, 216, 0.5);
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            animation: fadeIn 0.5s ease;
        }

        .alert i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .alert-success {
            background: rgba(6, 214, 160, 0.2);
            border: 1px solid rgba(6, 214, 160, 0.3);
            color: #06d6a0;
        }

        .alert-error {
            background: rgba(255, 107, 107, 0.2);
            border: 1px solid rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }

        /* Member since section */
        .member-since {
            text-align: center;
            margin-top: 30px;
            color: #a0a0a0;
            font-size: 0.9rem;
        }

        .member-since span {
            color: #00b4d8;
        }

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

        /* Interactive elements */
        .input-effect {
            position: relative;
        }

        .input-effect input,
        .input-effect textarea {
            padding-left: 40px;
        }

        .input-icon {
            position: absolute;
            top: 40px;
            left: 15px;
            color: #a0a0a0;
            transition: all 0.3s ease;
        }

        .input-effect:focus-within .input-icon {
            color: #00b4d8;
            transform: scale(1.1);
        }

        .form-highlight {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #00b4d8, #48cae4);
            transition: all 0.3s ease;
        }

        .input-effect:focus-within .form-highlight {
            width: 100%;
        }

        /* Responsive styles */
        @media (max-width: 768px) {
            header {
                padding: 15px;
                flex-direction: column;
                gap: 15px;
            }
            
            .header-buttons {
                width: 100%;
                justify-content: center;
            }
            
            .main-content {
                padding: 20px;
            }
            
            .profile-header h1 {
                font-size: 2rem;
            }
            
            .profile-content {
                padding: 25px;
            }
            
            .profile-form {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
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

    <div class="profile-container">
        <header>
            <div class="profile-section">
                <div class="profile-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-info">
                    <h3><?php echo htmlspecialchars($name); ?></h3>
                    <p><?php echo htmlspecialchars($email); ?></p>
                </div>
            </div>
            
            <div class="header-buttons">
                <a href="dashboard.php" class="dashboard-btn">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="?logout=true" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </header>

        <div class="main-content">
            <div class="profile-header">
                <h1>My Profile</h1>
                <p>View and update your personal information</p>
            </div>

            <div class="profile-content">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                
                <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="profile-form">
                    <div class="form-group input-effect">
                        <label for="name">Full Name</label>
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                        <div class="form-highlight"></div>
                    </div>
                    
                    <div class="form-group input-effect">
                        <label for="email">Email Address</label>
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        <div class="form-highlight"></div>
                    </div>
                    
                    <div class="form-group input-effect">
                        <label for="phone">Phone Number</label>
                        <i class="fas fa-phone input-icon"></i>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
                        <div class="form-highlight"></div>
                    </div>
                    
                    <div class="form-group input-effect">
                        <label for="address">Address</label>
                        <i class="fas fa-map-marker-alt input-icon"></i>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($address); ?>">
                        <div class="form-highlight"></div>
                    </div>
                    
                    <div class="form-group full-width input-effect">
                        <label for="bio">Bio</label>
                        <i class="fas fa-info-circle input-icon"></i>
                        <textarea id="bio" name="bio"><?php echo htmlspecialchars($bio); ?></textarea>
                        <div class="form-highlight"></div>
                    </div>
                    
                    <div class="form-group full-width">
                        <div class="password-toggle" id="passwordToggle">
                            <i class="fas fa-lock"></i> Change Password
                        </div>
                        
                        <div class="password-fields" id="passwordFields">
                            <div class="form-group input-effect">
                                <label for="current_password">Current Password</label>
                                <i class="fas fa-key input-icon"></i>
                                <input type="password" id="current_password" name="current_password">
                                <div class="form-highlight"></div>
                            </div>
                            
                            <div class="form-group input-effect">
                                <label for="new_password">New Password</label>
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="new_password" name="new_password">
                                <div class="form-highlight"></div>
                            </div>
                            
                            <div class="form-group input-effect">
                                <label for="confirm_password">Confirm New Password</label>
                                <i class="fas fa-check-circle input-icon"></i>
                                <input type="password" id="confirm_password" name="confirm_password">
                                <div class="form-highlight"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <button type="submit" name="update_profile" class="update-btn">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
                
                <div class="member-since">
                    Member since: <span><?php echo date('F d, Y', strtotime($join_date)); ?></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password fields toggle
        const passwordToggle = document.getElementById('passwordToggle');
        const passwordFields = document.getElementById('passwordFields');
        
        passwordToggle.addEventListener('click', function() {
            if (passwordFields.style.display === 'block') {
                passwordFields.style.display = 'none';
                this.innerHTML = '<i class="fas fa-lock"></i> Change Password';
            } else {
                passwordFields.style.display = 'block';
                this.innerHTML = '<i class="fas fa-lock-open"></i> Hide Password Fields';
            }
        });
        
        // Enhanced form field effects
        const formInputs = document.querySelectorAll('input, textarea');
        
        formInputs.forEach(input => {
            // Add focus effects
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-3px)';
                this.style.boxShadow = '0 10px 25px rgba(0, 180, 216, 0.2)';
            });
            
            // Remove focus effects
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
                this.style.boxShadow = 'none';
            });
            
            // Add floating effect on text input
            input.addEventListener('input', function() {
                if (this.value.length > 0) {
                    this.classList.add('has-content');
                } else {
                    this.classList.remove('has-content');
                }
            });
            
            // Initialize any fields that already have content
            if (input.value.length > 0) {
                input.classList.add('has-content');
            }
        });
        
        // Enhanced profile avatar hover effect
        const profileAvatar = document.querySelector('.profile-avatar');
        
        profileAvatar.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05) rotate(5deg)';
            this.style.boxShadow = '0 15px 35px rgba(0, 180, 216, 0.6)';
        });
        
        profileAvatar.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) rotate(0deg)';
            this.style.boxShadow = '0 10px 25px rgba(0, 180, 216, 0.4)';
        });
        
        // Form submission animation
        const updateForm = document.querySelector('.profile-form');
        const updateBtn = document.querySelector('.update-btn');
        
        updateForm.addEventListener('submit', function() {
            updateBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Updating...';
            updateBtn.style.pointerEvents = 'none';
        });
        
        // Auto-hide alerts after 5 seconds
        const alerts = document.querySelectorAll('.alert');
        
        if (alerts.length > 0) {
            setTimeout(() => {
                alerts.forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 500);
                });
            }, 5000);
        }
    </script>
</body>
</html>