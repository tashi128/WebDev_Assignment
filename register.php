<?php
session_start();
require_once "database.php";

// Redirect if already logged in
if (isset($_SESSION["account"])) {
    header('Location: index.php');
    exit();
}

$username = '';
$first_name = '';
$last_name = '';
$mobile = '';
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $username = trim($_POST['username']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $mobile = trim($_POST['mobile']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Server-side validation
    $errors = [];
    
    // Validate username
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters.";
    }
    
    // Validate names
    if (empty($first_name)) {
        $errors[] = "First name is required.";
    }
    if (empty($last_name)) {
        $errors[] = "Last name is required.";
    }
    
    // Validate mobile (10 digits numeric)
    if (empty($mobile)) {
        $errors[] = "Mobile number is required.";
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $errors[] = "Mobile number must be exactly 10 digits.";
    }
    
    // Validate password
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter (A-Z).";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter (a-z).";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number (0-9).";
    } elseif (!preg_match('/[\W_]/', $password)) {
        $errors[] = "Password must contain at least one special character (!@#$%^&* etc.).";
    }
    
    // Validate password confirmation
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    // If no validation errors, check database
    if (empty($errors)) {
        // Check if username already exists using prepared statement
        $check_sql = "SELECT username FROM Users WHERE username = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "Username already exists. Please choose another.";
        } else {
            // Insert new user using prepared statement
            $insert_sql = "INSERT INTO Users (username, password, first_name, last_name, mobile) 
                           VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param("sssss", $username, $password, $first_name, $last_name, $mobile);
            
            if ($stmt->execute()) {
                $success_message = "Registration successful! You can now <a href='login.php'>login here</a>.";
                // Clear form
                $username = $first_name = $last_name = $mobile = '';
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
        }
    }
    
    // Display errors
    if (!empty($errors)) {
        $error_message = "<ul>";
        foreach ($errors as $error) {
            $error_message .= "<li>" . htmlspecialchars($error) . "</li>";
        }
        $error_message .= "</ul>";
    }
}
?>

<?php require_once "header.php"; ?>

<div class="card">
    <h1>Register New Account</h1>
    
    <?php if ($error_message): ?>
        <div class="error">
            <strong>Please fix the following errors:</strong>
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="success">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <form method="post" action="register.php">
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" 
                   value="<?php echo htmlspecialchars($username); ?>" required
                   placeholder="Choose a username (min 3 characters)">
        </div>
        
        <div class="form-group">
            <label for="first_name">First Name *</label>
            <input type="text" id="first_name" name="first_name" 
                   value="<?php echo htmlspecialchars($first_name); ?>" required
                   placeholder="Enter your first name">
        </div>
        
        <div class="form-group">
            <label for="last_name">Last Name *</label>
            <input type="text" id="last_name" name="last_name" 
                   value="<?php echo htmlspecialchars($last_name); ?>" required
                   placeholder="Enter your last name">
        </div>
        
        <div class="form-group">
            <label for="mobile">Mobile Number *</label>
            <input type="tel" id="mobile" name="mobile" 
                   value="<?php echo htmlspecialchars($mobile); ?>" required
                   placeholder="10 digits (e.g., 0871234567)"
                   pattern="[0-9]{10}">
            <small>Must be exactly 10 digits</small>
        </div>
        
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required
                   placeholder="Enter your password">
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" required
                   placeholder="Re-enter your password">
        </div>
        
        <div class="alert info">
            <strong>Password Requirements:</strong>
            <ul>
                <li>At least 6 characters long</li>
                <li>At least one uppercase letter (A-Z)</li>
                <li>At least one lowercase letter (a-z)</li>
                <li>At least one number (0-9)</li>
                <li>At least one special character (!@#$%^&* etc.)</li>
            </ul>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn">Register</button>
            <a href="login.php" class="btn" style="background-color: #95a5a6;">Cancel</a>
        </div>
        
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </form>
</div>

<?php 
$conn->close();
require_once "footer.php"; 
?>