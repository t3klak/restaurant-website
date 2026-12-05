<?php
require_once 'db.php';

// Process Add to Cart
$addedToCart = false;
$cartError = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        // Redirect to login if not logged in
        header("Location: login.php");
        exit();
    }
    
    $itemId = $_POST['item_id'];
    $quantity = $_POST['quantity'];
    $userId = $_SESSION['user_id'];
    
    // Check if item already in cart
    $checkCart = "SELECT * FROM cart WHERE user_id = ? AND item_id = ?";
    $stmt = $conn->prepare($checkCart);
    $stmt->bind_param("ii", $userId, $itemId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update quantity if item already in cart
        $updateCart = "UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND item_id = ?";
        $stmt = $conn->prepare($updateCart);
        $stmt->bind_param("iii", $quantity, $userId, $itemId);
        
        if ($stmt->execute()) {
            $addedToCart = true;
        } else {
            $cartError = "Failed to update cart: " . $conn->error;
        }
    } else {
        // Add new item to cart
        $addToCart = "INSERT INTO cart (user_id, item_id, quantity) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($addToCart);
        $stmt->bind_param("iii", $userId, $itemId, $quantity);
        
        if ($stmt->execute()) {
            $addedToCart = true;
        } else {
            $cartError = "Failed to add to cart: " . $conn->error;
        }
    }
    
    $stmt->close();
}

// Query to get all menu categories
$categoryQuery = "SELECT * FROM categories ORDER BY name";
$categoryResult = $conn->query($categoryQuery);

