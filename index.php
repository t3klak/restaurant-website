<?php
require_once 'db.php';

// Query to get special menu items for homepage
$sql = "SELECT * FROM menu_items WHERE special = 1 LIMIT 3";
$result = $conn->query($sql);

// Store special items in an array
$specialItems = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $specialItems[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fresh & Juicy - Premium Burger Restaurant</title>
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
        
        .hero {
            background-image: url('https://c4.wallpaperflare.com/wallpaper/282/155/599/burger-wallpaper-preview.jpg');
            background-size: cover;
            background-position: center;
            height: 600px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            position: relative;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .hero-content {
            position: relative;
            color: white;
            max-width: 800px;
            padding: 0 20px;
        }
        
        .hero h1 {
            font-size: 54px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .hero-highlight {
            color: #ffc045;
        }
        
        .hero p {
            font-size: 20px;
            margin-bottom: 30px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        }
        
        .btn {
            display: inline-block;
            background-color: #ffc045;
            color: #1a1a1a;
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            font-size: 18px;
            transition: background-color 0.3s, transform 0.3s;
        }
        
        .btn:hover {
            background-color: #ffca69;
            transform: translateY(-3px);
        }
        
        .section {
            max-width: 1200px;
            margin: 80px auto;
            padding: 0 20px;
        }
        
        .section-title {
            text-align: center;
            font-size: 36px;
            margin-bottom: 20px;
            color: #1a1a1a;
        }
        
        .section-subtitle {
            text-align: center;
            color: #666;
            font-size: 18px;
            margin-bottom: 40px;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        
        .featured-burgers {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 30px;
        }
        
        .burger-card {
            flex: 1;
            min-width: 300px;
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        
        .burger-card:hover {
            transform: translateY(-10px);
        }
        
        .burger-image {
            height: 240px;
            background-position: center;
            background-size: cover;
            position: relative;
        }
        
        .burger-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: #ffc045;
            color: #1a1a1a;
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .burger-content {
            padding: 25px;
        }
        
        .burger-title {
            font-size: 22px;
            margin-top: 0;
            margin-bottom: 10px;
            color: #1a1a1a;
        }
        
        .burger-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 15px;
        }
        
        .burger-description {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .burger-btn {
            display: inline-block;
            background-color: #1a1a1a;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        
        .burger-btn:hover {
            background-color: #ffc045;
            color: #1a1a1a;
        }
        
        .about-section {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 40px;
            background-color: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .about-image {
            flex: 1;
            min-width: 300px;
            height: 400px;
            background-image: url('https://img.freepik.com/premium-photo/display-burgers-food-truck_976492-62384.jpg');
            background-size: cover;
            background-position: center;
            border-radius: 8px;
        }
        
        .about-content {
            flex: 1;
            min-width: 300px;
        }
        
        .about-title {
            font-size: 28px;
            color: #1a1a1a;
            margin-bottom: 20px;
        }
        
        .about-text {
            line-height: 1.8;
            color: #666;
            margin-bottom: 25px;
        }
        
        .features {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 30px;
            margin-top: 50px;
        }
        
        .feature {
            flex: 1;
            min-width: 250px;
            text-align: center;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .feature-icon {
            font-size: 40px;
            color: #ffc045;
            margin-bottom: 20px;
        }
        
        .feature-title {
            font-size: 20px;
            color: #1a1a1a;
            margin-bottom: 15px;
        }
        
        .feature-description {
            color: #666;
            line-height: 1.6;
        }
        
       
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 36px;
            }
            
            .hero p {
                font-size: 16px;
            }
            
            .section-title {
                font-size: 28px;
            }
            
            .featured-burgers {
                justify-content: center;
            }
        }
    </style>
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

    <div class="hero">
        <div class="hero-content">
            <h1>Premium <span class="hero-highlight">Irish Burgers</span> Made With Passion</h1>
            <p>Handcrafted burgers using 100% Irish beef and locally sourced ingredients for an unforgettable taste experience</p>
            <a href="menu.php" class="btn">View Our Menu</a>
        </div>
    </div>

    <div class="section">
        <h2 class="section-title">Featured Burgers</h2>
        <p class="section-subtitle">Discover our chef's special creations made with premium Irish beef and fresh local ingredients</p>
        <span class="section-title-underline"></span>
        
        <div class="featured-burgers">
    <?php if(count($specialItems) > 0): ?>

        <?php 
        $burgerImages = [
            'The Classic Cheese' => 'https://images.squarespace-cdn.com/content/v1/57cf0e675016e1baecb025cc/1712050459943-F9LQ6J0SFQCRTMHR07V3/Hikaru+Funnell+Photography+-+Food+Photography+-+Cheeseburger+-+02-04-24+-+3.jpg?format=1000w',
            'Irish Smash' => 'https://schweidandsons.com/wp-content/uploads/2023/07/ABC_S_S_05-TripleSmashBurger-15low.jpg',
            'The Green Giant' => 'https://images.squarespace-cdn.com/content/v1/57cf0e675016e1baecb025cc/1712050459943-F9LQ6J0SFQCRTMHR07V3/Hikaru+Funnell+Photography+-+Food+Photography+-+Cheeseburger+-+02-04-24+-+3.jpg?format=1000w',
        ];
        ?>

        <?php foreach($specialItems as $item): ?>
            <div class="burger-card">
                <div class="burger-image" 
                    style="background-image: url('<?php 
                        echo isset($burgerImages[$item['name']]) 
                        ? $burgerImages[$item['name']] 
                        : 'https://source.unsplash.com/500x300/?burger';
                    ?>')">
                    <div class="burger-badge">Chef's Special</div>
                </div>
                <div class="burger-content">
                    <h3 class="burger-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                    <p class="burger-price">€<?php echo number_format($item['price'], 2); ?></p>
                    <p class="burger-description"><?php echo htmlspecialchars($item['description']); ?></p>
                    <a href="menu.php" class="burger-btn">View Details</a>
                </div>
            </div>
        <?php endforeach; ?>

    <?php else: ?>
    <?php endif; ?>
</div>



    <div class="section">
        <div class="about-section">
            <div class="about-image"></div>
            <div class="about-content">
                <h2 class="about-title">Our Story</h2>
                <p class="about-text">Founded in 2018, Fresh & Juicy was born from a passion for creating the perfect burger using only the finest Irish ingredients. Our beef is sourced exclusively from grass-fed cattle raised on Irish family farms, ensuring exceptional quality and flavor in every bite.</p>
                <p class="about-text">We partner with local farmers and producers to source the freshest vegetables, artisan cheeses, and handcrafted buns. Everything is prepared fresh daily in our kitchen, from our signature sauces to hand-cut chips.</p>
                <p class="about-text">At Fresh & Juicy, we believe that a great burger is a work of art - simple in concept but extraordinary in execution. Come taste the difference that premium ingredients and passionate craftsmanship make.</p>
                <a href="menu.php" class="burger-btn">View Our Menu</a>
            </div>
        </div>
    </div>

    <div class="section">
        <h2 class="section-title">Why Choose Fresh & Juicy?</h2>
        <span class="section-title-underline"></span>
        
        <div class="features">
            <div class="feature">
                <h3 class="feature-title">100% Irish Beef</h3>
                <p class="feature-description">Our beef comes exclusively from grass-fed cattle raised on Irish family farms, delivering superior flavor and quality.</p>
            </div>
            <div class="feature">
                <h3 class="feature-title">Fresh Local Ingredients</h3>
                <p class="feature-description">We partner with local growers to source the freshest vegetables, ensuring peak flavor and supporting our community.</p>
            </div>
            <div class="feature">
                <h3 class="feature-title">Handcrafted Daily</h3>
                <p class="feature-description">Every patty is shaped by hand, every sauce made from scratch, and every order prepared with care just for you.</p>
            </div>
        </div>
    </div>
</body>
</html>