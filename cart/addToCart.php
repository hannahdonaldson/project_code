<?php
// This script handles adding an available copy of an item to the user's session-based shopping cart.
// It responds with JSON.

session_start(); // Start the session to use $_SESSION['cart']

// Define allowed roles for this page (only members can add to their own cart)
$page_roles = array('member');
require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

// Set content type to JSON
header('Content-Type: application/json');

// Ensure it's a POST request and item_id is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $item_id = intval($_POST['item_id']); // Item ID requested by the user

    // Initialize cart if it doesn't exist
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Start a transaction to ensure atomicity when selecting a copy
    $conn->begin_transaction();
    $selected_copy_id = null;

    try {
        // Find the first available copy (checkout_status = FALSE) for this item_id
        // Use FOR UPDATE to lock the row and prevent race conditions if multiple users try to grab the same copy
        $stmt = $conn->prepare("SELECT copy_id FROM copy WHERE item_id = ? AND checkout_status = FALSE LIMIT 1 FOR UPDATE");
        if (!$stmt) {
            throw new Exception("Database error during copy search preparation: " . htmlspecialchars($conn->error));
        }
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $available_copy = $result->fetch_assoc();
        $stmt->close();

        if (!$available_copy) {
            throw new Exception("No available copies for this item.");
        }

        $selected_copy_id = $available_copy['copy_id'];

        // Check if this specific copy is already in cart (session)
        if (in_array($selected_copy_id, $_SESSION['cart'])) {
            throw new Exception("This specific copy is already in your cart.");
        }

        // Add copy_id to cart session
        $_SESSION['cart'][] = $selected_copy_id;

        // Commit the transaction - the copy is now "reserved" for this session
        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Item copy added to cart!', 'cart_count' => count($_SESSION['cart'])]);

    } catch (Exception $e) {
        $conn->rollback(); // Rollback if any error occurred
        echo json_encode(['success' => false, 'message' => 'Error adding to cart: ' . $e->getMessage()]);
    } finally {
        // Close connection
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    }
    exit();

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    // Close connection
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
    exit();
}
?>
