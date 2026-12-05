<?php
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$message = "";

// Handle cart actions (update quantity, remove item, and checkout)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Update cart item quantity
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $cartId => $quantity) {
            if ($quantity > 0 && $quantity <= 10) {
                $updateQuery = "UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?";
                $stmt = $conn->prepare($updateQuery);
                $stmt->bind_param("iii", $quantity, $cartId, $userId);
                $stmt->execute();
                $stmt->close();
            }
        }
        $message = "Cart updated successfully";
    }
    
    // Remove item from cart
    if (isset($_POST['remove_item'])) {
        $cartId = $_POST['cart_id'];
        
        $removeQuery = "DELETE FROM cart WHERE cart_id = ? AND user_id = ?";
        $stmt = $conn->prepare($removeQuery);
        $stmt->bind_param("ii", $cartId, $userId);
        
        if ($stmt->execute()) {
            $message = "Item removed from cart";
        } else {
            $message = "Error removing item: " . $conn->error;
        }
        
        $stmt->close();
    }
    
    // Process checkout
    if (isset($_POST['checkout'])) {
        // First, check if cart has items
        $cartCheckQuery = "SELECT COUNT(*) as count FROM cart WHERE user_id = ?";
        $stmt = $conn->prepare($cartCheckQuery);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $cartResult = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($cartResult['count'] > 0) {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Calculate total amount from cart
                $totalQuery = "SELECT SUM(c.quantity * m.price) as total 
                              FROM cart c 
                              JOIN menu_items m ON c.item_id = m.item_id 
                              WHERE c.user_id = ?";
                $stmt = $conn->prepare($totalQuery);
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $totalResult = $stmt->get_result()->fetch_assoc();
                $totalAmount = $totalResult['total'];
                $stmt->close();
                
                // Create order record
                $createOrderQuery = "INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')";
                $stmt = $conn->prepare($createOrderQuery);
                $stmt->bind_param("id", $userId, $totalAmount);
                $stmt->execute();
                $orderId = $conn->insert_id;
                $stmt->close();
                
                // Get cart items
                $cartItemsQuery = "SELECT c.*, m.price FROM cart c 
                                  JOIN menu_items m ON c.item_id = m.item_id 
                                  WHERE c.user_id = ?";
                $stmt = $conn->prepare($cartItemsQuery);
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $cartItems = $stmt->get_result();
                $stmt->close();
                
                // Insert order items
                $insertOrderItemQuery = "INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($insertOrderItemQuery);
                
                while ($item = $cartItems->fetch_assoc()) {
                    $stmt->bind_param("iiid", $orderId, $item['item_id'], $item['quantity'], $item['price']);
                    $stmt->execute();
                }
                $stmt->close();
                
                // Clear the cart
                $clearCartQuery = "DELETE FROM cart WHERE user_id = ?";
                $stmt = $conn->prepare($clearCartQuery);
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $stmt->close();
                
                // Commit transaction
                $conn->commit();
                
                // Set a session variable for success message
                $_SESSION['order_success'] = true;
                $_SESSION['order_id'] = $orderId;
                
                // Redirect to home page
                header("Location: index.php");
                exit();
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $message = "Checkout failed: " . $e->getMessage();
            }
        } else {
            $message = "Your cart is empty";
        }
    }
}

// Get cart items with product details
$cartQuery = "SELECT c.*, m.name, m.description, m.price, m.image_path, cat.name as category_name 
              FROM cart c 
              JOIN menu_items m ON c.item_id = m.item_id 
              LEFT JOIN categories cat ON m.category_id = cat.category_id
              WHERE c.user_id = ?
              ORDER BY c.date_added DESC";
