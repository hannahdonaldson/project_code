<?php
// This page displays all library items.
// Members can add items to their cart. Admins/Employees can edit/delete items.

// Define allowed roles for this page
$page_roles = array('admin', 'employee', 'member');

require_once '../auth_includes/checksession.php';
require_once '../auth_includes/db_login.php';

$items = [];
$js_code_to_execute = '';

// --- Sorting Logic ---
$sort_by = $_GET['sort_by'] ?? 'title'; // Default sort by title
$sort_order = $_GET['sort_order'] ?? 'ASC'; // Default sort ascending

// Validate sort_by to prevent SQL injection
$allowed_sort_columns = ['title', 'author', 'type', 'genre', 'available_copies'];
if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'title'; // Fallback to default if invalid
}

// Validate sort_order
if (!in_array(strtoupper($sort_order), ['ASC', 'DESC'])) {
    $sort_order = 'ASC'; // Fallback to default if invalid
}

// Fetch all items and calculate available copies
$query = "SELECT i.item_id, i.title, i.author, i.type, i.genre,
                 COUNT(c.copy_id) AS total_copies,
                 SUM(CASE WHEN c.checkout_status = FALSE THEN 1 ELSE 0 END) AS available_copies
          FROM items i
          LEFT JOIN copy c ON i.item_id = c.item_id
          GROUP BY i.item_id, i.title, i.author, i.type, i.genre";

// Append sorting to the query
$query .= " ORDER BY " . $sort_by . " " . $sort_order;


$result = $conn->query($query);

if(!$result) {
    $js_code_to_execute = "showCustomAlert('Database error fetching items: " . htmlspecialchars($conn->error) . "');";
} else {
    if($result->num_rows > 0){
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
    }
}

