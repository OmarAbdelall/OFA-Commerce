<?php
// Include any required files
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    // Validate email and password
    if (empty($email) || empty($password)) {
        $errorMessage = "Please fill in all fields.";
    } else {
        // Check if user exists
        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['logged_in'] = true;
                
                // Redirect to home page
                header("Location: index.php");
                exit();
            } else {
                $errorMessage = "Invalid email or password.";
            }
        } else {
            $errorMessage = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - OFA</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="favicon.ico">
    <style>
        :root {
            --sage: #7D8471;
            --deep-olive: #54594F;
            --light-sage: #A3AD96;
            --soft-white: #F5F5F5;
        }

        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background-color: var(--soft-white);
        }
        
        .auth-card {
            background-color: white;
            padding: 2.5rem;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 400px;
            border-top: 4px solid var(--sage);
        }
        
        .auth-logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .auth-logo img {
            max-height: 50px;
            width: auto;
        }
        
        .auth-title {
            text-align: center;
            margin-bottom: 24px;
            color: var(--deep-olive);
            font-size: 24px;
            font-weight: 600;
        }
        
        .auth-form .form-group {
            margin-bottom: 16px;
        }
        
        .auth-form label {
            display: block;
            margin-bottom: 6px;
            color: var(--deep-olive);
            font-size: 16px;
        }
        
        .auth-form input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 16px;
            transition: all 0.2s ease;
        }
        
        .auth-form input:focus {
            outline: none;
            border-color: var(--sage);
            box-shadow: 0 0 0 2px rgba(125, 132, 113, 0.1);
        }
        
        .auth-form .btn {
            width: 100%;
            padding: 12px;
            margin-top: 16px;
            background-color: var(--sage);
            border: none;
            border-radius: 3px;
            color: white;
            font-weight: 500;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .auth-form .btn:hover {
            background-color: var(--deep-olive);
        }
        
        .auth-links {
            text-align: center;
            margin-top: 24px;
            font-size: 16px;
        }
        
        .auth-links a {
            color: var(--sage);
            text-decoration: none;
            transition: color 0.2s ease;
        }
        
        .auth-links a:hover {
            color: var(--deep-olive);
        }
        
        .alert {
            padding: 12px;
            border-radius: 3px;
            margin-bottom: 16px;
            background-color: rgba(125, 132, 113, 0.1);
            color: var(--deep-olive);
            border-left: 3px solid var(--sage);
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <img src="ofa.png" alt="OFA Logo">
            </div>
            
            <h2 class="auth-title">Welcome Back</h2>
            
            <?php if (isset($errorMessage)): ?>
                <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
            <?php endif; ?>
            
            <form class="auth-form" method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <div class="auth-links">
                <p>Don't have an account? <a href="signup.php">Sign up</a></p>
                <p><a href="forgot-password.php">Forgot your password?</a></p>
            </div>
        </div>
    </div>
</body>
</html> 