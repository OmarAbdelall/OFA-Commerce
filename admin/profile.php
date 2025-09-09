<?php
//include header
require_once 'includes/header.php';

//get current admin details, so we can update them later.
$admin_id = $_SESSION['admin_id'];
$admin_username = $_SESSION['admin_username'];

//handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_username = sanitize($_POST['username']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    //validate inputs 
    $errors = [];
    
    // Check if username is provided
    if (empty($new_username)) {
        $errors[] = "Username is required.";
    }
    
    //check if changing password
    $update_password = false;
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        //verify current password
        $query = "SELECT password FROM admins WHERE admin_id = ?";
        $stmt = mysqli_prepare($conn, $query);// prepare the sql statement
        mysqli_stmt_bind_param($stmt, "i", $admin_id);//"i" means the parameter is an integer (that's the admin_id).
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $admin = mysqli_fetch_assoc($result);
        
        if (!password_verify($current_password, $admin['password'])) {
            $errors[] = "Current password is incorrect.";
        }
        
        //check if new password is provided
        if (empty($new_password)) {
            $errors[] = "New password is required.";
        }
        
        //check if passwords match
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match.";
        }
        
        //check password length
        if (strlen($new_password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        
        $update_password = true;
    }
    
    //update profile if no errors
    if (empty($errors)) {
        if ($update_password) {
            //hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update username and password
            $query = "UPDATE admins SET username = ?, password = ? WHERE admin_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssi", $new_username, $hashed_password, $admin_id);
        } else {
            // Update username only
            $query = "UPDATE admins SET username = ? WHERE admin_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "si", $new_username, $admin_id);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            // Update session with new username
            $_SESSION['admin_username'] = $new_username;
            $successMessage = "Profile updated successfully.";
            $admin_username = $new_username;
        } else {
            $errorMessage = "Error updating profile: " . mysqli_error($conn);
        }
    } else {
        $errorMessage = "Please correct the following errors: <ul>";
        foreach ($errors as $error) {
            $errorMessage .= "<li>" . $error . "</li>";
        }
        $errorMessage .= "</ul>";
    }
}
?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h3 class="card-title">Edit Profile</h3>
    </div>
    <div class="card-body">
        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success"><?php echo $successMessage; ?></div>
        <?php endif; ?>
        
        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        
        <form method="post" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" class="form-control" id="username" name="username" value="<?php echo $admin_username; ?>" required>
            </div>
            
            <div class="password-section mt-4">
                <h4>Change Password</h4>
                <p class="text-muted">Leave these fields empty if you don't want to change your password.</p>
                
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password">
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" class="form-control" id="new_password" name="new_password">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                </div>
            </div>
            
            <div class="form-group mt-4">
                <button type="submit" class="btn btn-primary">Update Profile</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<style>
.card {
    max-width: 800px;
    margin: 0 auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-radius: 8px;
}

.card-header {
    border-radius: 8px 8px 0 0;
    padding: 15px 20px;
}

.card-body {
    padding: 30px;
}

.form-group {
    margin-bottom: 20px;
}

.password-section {
    background-color: #f9f9f9;
    padding: 20px;
    border-radius: 8px;
    margin-top: 30px;
    border: 1px solid #eee;
}

.password-section h4 {
    margin-top: 0;
    margin-bottom: 15px;
    color: #444;
}

.btn {
    padding: 10px 20px;
}
</style>

<?php
// Include footer
require_once 'includes/footer.php';
?> 