<?php
// Start session
session_start();

require_once __DIR__ . '/../Registration System/config.php';

// Initialize variables
$email = "";
$email_err = $success_msg = $error_msg = "";
$new_password = $confirm_password = "";
$new_password_err = $confirm_password_err = "";
$step = 1; // Step 1: Email verification, Step 2: Password reset

// Check if we're in step 2 (resetting password)
if (isset($_SESSION['reset_email']) && isset($_POST['reset_password'])) {
    $step = 2;
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // STEP 1: Verify email exists
    if (isset($_POST['verify_email'])) {
        
        // Validate email
        if (empty(trim($_POST["email"]))) {
            $email_err = "Please enter your email address.";
        } else {
            $email = trim($_POST["email"]);
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email_err = "Please enter a valid email address.";
            }
        }
        
        // If no errors, check if email exists in database
        if (empty($email_err)) {
            $sql = "SELECT id, email FROM registered_users WHERE email = ?";
            
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "s", $param_email);
                $param_email = $email;
                
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_store_result($stmt);
                    
                    if (mysqli_stmt_num_rows($stmt) == 1) {
                        // Email exists, proceed to password reset
                        $_SESSION['reset_email'] = $email;
                        $step = 2;
                    } else {
                        $email_err = "No account found with that email address.";
                    }
                } else {
                    $error_msg = "Oops! Something went wrong. Please try again later.";
                }
                
                mysqli_stmt_close($stmt);
            }
        }
    }
    
    // STEP 2: Reset password
    if (isset($_POST['reset_password']) && isset($_SESSION['reset_email'])) {
        
        // Validate new password
        if (empty(trim($_POST["new_password"]))) {
            $new_password_err = "Please enter a new password.";
        } elseif (strlen(trim($_POST["new_password"])) < 6) {
            $new_password_err = "Password must be at least 6 characters.";
        } else {
            $new_password = trim($_POST["new_password"]);
        }
        
        // Validate confirm password
        if (empty(trim($_POST["confirm_password"]))) {
            $confirm_password_err = "Please confirm your new password.";
        } else {
            $confirm_password = trim($_POST["confirm_password"]);
            if (empty($new_password_err) && ($new_password != $confirm_password)) {
                $confirm_password_err = "Passwords do not match.";
            }
        }
        
        // Update password in database if no errors
        if (empty($new_password_err) && empty($confirm_password_err)) {
            $sql = "UPDATE registered_users SET password = ? WHERE email = ?";
            
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "ss", $param_password, $param_email);
                
                // Hash the password
                $param_password = password_hash($new_password, PASSWORD_DEFAULT);
                $param_email = $_SESSION['reset_email'];
                
                if (mysqli_stmt_execute($stmt)) {
                    // Password updated successfully
                    unset($_SESSION['reset_email']);
                    $success_msg = "Password reset successful! You can now login with your new password.";
                    $step = 3; // Success step
                } else {
                    $error_msg = "Oops! Something went wrong. Please try again later.";
                }
                
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Close database connection at the end
mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - User Registration and Login System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Dashboard-style layout for reset password page */
        .dashboard-container {
            max-width: 900px;
            margin: 50px auto;
            background-color: #fff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .dashboard-container h2 {
            color: #333;
            margin-bottom: 25px;
            font-size: 2em;
        }
        .profile-section {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 30px;
            margin-top: 30px;
            text-align: left;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #f5c6cb;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .info-text {
            color: #666;
            font-size: 1em;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 30px;
            font-size: 0.95em;
        }
        
        .back-to-login a {
            color: #57147d;
            text-decoration: none;
            font-weight: bold;
        }
        
        .back-to-login a:hover {
            text-decoration: underline;
        }
        
        .reset-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-top: 20px;
        }
        
        .form-group {
            text-align: left;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 1em;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1em;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #57147d;
        }
        
        .dashboard-links {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        
        .dashboard-links a,
        .dashboard-links button {
            background-color: #57147d;
            color: white;
            padding: 12px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1em;
        }
        
        .dashboard-links a:hover,
        .dashboard-links button:hover {
            background-color: #43105f;
        }
        
        .required {
            color: #ff0000;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-title">User Registration and Login System</div>
    </header>

    <!-- Dashboard Container -->
    <div class="dashboard-container">
            
            <?php if ($step == 1): ?>
                <!-- Step 1: Email Verification -->
                <h2>Reset Password</h2>
                
                <div class="profile-section">
                    <p class="info-text">
                        Enter your email address below and we'll help you reset your password.
                    </p>
                    
                    <?php 
                    if (!empty($error_msg)) {
                        echo '<div class="error-message">' . $error_msg . '</div>';
                    }
                    ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="reset-form">
                    
                        <div class="form-group">
                            <label>Email Address <span class="required">*</span></label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            <?php if (!empty($email_err)): ?>
                                <span style="color: #ff0000; font-size: 0.85em; display: block; margin-top: 5px;"><?php echo $email_err; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="dashboard-links">
                            <button type="submit" name="verify_email">Continue</button>
                        </div>
                    </form>
                </div>
                
            <?php elseif ($step == 2): ?>
                <!-- Step 2: Reset Password -->
                <h2>Create New Password</h2>
                
                <div class="profile-section">
                    <p class="info-text">
                        Please enter your new password for <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong>
                    </p>
                    
                    <?php 
                    if (!empty($error_msg)) {
                        echo '<div class="error-message">' . $error_msg . '</div>';
                    }
                    ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="reset-form">
                    
                        <div class="form-group">
                            <label>New Password <span class="required">*</span></label>
                            <input type="password" name="new_password" required>
                            <?php if (!empty($new_password_err)): ?>
                                <span style="color: #ff0000; font-size: 0.85em; display: block; margin-top: 5px;"><?php echo $new_password_err; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label>Confirm New Password <span class="required">*</span></label>
                            <input type="password" name="confirm_password" required>
                            <?php if (!empty($confirm_password_err)): ?>
                                <span style="color: #ff0000; font-size: 0.85em; display: block; margin-top: 5px;"><?php echo $confirm_password_err; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="dashboard-links">
                            <button type="submit" name="reset_password">Reset Password</button>
                        </div>
                    </form>
                </div>
                
            <?php elseif ($step == 3): ?>
                <!-- Step 3: Success -->
                <h2>Password Reset Successful!</h2>
                
                <div class="profile-section">
                    <?php 
                    if (!empty($success_msg)) {
                        echo '<div class="success-message">' . $success_msg . '</div>';
                    }
                    ?>
                    
                    <p class="info-text">
                        Your password has been successfully reset. You can now login to your account using your new password.
                    </p>
                    
                    <div class="dashboard-links">
                        <a href="login_page.php">Go to Login</a>
                    </div>
                </div>
                
            <?php endif; ?>
            
            <div class="back-to-login">
                Remember your password? <a href="login_page.php">Login here</a>
            </div>
    </div>
</body>
</html>