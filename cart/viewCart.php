<?php
// This page displays the items (copies) currently in the user's session-based cart.

// Define allowed roles for this page (only members can have a cart)
$page_roles = array('member');

// Adjusted path: from items/ to cart/, so ../ becomes ../../
require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$cart_copies = [];
$total_items_in_cart = 0;
$js_code_to_execute = '';

// Fetch copy details from the database for copies in the session cart
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $copy_ids = $_SESSION['cart'];
    $placeholders = implode(',', array_fill(0, count($copy_ids), '?'));

    // Prepare a query to fetch details for all copies in the cart
    $query = "SELECT c.copy_id, c.copy_condition, c.checkout_status,
                     i.item_id, i.title, i.type, i.author, i.genre
              FROM copy c
              JOIN items i ON c.item_id = i.item_id
              WHERE c.copy_id IN ($placeholders)";
    $stmt = $conn->prepare($query);

    if ($stmt) {
        // Dynamically bind parameters (all integers)
        $types = str_repeat('i', count($copy_ids));
        $stmt->bind_param($types, ...$copy_ids);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $cart_copies[] = $row;
        }
        $stmt->close();
    } else {
        error_log("Error preparing cart copy query: " . $conn->error);
        $js_code_to_execute = "showCustomAlert('Error fetching cart items from database.');";
    }
    $total_items_in_cart = count($cart_copies);
}

// Close connection once at the very end of the script
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}


$user_type = $_SESSION['user_type'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - My Cart</title>
    <link rel="stylesheet" href="../css/style.css"> <!-- Adjusted path -->
</head>
<body>


    <main class="content-container">
        <h2>My Cart</h2>

        <?php if (empty($cart_copies)): ?>
            <div class="empty-cart-message">
                <p>Your cart is empty. Browse our <a href="../items/viewItem.php">items</a> to add some!</p>
            </div>
        <?php else: ?>
            <div class="cart-items-list">
                <?php foreach ($cart_copies as $copy): ?>
                    <div class="cart-item">
                        <div class="cart-item-details">
                            <h3><?php echo htmlspecialchars($copy['title']); ?> (Copy ID: <?php echo htmlspecialchars($copy['copy_id']); ?>)</h3>
                            <p>Type: <?php echo htmlspecialchars(ucfirst($copy['type'])); ?></p>
                            <p>Author: <?php echo htmlspecialchars($copy['author']); ?></p>
                            <p>Condition: <?php echo htmlspecialchars($copy['copy_condition']); ?></p>
                            <?php if ($copy['checkout_status'] == TRUE): ?>
                                <p style="color: red; font-weight: bold;">(Currently Checked Out - Please Remove)</p>
                            <?php endif; ?>
                        </div>
                        <div class="cart-actions">
                            <button class="remove-from-cart-btn" onclick="removeFromCart(<?php echo htmlspecialchars($copy['copy_id']); ?>)">Remove</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="checkout-btn" onclick="processCheckout()">Proceed to Checkout</button>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Public Library System. All rights reserved.</p>
    </footer>

    <!-- Custom Alert/Confirm Modals -->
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
                    customAlertCallback();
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

        // NEW: JavaScript function to remove item from cart (client-side update and AJAX to server)
        function removeFromCart(copyId) { // Now takes copyId
            fetch('removeFromCart.php', { // Path relative to viewCart.php
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'copy_id=' + copyId // Send copy_id
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message, function() {
                        location.reload(); // Reload page to update cart display
                    });
                } else {
                    showCustomAlert('Error removing item: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An unexpected error occurred while removing from cart.');
            });
        }

        // NEW: JavaScript function to process checkout
        function processCheckout() {
            showCustomConfirm('Are you sure you want to check out these items?', function() {
                fetch('processCheckout.php', { // Path relative to viewCart.php
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    // No body needed, as cart items are in session
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showCustomAlert(data.message, function() {
                            window.location.href = '../viewCheckouts.php'; // Adjusted path to viewCheckouts.php
                        });
                    } else {
                        showCustomAlert('Checkout failed: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('An unexpected error occurred during checkout.');
                });
            });
        }
    </script>
</body>
</html>