// Store categories in an array
$categories = [];
if ($categoryResult && $categoryResult->num_rows > 0) {
    while($row = $categoryResult->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Query to get menu items
$menuItemQuery = "SELECT * FROM menu_items ORDER BY category_id, name";
$menuItemResult = $conn->query($menuItemQuery);

// Store menu items in an array
$menuItems = [];
if ($menuItemResult && $menuItemResult->num_rows > 0) {
    while($row = $menuItemResult->fetch_assoc()) {
        $menuItems[] = $row;
    }
}

// Group menu items by category for easier display
$menuByCategory = [];
foreach ($menuItems as $item) {
    $categoryId = $item['category_id'];
    if (!isset($menuByCategory[$categoryId])) {
        $menuByCategory[$categoryId] = [];
    }
    $menuByCategory[$categoryId][] = $item;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Fresh & Juicy Premium Burgers</title>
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
        
        .menu-banner {
            background-image: url('https://dynamic-media-cdn.tripadvisor.com/media/photo-o/17/ee/3f/26/burgers-cocktails-terrace.jpg?w=900&h=500&s=1');
            background-size: cover;
            background-position: center;
            height: 300px;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        
        .menu-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
        }
        
        .menu-banner-content {
            position: relative;
            color: white;
            text-align: center;
            max-width: 800px;
            padding: 0 20px;
        }
        
        .menu-banner h1 {
            font-size: 48px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .menu-banner p {
            font-size: 18px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background-color: #4CAF50;
            color: white;
            border-radius: 4px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
        }
        
        .menu-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 20px;
        }
        
        
        .menu-category {
            margin-bottom: 60px;
        }
        
        .category-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .category-title {
            color: #1a1a1a;
            font-size: 36px;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        
        .category-description {
            color: #666;
            max-width: 800px;
            margin: 0 auto;
            font-size: 16px;
            line-height: 1.6;
        }
        
        .menu-items {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }
        
        .menu-item {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .menu-item:hover {
            transform: translateY(-5px);
        }
        
        .menu-item-image {
            height: 220px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .menu-item-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: #ffc045;
            color: #1a1a1a;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
        }
        
        .menu-item-content {
            padding: 20px;
        }
        
        .menu-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .menu-item-title {
            font-size: 20px;
            margin: 0;
            color: #1a1a1a;
        }
        
        .menu-item-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 18px;
        }
        
        .menu-item-description {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        
        .add-to-cart-form {
            display: flex;
            align-items: center;
            margin-top: 15px;
            gap: 10px;
        }
        
        .quantity-input {
            width: 60px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-align: center;
        }
        
        .add-to-cart-btn {
            background-color: #ffc045;
            color: #1a1a1a;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            flex-grow: 1;
            transition: background-color 0.3s;
        }
        
        .add-to-cart-btn:hover {
            background-color: #ffca69;
        }
        
        .section-title {
            text-align: center;
            font-size: 36px;
            margin-bottom: 15px;
            color: #1a1a1a;
        }
        
        .section-subtitle {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 30px;
            color: #666;
        }
        
        .section-title-underline {
            display: block;
            width: 80px;
            height: 4px;
            background-color: #ffc045;
            margin: 0 auto 40px;
        }
        
        .cart-icon {
            position: relative;
            margin-left: 15px;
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
        
        .copyright {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #333;
            margin-top: 40px;
            color: #ddd;
        }
        
        @media (max-width: 768px) {
            .menu-banner h1 {
                font-size: 36px;
            }
            
            .menu-items {
                grid-template-columns: 1fr;
            }
            
            .category-title {
                font-size: 28px;
            }
        }
    </style>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div id="notification" class="notification">Item added to cart!</div>
    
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

    <div class="menu-banner">
        <div class="menu-banner-content">
            <h1>Our Menu</h1>
            <p>Handcrafted premium burgers made with 100% Irish beef and fresh local ingredients</p>
        </div>
    </div>

        <?php if(count($categories) > 0): ?>
            <?php foreach($categories as $category): ?>
                <div class="menu-category" id="category-<?php echo $category['category_id']; ?>">
                    <div class="category-header">
                        <h2 class="category-title"><?php echo htmlspecialchars($category['name']); ?></h2>
                        <?php if(!empty($category['description'])): ?>
                            <p class="category-description"><?php echo htmlspecialchars($category['description']); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="menu-items">
                        <?php 
                        if(isset($menuByCategory[$category['category_id']])):
                            foreach($menuByCategory[$category['category_id']] as $item): 
                        ?>
                            <div class="menu-item">
                                <div class="menu-item-image" style="background-image: url('<?php echo !empty($item['image_path']) ? $item['image_path'] : 'https://source.unsplash.com/500x300/?burger,' . urlencode($item['name']); ?>')">
                                    <?php if($item['special']): ?>
                                        <div class="menu-item-badge">Chef's Special</div>
                                    <?php endif; ?>
                                </div>
                                <div class="menu-item-content">
                                    <div class="menu-item-header">
                                        <h3 class="menu-item-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                                        <span class="menu-item-price">€<?php echo number_format($item['price'], 2); ?></span>
                                    </div>
                                    <p class="menu-item-description"><?php echo htmlspecialchars($item['description']); ?></p>
                                    
                                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="add-to-cart-form">
                                        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                        <input type="number" name="quantity" class="quantity-input" value="1" min="1" max="10">
                                        <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php 
                            endforeach;
                        else:
                        ?>
                            <p>No items available in this category.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <h2 class="section-title">Signature Burgers</h2>
            <p class="section-subtitle">All our burgers are made with 100% Irish beef from grass-fed cattle and served on freshly baked brioche buns</p>
            <span class="section-title-underline"></span>
            
            <div class="menu-items">
                <div class="menu-item">
                    <div class="menu-item-image" style="background-image: url('https://source.unsplash.com/500x300/?cheeseburger')">
                        <div class="menu-item-badge">Best Seller</div>
                    </div>
                    <div class="menu-item-content">
                        <div class="menu-item-header">
                            <h3 class="menu-item-title">The Classic Cheese</h3>
                            <span class="menu-item-price">€12.99</span>
                        </div>
                        <p class="menu-item-description">100% Irish beef patty, melted cheddar cheese, fresh lettuce, tomato, and our signature sauce on a toasted brioche bun.</p>
                        <div class="menu-item-ingredients">
                            <span class="ingredients-tag"><i class="fas fa-check"></i> 100% Irish Beef</span>
                            <span class="ingredients-tag"><i class="fas fa-leaf"></i> Local Produce</span>
                        </div>
                        
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="add-to-cart-form">
                            <input type="hidden" name="item_id" value="1">
                            <input type="number" name="quantity" class="quantity-input" value="1" min="1" max="10">
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Function to filter menu items by category
        function filterCategory(categoryId) {
            // Get all category sections
            const categories = document.querySelectorAll('.menu-category');
            
            // Update active button styling
            const buttons = document.querySelectorAll('.filter-button');
            buttons.forEach(button => button.classList.remove('active'));
            event.target.classList.add('active');
            
            // Show all categories if 'all' is selected
            if (categoryId === 'all') {
                categories.forEach(category => {
                    category.style.display = 'block';
                });
                return;
            }
            
            // Otherwise, show only the selected category
            categories.forEach(category => {
                if (category.id === `category-${categoryId}`) {
                    category.style.display = 'block';
                } else {
                    category.style.display = 'none';
                }
            });
        }
        
        // Show notification when item is added to cart
        <?php if($addedToCart): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const notification = document.getElementById('notification');
            notification.style.display = 'block';
            
            setTimeout(function() {
                notification.style.display = 'none';
            }, 3000);
        });
        <?php endif; ?>
    </script>
</body>
</html>