$stmt = $conn->prepare($cartQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$cartResult = $stmt->get_result();
$cartItems = [];

// Calculate totalss
$subtotal = 0;
$totalItems = 0;

if ($cartResult && $cartResult->num_rows > 0) {
    while ($row = $cartResult->fetch_assoc()) {
        $cartItems[] = $row;
        $subtotal += $row['price'] * $row['quantity'];
        $totalItems += $row['quantity'];
    }
}

$stmt->close();

// Set tax and delivery fee
$taxRate = 0.13; // 13% tax
$tax = $subtotal * $taxRate;
$deliveryFee = 2.99;
$totalAmount = $subtotal + $tax + $deliveryFee;

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Fresh & Juicy</title>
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
            position: relative;
        }
        
        .nav a:hover {
            background-color: #ffc045;
            color: #1a1a1a;
        }

        .cart-count {
            background-color: #ffc045;
            color: #1a1a1a;
            border-radius: 50%;
            padding: 0 6px;
            font-size: 12px;
            position: absolute;
            top: 0;
            right: 0;
            font-weight: bold;
        }
        
        .cart-container {
            max-width: 1000px;
            margin: 50px auto;
            padding: 0 20px;
        }
        
        .cart-title {
            font-size: 32px;
            color: #1a1a1a;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
        }
        
        .cart-title i {
            margin-right: 15px;
            color: #ffc045;
        }
        
        .message {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .message-success {
            background-color: #d4edda;
            color: #155724;
        }
        
        .message-error {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .cart-empty {
            text-align: center;
            padding: 40px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .cart-empty i {
            font-size: 60px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .cart-empty h3 {
            font-size: 24px;
            margin-bottom: 15px;
            color: #555;
        }
        
        .cart-empty p {
            color: #777;
            margin-bottom: 25px;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #ffc045;
            color: #1a1a1a;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #ffca69;
        }
        
        .cart-content {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
        }
        
        .cart-items {
            flex: 3;
            min-width: 320px;
        }
        
        .cart-summary {
            flex: 1;
            min-width: 320px;
        }
        
        .cart-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .cart-card-title {
            font-size: 20px;
            color: #1a1a1a;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .cart-item {
            display: flex;
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-image {
            width: 80px;
            height: 80px;
            background-size: cover;
            background-position: center;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-title {
            font-weight: bold;
            font-size: 18px;
            margin: 0 0 5px;
            color: #1a1a1a;
        }
        
        .cart-item-category {
            color: #777;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .cart-item-price {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .cart-item-actions {
            display: flex;
            align-items: center;
            margin-top: 10px;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            margin-right: 15px;
        }
        
        .quantity-btn {
            background-color: #f0f0f0;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .quantity-input {
            width: 40px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 0 5px;
            padding: 5px;
        }
        
        .remove-btn {
            background-color: transparent;
            border: none;
            color: #777;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .remove-btn:hover {
            color: #e74c3c;
        }
        
        .cart-subtotal {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #eee;
        }
        
        .cart-subtotal:last-of-type {
            border-bottom: 2px solid #ddd;
            margin-bottom: 10px;
        }
        
        .cart-total {
            display: flex;
            justify-content: space-between;
            font-size: 18px;
            font-weight: bold;
            color: #1a1a1a;
            padding: 15px 0;
        }
        
        .checkout-btn {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            text-align: center;
            margin-top: 15px;
        }
        
        .continue-shopping {
            display: inline-block;
            margin-top: 15px;
            color: #555;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .continue-shopping:hover {
            color: #ffc045;
        }
        
        .continue-shopping i {
            margin-right: 5px;
        }
        
        @media (max-width: 768px) {
            .cart-item {
                flex-direction: column;
            }
            
            .cart-item-image {
                width: 100%;
                height: 160px;
                margin-right: 0;
                margin-bottom: 15px;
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
                        <span class="cart-count"><?php echo $totalItems; ?></span>
                    </a>
                    <a href="logout.php">Logout (<?php echo $_SESSION['username']; ?>)</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="cart-container">
        <h1 class="cart-title">
            <i class="fas fa-shopping-cart"></i>
            Your Shopping Cart
        </h1>
        
        <?php if(!empty($message)): ?>
            <div class="message <?php echo (strpos($message, 'Error') !== false || strpos($message, 'failed') !== false) ? 'message-error' : 'message-success'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if(count($cartItems) == 0): ?>
            <div class="cart-empty">
                <i class="fas fa-shopping-basket"></i>
                <h3>Your cart is empty</h3>
                <p>Looks like you haven't added any items to your cart yet.</p>
                <a href="menu.php" class="btn">Browse Our Menu</a>
            </div>
        <?php else: ?>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="cart-content">
                    <div class="cart-items">
                        <div class="cart-card">
                            <h3 class="cart-card-title">Cart Items (<?php echo $totalItems; ?>)</h3>
                            
                            <?php foreach($cartItems as $item): ?>
                                <div class="cart-item">
                                    <div class="cart-item-image" style="background-image: url('<?php echo !empty($item['image_path']) ? $item['image_path'] : 'https://source.unsplash.com/160x160/?burger,' . urlencode($item['name']); ?>')"></div>
                                    <div class="cart-item-details">
                                        <h4 class="cart-item-title"><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <div class="cart-item-category"><?php echo htmlspecialchars($item['category_name'] ?? 'Burger'); ?></div>
                                        <div class="cart-item-price">€<?php echo number_format($item['price'], 2); ?> each</div>
                                        
                                        <div class="cart-item-actions">
                                            <div class="quantity-control">
                                                <button type="button" class="quantity-btn" onclick="decrementQuantity(<?php echo $item['cart_id']; ?>)">-</button>
                                                <input type="number" name="quantity[<?php echo $item['cart_id']; ?>]" id="quantity-<?php echo $item['cart_id']; ?>" class="quantity-input" value="<?php echo $item['quantity']; ?>" min="1" max="10" onchange="updateSubtotal()">
                                                <button type="button" class="quantity-btn" onclick="incrementQuantity(<?php echo $item['cart_id']; ?>)">+</button>
                                            </div>
                                            
                                            <button type="submit" name="remove_item" class="remove-btn" onclick="document.getElementById('cart_id').value = <?php echo $item['cart_id']; ?>">
                                                <i class="fas fa-trash"></i> Remove
                                            </button>
                                            <input type="hidden" id="cart_id" name="cart_id" value="">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button type="submit" name="update_cart" class="btn">Update Cart</button>
                        <a href="menu.php" class="continue-shopping">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                    </div>
                    
                    <div class="cart-summary">
                        <div class="cart-card">
                            <h3 class="cart-card-title">Order Summary</h3>
                            
                            <div class="cart-subtotal">
                                <span>Subtotal (<?php echo $totalItems; ?> items)</span>
                                <span id="subtotal">€<?php echo number_format($subtotal, 2); ?></span>
                            </div>
                            
                            <div class="cart-subtotal">
                                <span>Tax (13%)</span>
                                <span id="tax">€<?php echo number_format($tax, 2); ?></span>
                            </div>
                            
                            <div class="cart-subtotal">
                                <span>Delivery Fee</span>
                                <span>€<?php echo number_format($deliveryFee, 2); ?></span>
                            </div>
                            
                            <div class="cart-total">
                                <span>Total</span>
                                <span id="total">€<?php echo number_format($totalAmount, 2); ?></span>
                            </div>
                            
                            <button type="submit" name="checkout" class="btn checkout-btn">
                                <i class="fas fa-check-circle"></i> Place Order
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        function incrementQuantity(cartId) {
            const input = document.getElementById('quantity-' + cartId);
            const currentValue = parseInt(input.value);
            if (currentValue < 10) {
                input.value = currentValue + 1;
                updateSubtotal();
            }
        }
        
        function decrementQuantity(cartId) {
            const input = document.getElementById('quantity-' + cartId);
            const currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
                updateSubtotal();
            }
        }
        
        function updateSubtotal() {
            const updateBtn = document.querySelector('button[name="update_cart"]');
            updateBtn.style.backgroundColor = '#e74c3c';
            updateBtn.style.color = 'white';
            updateBtn.innerHTML = 'Update Cart to See New Totals';
        }
    </script>
</body>
</html>