// Close connection
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Library Items</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- IMPORTANT: Ensure no <style> blocks or inline styles remain here -->
</head>
<body>
    <?php
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php';
    ?>

    <main class="content-container">
        <h2>Library Items</h2>
        <p>Browse our collection of books, movies, and more!</p>

        <!-- Button group for Add Item and Sort. THIS MUST BE OUTSIDE THE ITEM-GRID. -->
        <div class="button-group">
            <?php if ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'employee'): ?>
                <a href="addItem.php" class="add-item-btn">Add New Item & Copies</a>
            <?php endif; ?>

            <!-- Sort By Dropdown -->
            <div class="sort-controls">
                <label for="sort_by" class="sr-only">Sort By:</label>
                <select id="sort_by" class="form-control" onchange="applySort()">
                    <option value="title" <?php echo ($sort_by === 'title' ? 'selected' : ''); ?>>Title</option>
                    <option value="author" <?php echo ($sort_by === 'author' ? 'selected' : ''); ?>>Author</option>
                    <option value="type" <?php echo ($sort_by === 'type' ? 'selected' : ''); ?>>Type</option>
                    <option value="genre" <?php echo ($sort_by === 'genre' ? 'selected' : ''); ?>>Genre</option>
                    <option value="available_copies" <?php echo ($sort_by === 'available_copies' ? 'selected' : ''); ?>>Available Copies</option>
                </select>

                <label for="sort_order" class="sr-only">Order:</label>
                <select id="sort_order" class="form-control" onchange="applySort()">
                    <option value="ASC" <?php echo ($sort_order === 'ASC' ? 'selected' : ''); ?>>Ascending</option>
                    <option value="DESC" <?php echo ($sort_order === 'DESC' ? 'selected' : ''); ?>>Descending</option>
                </select>
            </div>
        </div>

        <?php if (empty($items)): ?>
            <p>No items found in the library.</p>
        <?php else: ?>
            <!-- THIS IS THE CRITICAL GRID CONTAINER. ONLY .item-card DIVS SHOULD BE DIRECT CHILDREN. -->
            <div class="item-grid">
                <?php foreach ($items as $item): ?>
                    <div class="item-card">
                        <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                        <p><strong>Author:</strong> <?php echo htmlspecialchars($item['author']); ?></p>
                        <p><strong>Type:</strong> <?php echo htmlspecialchars(ucfirst($item['type'])); ?></p>
                        <p><strong>Genre:</strong> <?php echo htmlspecialchars($item['genre']); ?></p>
                        <p><strong>Total Copies:</strong> <?php echo htmlspecialchars($item['total_copies']); ?></p>
                        <p class="available-copies">Available: <?php echo htmlspecialchars($item['available_copies']); ?></p>
                        <div class="actions">
                            <?php if ($item['available_copies'] > 0 && $_SESSION['user_type'] === 'member'): ?>
                                <button class="action-btn" onclick="addToCart(<?php echo htmlspecialchars($item['item_id']); ?>)">Add to Cart</button>
                            <?php elseif ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'employee'): ?>
                                <a href='updateItem.php?item_id=<?php echo htmlspecialchars($item['item_id']); ?>' class="action-btn">Edit</a>
                                <button class="delete-btn" onclick="showCustomConfirm('Are you sure you want to delete this item?', function() { deleteItem(<?php echo htmlspecialchars($item['item_id']); ?>); })">Delete</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Public Library System. All rights reserved.</p>
    </footer>

    <!-- Custom Alert/Confirm Modals (These are consistent across all pages) -->
    <div id="custom-alert-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 400px; border-radius: 8px; text-align: center;">
            <p id="custom-alert-message"></p>
            <button id="custom-alert-ok-button" style="background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">OK</button>
        </div>
    </div>

    <div id="custom-confirm-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 400px; border-radius: 8px; text-align: center;">
            <p id="custom-confirm-message"></p>
            <button onclick="handleCustomConfirm(true)" style="background-color: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin-right: 10px;">Yes</button>
            <button onclick="handleCustomConfirm(false)" style="background-color: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">No</button>
        </div>
    </div>

    <script>
        let customAlertCallback = null;
        let confirmCallback = null;

        function showCustomAlert(message, callback = null) {
            document.getElementById('custom-alert-message').innerText = message;
            document.getElementById('custom-alert-modal').style.display = 'block';
            customAlertCallback = callback;

            document.getElementById('custom-alert-ok-button').onclick = function() {
                hideCustomAlert();
                if (customAlertCallback && typeof customAlertCallback === 'function') {
                    callback();
                } else if (typeof callback === 'string') {
                    window.location.href = callback;
                }
            };
        }

        function hideCustomAlert() {
            document.getElementById('custom-alert-modal').style.display = 'none';
            customAlertCallback = null;
        }

        function showCustomConfirm(message, callback) {
            document.getElementById('custom-confirm-message').innerText = message;
            confirmCallback = callback;
            document.getElementById('custom-confirm-modal').style.display = 'block';
        }

        function handleCustomConfirm(response) {
            document.getElementById('custom-confirm-modal').style.display = 'none';
            if (confirmCallback && response) {
                confirmCallback();
            }
            confirmCallback = null; // Reset callback
        }

        // JavaScript function to add item to cart
        function addToCart(itemId) {
            fetch('../cart/addToCart.php', { // Corrected path
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'item_id=' + itemId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message);
                } else {
                    showCustomAlert('Error adding to cart: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An unexpected error occurred while adding to cart.');
            });
        }

        // JavaScript function to delete an item
        function deleteItem(itemId) {
            fetch('deleteItem.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'item_id=' + itemId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message, function() {
                        location.reload();
                    });
                } else {
                    showCustomAlert('Error deleting item: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An unexpected error occurred while deleting item.');
            });
        }

        // Function to apply sorting
        function applySort() {
            const sortBy = document.getElementById('sort_by').value;
            const sortOrder = document.getElementById('sort_order').value;
            window.location.href = `viewItem.php?sort_by=${sortBy}&sort_order=${sortOrder}`;
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>
