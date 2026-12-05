<?php
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if the user is an admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Process form submissions for updating menu items
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Update menu item
    if (isset($_POST['update_item'])) {
        $itemId = $_POST['item_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $categoryId = $_POST['category_id'];
        $special = isset($_POST['special']) ? 1 : 0;
        
        $updateQuery = "UPDATE menu_items SET name = ?, description = ?, price = ?, category_id = ?, special = ? WHERE item_id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("ssdiis", $name, $description, $price, $categoryId, $special, $itemId);
        
        if ($stmt->execute()) {
            $message = "Menu item updated successfully";
        } else {
            $message = "Error updating menu item: " . $conn->error;
        }
        
        $stmt->close();
    }
    
    // Delete menu item
    if (isset($_POST['delete_item'])) {
        $itemId = $_POST['item_id'];
        
        // First check if this item is in any carts
        $checkCartQuery = "SELECT COUNT(*) AS cart_count FROM cart WHERE item_id = ?";
        $stmt = $conn->prepare($checkCartQuery);
        $stmt->bind_param("i", $itemId);
        $stmt->execute();
        $cartResult = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($cartResult['cart_count'] > 0) {
            $message = "Cannot delete this item as it exists in customer carts";
        } else {
            // Delete the menu item
            $deleteQuery = "DELETE FROM menu_items WHERE item_id = ?";
            $stmt = $conn->prepare($deleteQuery);
            $stmt->bind_param("i", $itemId);
            
            if ($stmt->execute()) {
                $message = "Menu item deleted successfully";
            } else {
                $message = "Error deleting menu item: " . $conn->error;
            }
            
            $stmt->close();
        }
    }
    
    // Add new menu item
    if (isset($_POST['add_item'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $categoryId = $_POST['category_id'];
        $special = isset($_POST['special']) ? 1 : 0;
        
        $insertQuery = "INSERT INTO menu_items (name, description, price, category_id, special) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("ssdii", $name, $description, $price, $categoryId, $special);
        
        if ($stmt->execute()) {
            $message = "New menu item added successfully";
        } else {
            $message = "Error adding menu item: " . $conn->error;
        }
        
        $stmt->close();
    }
}

// Get all menu items
$menuQuery = "SELECT m.*, c.name as category_name FROM menu_items m 
              LEFT JOIN categories c ON m.category_id = c.category_id 
              ORDER BY m.category_id, m.name";
$menuResult = $conn->query($menuQuery);
$menuItems = [];

if ($menuResult && $menuResult->num_rows > 0) {
    while ($row = $menuResult->fetch_assoc()) {
        $menuItems[] = $row;
    }
}

// Get all categories for the dropdown
$categoryQuery = "SELECT * FROM categories ORDER BY name";
$categoryResult = $conn->query($categoryQuery);
$categories = [];

if ($categoryResult && $categoryResult->num_rows > 0) {
    while ($row = $categoryResult->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Get a count of all orders
$orderCountQuery = "SELECT COUNT(*) as total FROM orders";
$orderCountResult = $conn->query($orderCountQuery);
$orderCount = 0;

if ($orderCountResult && $orderCountResult->num_rows > 0) {
    $orderCount = $orderCountResult->fetch_assoc()['total'];
}

// Get a count of all users
$userCountQuery = "SELECT COUNT(*) as total FROM users";
$userCountResult = $conn->query($userCountQuery);
$userCount = 0;

if ($userCountResult && $userCountResult->num_rows > 0) {
    $userCount = $userCountResult->fetch_assoc()['total'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Fresh & Juicy</title>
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
        
        .admin-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .page-title {
            font-size: 32px;
            color: #1a1a1a;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .page-title i {
            margin-right: 15px;
            color: #ffc045;
        }
        
        .stats-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            flex: 1;
            min-width: 200px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #ffc045;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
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
        
        .admin-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .card-title {
            font-size: 20px;
            color: #1a1a1a;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 15px;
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
        
        .btn-small {
            padding: 5px 10px;
            font-size: 14px;
        }
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admin-table th {
            text-align: left;
            padding: 12px;
            background-color: #f0f0f0;
            color: #333;
        }
        
        .admin-table td {
            padding: 12px;
            border-top: 1px solid #eee;
        }
        
        .admin-table tr:hover {
            background-color: #f9f9f9;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-control {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .form-check-input {
            margin-right: 10px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            width: 80%;
            max-width: 600px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        
        .modal-title {
            font-size: 20px;
            margin: 0;
        }
        
        .close {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            border-top: 1px solid #eee;
            margin-top: 20px;
            padding-top: 15px;
        }
        
        .special-badge {
            display: inline-block;
            background-color: #ffc045;
            color: #1a1a1a;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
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
                    </a>
                    <a href="logout.php">Logout (<?php echo $_SESSION['username']; ?>)</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="admin-container">
        <h1 class="page-title">
            <i class="fas fa-user-shield"></i>
            Admin Dashboard
        </h1>
        
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($menuItems); ?></div>
                <div class="stat-label">Menu Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($categories); ?></div>
                <div class="stat-label">Categories</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $orderCount; ?></div>
                <div class="stat-label">Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $userCount; ?></div>
                <div class="stat-label">Users</div>
            </div>
        </div>
        
        <?php if(!empty($message)): ?>
            <div class="message <?php echo (strpos($message, 'Error') !== false) ? 'message-error' : 'message-success'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="admin-card">
            <div class="card-title">
                <span>Manage Menu Items</span>
                <button class="btn" onclick="showAddItemModal()"><i class="fas fa-plus"></i> Add New Item</button>
            </div>
            
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Category</th>
                        <th>Special</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($menuItems as $item): ?>
                        <tr>
                            <td><?php echo $item['item_id']; ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo substr(htmlspecialchars($item['description']), 0, 100) . (strlen($item['description']) > 100 ? '...' : ''); ?></td>
                            <td>€<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($item['category_name'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if($item['special']): ?>
                                    <span class="special-badge">Featured</span>
                                <?php endif; ?>
                            </td>
                            <td class="action-buttons">
                                <button class="btn btn-small" onclick="showEditItemModal(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-small btn-danger" onclick="confirmDelete(<?php echo $item['item_id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <?php if(count($menuItems) == 0): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">No menu items found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Item Modal -->
    <div id="addItemModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Add New Menu Item</h2>
                <span class="close" onclick="hideAddItemModal()">&times;</span>
            </div>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="form-group">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" class="form-control" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="price" class="form-label">Price (€)</label>
                    <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="category_id" class="form-label">Category</label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        <?php foreach($categories as $category): ?>
                            <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="special" name="special" class="form-check-input">
                    <label for="special" class="form-check-label">Featured on Homepage</label>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" style="background-color: #ccc;" onclick="hideAddItemModal()">Cancel</button>
                    <button type="submit" name="add_item" class="btn">Add Item</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Item Modal -->
    <div id="editItemModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit Menu Item</h2>
                <span class="close" onclick="hideEditItemModal()">&times;</span>
            </div>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <input type="hidden" id="edit_item_id" name="item_id">
                
                <div class="form-group">
                    <label for="edit_name" class="form-label">Name</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_description" class="form-label">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_price" class="form-label">Price (€)</label>
                    <input type="number" id="edit_price" name="price" class="form-control" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_category_id" class="form-label">Category</label>
                    <select id="edit_category_id" name="category_id" class="form-control" required>
                        <?php foreach($categories as $category): ?>
                            <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="edit_special" name="special" class="form-check-input">
                    <label for="edit_special" class="form-check-label">Featured on Homepage</label>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" style="background-color: #ccc;" onclick="hideEditItemModal()">Cancel</button>
                    <button type="submit" name="update_item" class="btn">Update Item</button>
                </div>
            </form>
        </div>
    </div>

    <div id="deleteModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2 class="modal-title">Confirm Delete</h2>
                <span class="close" onclick="hideDeleteModal()">&times;</span>
            </div>
            <p id="delete-message">Are you sure you want to delete this item?</p>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <input type="hidden" id="delete_item_id" name="item_id">
                
                <div class="modal-footer">
                    <button type="button" class="btn" style="background-color: #ccc;" onclick="hideDeleteModal()">Cancel</button>
                    <button type="submit" name="delete_item" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Add Item Modal
        function showAddItemModal() {
            document.getElementById('addItemModal').style.display = 'block';
        }
        
        function hideAddItemModal() {
            document.getElementById('addItemModal').style.display = 'none';
        }
        
        // Edit Item Modal
        function showEditItemModal(item) {
            document.getElementById('edit_item_id').value = item.item_id;
            document.getElementById('edit_name').value = item.name;
            document.getElementById('edit_description').value = item.description;
            document.getElementById('edit_price').value = item.price;
            document.getElementById('edit_category_id').value = item.category_id;
            document.getElementById('edit_special').checked = item.special == 1;
            
            document.getElementById('editItemModal').style.display = 'block';
        }
        
        function hideEditItemModal() {
            document.getElementById('editItemModal').style.display = 'none';
        }
        
        // Delete Confirmation Modal
        function confirmDelete(itemId, itemName) {
            document.getElementById('delete_item_id').value = itemId;
            document.getElementById('delete-message').innerText = `Are you sure you want to delete "${itemName}"?`;
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function hideDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modals when clicking outside of them
        window.onclick = function(event) {
            if (event.target == document.getElementById('addItemModal')) {
                hideAddItemModal();
            }
            if (event.target == document.getElementById('editItemModal')) {
                hideEditItemModal();
            }
            if (event.target == document.getElementById('deleteModal')) {
                hideDeleteModal();
            }
        }
    </script>
</body>
</html>