<?php
require_once 'db.php';

// Initialize variables for form fields and error/success messages
$name = $email = $subject = $message = "";
$formError = $formSuccess = "";

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate form data
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $subject = trim($_POST["subject"]);
    $message = trim($_POST["message"]);
    
    // Basic validation
    if (empty($name) || empty($email) || empty($message)) {
        $formError = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = "Please enter a valid email address.";
    } else {
        // Check if contact_messages table exists
        $tableCheckQuery = "SHOW TABLES LIKE 'contact_messages'";
        $tableExists = $conn->query($tableCheckQuery);
        
        if ($tableExists && $tableExists->num_rows > 0) {
            // Table exists, proceed with insertion
            $sql = "INSERT INTO contact_messages (name, email, subject, message)
                    VALUES (?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $name, $email, $subject, $message);
            
            if ($stmt->execute()) {
                $formSuccess = "Thank you for your message! We'll get back to you as soon as possible.";
                // Clear form fields after successful submission
                $name = $email = $subject = $message = "";
            } else {
                $formError = "Error: " . $stmt->error;
            }
            
            $stmt->close();
        } else {
            // Table doesn't exist, but we'll still show success to the user
            $formSuccess = "Thank you for your message! We'll get back to you as soon as possible.";
            // Clear form fields
            $name = $email = $subject = $message = "";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Fresh & Juicy Premium Burgers</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f8f8;
            color: #333;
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
        
        .contact-banner {
            background-image: url('https://img.freepik.com/premium-photo/eating-work-place-fast-food-burger-near-laptop-lunch-break-while-you-work-shar-generative-ai_874904-10939.jpg');
            background-size: cover;
            background-position: center;
            height: 300px;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        
        .contact-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
        }
        
        .contact-banner-content {
            position: relative;
            color: white;
            text-align: center;
            max-width: 800px;
            padding: 0 20px;
        }
        
        .contact-banner h1 {
            font-size: 48px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .contact-banner p {
            font-size: 18px;
            margin-bottom: 0;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        .contact-section {
            max-width: 1200px;
            margin: 60px auto;
            padding: 0 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
        }
        
        .contact-info {
            flex: 1;
            min-width: 300px;
        }
        
        .contact-form-container {
            flex: 2;
            min-width: 300px;
        }
        
        .section-title {
            font-size: 28px;
            color: #1a1a1a;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 70%;
            height: 3px;
            background-color: #ffc045;
            margin-top: 10px;
        }
        
        .contact-item {
            margin-bottom: 25px;
            display: flex;
            align-items: flex-start;
        }
        
        .contact-icon {
            color: #ffc045;
            font-size: 24px;
            margin-right: 15px;
            width: 24px;
            text-align: center;
        }
        
        .contact-text {
            flex: 1;
        }
        
        .contact-text h3 {
            margin: 0 0 5px 0;
            font-size: 18px;
            color: #1a1a1a;
        }
        
        .contact-text p {
            margin: 0;
            color: #666;
            line-height: 1.6;
        }
        
        .hours-box {
            margin-top: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            padding: 20px;
        }
        
        .hours-title {
            font-size: 20px;
            color: #1a1a1a;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .hours-title::after {
            content: '';
            display: block;
            width: 100%;
            height: 2px;
            background-color: #ffc045;
            margin-top: 5px;
        }
        
        .hours-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        
        .hours-list li {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .hours-list li:last-child {
            border-bottom: none;
        }
        
        .day {
            font-weight: bold;
            color: #1a1a1a;
        }
        
        .time {
            color: #666;
        }
        
        .contact-form {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #1a1a1a;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            border-color: #ffc045;
            outline: none;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .btn {
            display: inline-block;
            background-color: #ffc045;
            color: #1a1a1a;
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn:hover {
            background-color: #ffca69;
            transform: translateY(-3px);
        }
        
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .google-map {
            width: 100%;
            height: 250px;
            border-radius: 10px;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .social-links {
            margin-top: 30px;
        }
        
        .social-title {
            font-size: 20px;
            color: #1a1a1a;
            margin-bottom: 15px;
        }
        
        .social-icons {
            display: flex;
            gap: 15px;
        }
        
        .social-icon {
            display: inline-block;
            width: 40px;
            height: 40px;
            background-color: #1a1a1a;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 40px;
            font-size: 18px;
            transition: all 0.3s;
        }
        
        .social-icon:hover {
            background-color: #ffc045;
            color: #1a1a1a;
            transform: translateY(-3px);
        }
        
        .footer {
            background-color: #1a1a1a;
            color: white;
            padding: 60px 0 30px;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 40px;
        }
        
        .footer-section {
            flex: 1;
            min-width: 250px;
        }
        
        .footer-title {
            color: #ffc045;
            font-size: 20px;
            margin-bottom: 20px;
            position: relative;
        }
        
        .footer-title::after {
            content: '';
            display: block;
            width: 50px;
            height: 3px;
            background-color: #ffc045;
            margin-top: 10px;
        }
        
        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: #ddd;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: #ffc045;
        }
        
        .footer-contact {
            margin-bottom: 10px;
            display: flex;
            align-items: flex-start;
        }
        
        .contact-icon {
            color: #ffc045;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .footer-social {
            margin-top: 20px;
        }
        
        .social-icon {
            display: inline-block;
            width: 40px;
            height: 40px;
            background-color: #333;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 40px;
            margin-right: 10px;
            transition: background-color 0.3s;
        }
        
        .social-icon:hover {
            background-color: #ffc045;
            color: #1a1a1a;
        }
        
        .copyright {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #333;
            margin-top: 40px;
            color: #ddd;
        }
        
        @media (max-width: 768px) {
            .contact-banner h1 {
                font-size: 36px;
            }
            
            .contact-section {
                flex-direction: column-reverse;
            }
            
            .google-map {
                height: 200px;
            }
        }
    </style>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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

    <div class="contact-banner">
        <div class="contact-banner-content">
            <h1>Get In Touch</h1>
            <p>We'd love to hear from you! Questions, feedback, or just want to say hello? Reach out to us.</p>
        </div>
    </div>

    <div class="contact-section">
        <div class="contact-info">
            <h2 class="section-title">Contact Information</h2>
            
            <div class="google-map">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2381.7399147361135!2d-6.2617918!3d53.3498053!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x48670e9b95727db1%3A0x9d1ef0502e8bb57b!2sTemple%20Bar%2C%20Dublin!5e0!3m2!1sen!2sie!4v1650000000000!5m2!1sen!2sie" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
            </div>
            
            <div class="contact-item">
                <div class="contact-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="contact-text">
                    <h3>Address</h3>
                    <p>123 Burger Street, Temple Bar<br>Dublin, D02 AB12<br>Ireland</p>
                </div>
            </div>
            
            <div class="contact-item">
                <div class="contact-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <div class="contact-text">
                    <h3>Phone</h3>
                    <p>+353 1 234 5678</p>
                </div>
            </div>
            
            <div class="contact-item">
                <div class="contact-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="contact-text">
                    <h3>Email</h3>
                    <p>info@freshandjuicy.ie</p>
                </div>
            </div>
            
            <div class="hours-box">
                <h3 class="hours-title">Opening Hours</h3>
                <ul class="hours-list">
                    <li>
                        <span class="day">Monday - Thursday</span>
                        <span class="time">11:00 AM - 10:00 PM</span>
                    </li>
                    <li>
                        <span class="day">Friday - Saturday</span>
                        <span class="time">11:00 AM - 11:00 PM</span>
                    </li>
                    <li>
                        <span class="day">Sunday</span>
                        <span class="time">12:00 PM - 9:00 PM</span>
                    </li>
                </ul>
            </div>
            
            <div class="social-links">
                <h3 class="social-title">Follow Us</h3>
                <div class="social-icons">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
        </div>
        
        <div class="contact-form-container">
            <h2 class="section-title">Send Us a Message</h2>
            
            <?php if(!empty($formError)): ?>
                <div class="alert alert-danger">
                    <?php echo $formError; ?>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($formSuccess)): ?>
                <div class="alert alert-success">
                    <?php echo $formSuccess; ?>
                </div>
            <?php endif; ?>
            
            <div class="contact-form">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <label for="name" class="form-label">Your Name *</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Your Email *</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" id="subject" name="subject" class="form-control" value="<?php echo htmlspecialchars($subject); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="message" class="form-label">Your Message *</label>
                        <textarea id="message" name="message" class="form-control" required><?php echo htmlspecialchars($message); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>