<?php
// This script handles removing a specific copy from the user's session-based shopping cart.
// It responds with JSON.

session_start(); // Start the session to use $_SESSION['cart']

// Define allowed roles for this page (only members can modify their own cart)
$page_roles = array('member');
// Adjusted path: from items/ to cart/, so ../ becomes ../../
require_once '../auth_includes/checksession.php'; // Include authorization

// Set content type to JSON
header('Content-Type: application/json');

// Ensure it's a POST request and copy_id is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['copy_id'])) { // Now expects copy_id
    $copy_id_to_remove = intval($_POST['copy_id']);

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty or invalid.']);
        exit();
    }

    // Find the copy_id in the cart and remove it
    $key = array_search($copy_id_to_remove, $_SESSION['cart']);
    if ($key !== false) {
        unset($_SESSION['cart'][$key]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Re-index array after unset

        echo json_encode(['success' => true, 'message' => 'Copy removed from cart.', 'cart_count' => count($_SESSION['cart'])]);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Copy not found in cart.']);
        exit();
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}
?>