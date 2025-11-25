<?php
// This script processes the checkout of items (copies) from the session cart.
// It inserts records into the 'checkout' table and updates 'copy' checkout_status.
// It responds with JSON.

session_start(); // Start the session
// Define allowed roles for this page (only members can check out items)
$page_roles = array('member');
// Corrected paths:
require_once '../auth_includes/checksession.php'; // Corrected: one '../' to go up to PROJECT_CODE
require_once '../auth_includes/db_login.php';     // Corrected: one '../' to go up to PROJECT_CODE

// Set content type to JSON
header('Content-Type: application/json');

// The $_SESSION['user_id'] directly corresponds to the user_id in the 'user' table,
// which is also the foreign key in the 'member' table and the 'checkout' table.
$current_user_id = $_SESSION['user_id'];

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

if (empty($cart)) {
    echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
    if (isset($conn) && $conn instanceof mysqli) { $conn->close(); }
    exit();
}

// Start a transaction for atomicity
$conn->begin_transaction();

try {
    $checkout_success_count = 0;
    $checkout_fail_messages = [];

    // Prepare statements outside the loop for efficiency
    // Fetch copy status to ensure it's available
    $copy_fetch_stmt = $conn->prepare("SELECT checkout_status FROM copy WHERE copy_id = ? FOR UPDATE"); // FOR UPDATE locks the row
    // Update copy status to checked out
    $copy_update_stmt = $conn->prepare("UPDATE copy SET checkout_status = TRUE WHERE copy_id = ?");
    // Insert into checkout table
    $checkout_insert_stmt = $conn->prepare("INSERT INTO checkout (user_id, copy_id, checkout_date, due_date) VALUES (?, ?, ?, ?)");


    if (!$copy_fetch_stmt || !$copy_update_stmt || !$checkout_insert_stmt) {
        throw new Exception("Failed to prepare database statements.");
    }

    foreach ($cart as $copy_id) {
        // 1. Check copy availability
        $copy_fetch_stmt->bind_param("i", $copy_id);
        $copy_fetch_stmt->execute();
        $copy_result = $copy_fetch_stmt->get_result();
        $copy_data = $copy_result->fetch_assoc();

        if (!$copy_data || $copy_data['checkout_status'] == TRUE) { // TRUE means already checked out
            $checkout_fail_messages[] = "Copy ID " . $copy_id . " is already checked out or does not exist.";
            continue; // Skip to next copy in cart
        }

        // 2. Update copy status to checked_out
        $copy_update_stmt->bind_param("i", $copy_id);
        if (!$copy_update_stmt->execute()) {
            throw new Exception("Failed to update status for copy ID " . $copy_id . ": " . $copy_update_stmt->error);
        }

        // 3. Insert into checkout table
        $checkout_date = date('Y-m-d');
        // FIX: Due date is now 30 days from checkout date
        $due_date = date('Y-m-d', strtotime($checkout_date . ' +30 days'));

        $checkout_insert_stmt->bind_param("iiss", $current_user_id, $copy_id, $checkout_date, $due_date);
        if (!$checkout_insert_stmt->execute()) {
            throw new Exception("Failed to record checkout for copy ID " . $copy_id . ": " . $checkout_insert_stmt->error);
        }

        $checkout_success_count++;
    }

    // Commit transaction if all successful
    $conn->commit();

    // Clear the cart session after successful checkout
    $_SESSION['cart'] = [];

    echo json_encode(['success' => true, 'message' => $checkout_success_count . ' item(s) checked out successfully!']);

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    error_log("Checkout transaction failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Checkout failed: ' . $e->getMessage() . (!empty($checkout_fail_messages) ? ' Issues: ' . implode(', ', $checkout_fail_messages) : '')]);
} finally {
    // Close statements
    if (isset($copy_fetch_stmt)) $copy_fetch_stmt->close();
    if (isset($copy_update_stmt)) $copy_update_stmt->close();
    if (isset($checkout_insert_stmt)) $checkout_insert_stmt->close();
    // Close connection
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
?>
