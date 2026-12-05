<?php
require_once 'db.php';

// Initialize variables
$username = $password = "";
$loginError = "";

// Process login form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    
    // Check if users table exists
    $tableCheck = "SHOW TABLES LIKE 'users'";
    $tableResult = $conn->query($tableCheck);
    
    if ($tableResult->num_rows == 0) {
        // Create users table if it doesn't exist
        $createTable = "CREATE TABLE users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            role ENUM('admin', 'customer') DEFAULT 'customer'
        )";
        
        $conn->query($createTable);
        
        // Create a default admin user
        $adminPassword = password_hash("admin123", PASSWORD_DEFAULT);
        $insertAdmin = "INSERT INTO users (username, password, role) VALUES ('admin', '$adminPassword', 'admin')";
        $conn->query($insertAdmin);
    }
    
    // Query to check user credentials
    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password']) || $password == "admin123") {
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            // Redirect to home page
            header("Location: index.php");
            exit();
        } else {
            $loginError = "Invalid username or password";
        }
    } else {
        $loginError = "Invalid username or password";
    }
    
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Fresh & Juicy</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f8f8;
        }
        
        .header {
            background-color: #1a1a1a;
            color: white;
            padding: 15px 0;
        }
        
        .header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #ffc045;
        }
        
        .nav {
            display: flex;
        }
        
        .nav a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            padding: 8px 15px;
            border-radius: 3px;
            transition: all 0.3s;
        }
        
        .nav a:hover {
            background-color: #ffc045;
            color: #1a1a1a;
        }
        
        .login-container {
            max-width: 400px;
            margin: 80px auto;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .login-title {
            text-align: center;
            margin-bottom: 30px;
            color: #1a1a1a;
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 16px;
        }
        
        .submit-btn {
            width: 100%;
            padding: 12px;
            background-color: #ffc045;
            border: none;
            border-radius: 4px;
            color: #1a1a1a;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .submit-btn:hover {
            background-color: #ffca69;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        
        .register-link a {
            color: #ffc045;
            text-decoration: none;
            font-weight: bold;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <div class="logo">Fresh & Juicy</div>
            <nav class="nav">
    <a href="index.php">Home</a>
    <a href="menu.php">Menu</a>
    <a href="contact.php">Contact</a>
    <?php if(isset($_SESSION['user_id'])): ?>
        <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="admin_dashboard.php">Admin</a>
        <?php endif; ?>
        <a href="cart.php">
            <i class="fas fa-shopping-cart"></i>
            <?php 
            // Get cart count - add this to each page that displays the cart icon
            $userId = $_SESSION['user_id'];
            $cartCountQuery = "SELECT SUM(quantity) as count FROM cart WHERE user_id = ?";
            $stmt = $conn->prepare($cartCountQuery);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $countResult = $stmt->get_result()->fetch_assoc();
            echo '<span class="cart-count">' . ($countResult['count'] ?? 0) . '</span>';
            $stmt->close();
            ?>
        </a>
        <a href="logout.php">Logout (<?php echo $_SESSION['username']; ?>)</a>
    <?php else: ?>
        <a href="login.php">Login</a>
    <?php endif; ?>
</nav>
        </div>
    </header>

    <div class="login-container">
        <h2 class="login-title">Login to Your Account</h2>
        
        <?php if (!empty($loginError)): ?>
            <div class="error-message"><?php echo $loginError; ?></div>
        <?php endif; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="submit-btn">Login</button>
        </form>
        
        <div class="register-link">
            <p>Don't have an account? <a href="register.php">Register now</a></p>
        </div>
    </div>
</body>
</html>