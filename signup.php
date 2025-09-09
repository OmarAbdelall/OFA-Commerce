<?php
// Include any required files
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Handle signup form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate input
    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $errorMessage = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $errorMessage = "Passwords do not match.";
    } elseif (strlen($password) < 4) {
        $errorMessage = "Password must be at least 4 characters long.";
    } else {
        // Check if email already exists
        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) > 0) {
            $errorMessage = "Email already exists.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $sql = "INSERT INTO users (full_name, email, password) VALUES ('$full_name', '$email', '$hashed_password')";
            
            if (mysqli_query($conn, $sql)) {
                // Set session variables
                $_SESSION['user_id'] = mysqli_insert_id($conn);
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                
                // Redirect to home page
                header("Location: index.php");
                exit();
            } else {
                $errorMessage = "Error creating account. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - OFA</title>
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
            
            <h2 class="auth-title">Create an Account</h2>
            
            <?php if (isset($errorMessage)): ?>
                <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
            <?php endif; ?>
            
            <form class="auth-form" method="POST" action="">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Sign Up</button>
            </form>
            
            <div class="auth-links">
                <p>Already have an account? <a href="login.php">Login</a></p>
            </div>
        </div>
    </div>
</body>
</html> 