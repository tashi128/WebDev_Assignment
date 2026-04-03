<?php
session_start();
require_once "database.php";

// If already logged in, redirect to index
if (isset($_SESSION["account"])) {
    header("Location: index.php");
    exit();
}

$error_message = '';
$username = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    
    // Server-side validation
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username is required.";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    
    if (empty($errors)) {
        // Check credentials using prepared statement
        $sql = "SELECT username FROM Users WHERE username = ? AND password = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION["account"] = $username;
            $_SESSION["success"] = "Welcome back, " . htmlspecialchars($username) . "!";
            header('Location: index.php');
            exit();
        } else {
            $errors[] = "Invalid username or password.";
        }
    }
    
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
    <h1>Login to Your Account</h1>
    
    <?php if ($error_message): ?>
        <div class="error">
            <strong>Login failed:</strong>
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION["success"]) && !isset($_SESSION["account"])): ?>
        <div class="success">
            <?php echo $_SESSION["success"]; ?>
            <?php unset($_SESSION["success"]); ?>
        </div>
    <?php endif; ?>
    
    <form method="post" action="login.php">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" 
                   value="<?php echo htmlspecialchars($username); ?>" required
                   placeholder="Enter your username">
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required
                   placeholder="Enter your password">
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn">Login</button>
            <a href="register.php" class="btn" style="background-color: #95a5a6;">Register</a>
        </div>
        
        <p>Don't have an account? <a href="register.php">Register here</a></p>
    </form>
</div>

<?php 
$conn->close();
require_once "footer.php"; 
?>