<?php
// This script handles marking a checked-out item as returned.
// It updates the 'checkout' table and sets 'copy' checkout_status to FALSE (available).
// It responds with JSON.

session_start(); // Start the session

// Define allowed roles for this page.
// Admins and Employees can return any item.
// Members can return their OWN items.
$page_roles = array('admin', 'employee', 'member'); // Now includes 'member'
require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

// Set content type to JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_id'])) {
    $checkout_id = intval($_POST['checkout_id']);
    $return_date = date('Y-m-d'); // Current date as return date

    // Start a transaction for atomicity
    $conn->begin_transaction();

    try {
        // 1. Get copy_id, user_id (member_id), due_date and current status from the checkout record
        $get_checkout_stmt = $conn->prepare("SELECT copy_id, user_id, due_date, status FROM checkout WHERE checkout_id = ? FOR UPDATE");
        if (!$get_checkout_stmt) {
            throw new Exception("Failed to prepare checkout fetch statement: " . htmlspecialchars($conn->error));
        }
        $get_checkout_stmt->bind_param("i", $checkout_id);
        $get_checkout_stmt->execute();
        $checkout_result = $get_checkout_stmt->get_result();
        $checkout_data = $checkout_result->fetch_assoc();
        $get_checkout_stmt->close();

        if (!$checkout_data) {
            throw new Exception("Checkout record not found.");
        }
        if ($checkout_data['status'] === 'returned') {
            throw new Exception("Item is already marked as returned.");
        }

        $copy_id = $checkout_data['copy_id'];
        $checkout_user_id = $checkout_data['user_id']; // This is the user_id (member_id) associated with the checkout
        $due_date = $checkout_data['due_date'];

        // --- AUTHORIZATION CHECK FOR MEMBERS ---
        // If the logged-in user is a 'member', ensure they can only return their own items.
        if ($_SESSION['user_type'] === 'member' && $_SESSION['user_id'] !== $checkout_user_id) {
            throw new Exception("Access Denied: You can only return your own checked-out items.");
        }
        // --- END AUTHORIZATION CHECK ---


        // --- FEE CALCULATION LOGIC (BASIC LATE FEE EXAMPLE) ---
        $late_fee = 0.00;
        $damage_fee = 0.00; // Damage fee would be handled via a separate form/process
        $checkout_status_after_return = 'returned';

        if (strtotime($return_date) > strtotime($due_date)) {
            $diff = abs(strtotime($return_date) - strtotime($due_date));
            $days_late = floor($diff / (60*60*24));
            // Example: $0.50 per day late
            $late_fee = $days_late * 0.50;
            $checkout_status_after_return = 'overdue'; // Mark as overdue even after return if late
        }

        if ($late_fee > 0 || $damage_fee > 0) {
            $insert_fee_stmt = $conn->prepare("INSERT INTO fees (member_id, checkout_id, late_fee, damage_fee, fee_date, paid) VALUES (?, ?, ?, ?, ?, FALSE)");
            if (!$insert_fee_stmt) {
                throw new Exception("Failed to prepare fee insertion statement: " . htmlspecialchars($conn->error));
            }
            $insert_fee_stmt->bind_param("iidds", $checkout_user_id, $checkout_id, $late_fee, $damage_fee, $return_date);
            if (!$insert_fee_stmt->execute()) {
                throw new Exception("Failed to record fee: " . $insert_fee_stmt->error);
            }
            $insert_fee_stmt->close();
        }
        // --- END FEE CALCULATION LOGIC ---


        // 2. Update the checkout record status and return_date
        $update_checkout_stmt = $conn->prepare("UPDATE checkout SET return_date = ?, status = ? WHERE checkout_id = ?");
        if (!$update_checkout_stmt) {
            throw new Exception("Failed to prepare checkout update statement: " . htmlspecialchars($conn->error));
        }
        $update_checkout_stmt->bind_param("ssi", $return_date, $checkout_status_after_return, $checkout_id);
        if (!$update_checkout_stmt->execute()) {
            throw new Exception("Failed to update checkout record: " . $update_checkout_stmt->error);
        }
        $update_checkout_stmt->close();

        // 3. Update the copy's checkout_status to FALSE (available)
        $update_copy_stmt = $conn->prepare("UPDATE copy SET checkout_status = FALSE WHERE copy_id = ?");
        if (!$update_copy_stmt) {
            throw new Exception("Failed to prepare copy status update statement: " . htmlspecialchars($conn->error));
        }
        $update_copy_stmt->bind_param("i", $copy_id);
        if (!$update_copy_stmt->execute()) {
            throw new Exception("Failed to update copy status: " . $update_copy_stmt->error);
        }
        $update_copy_stmt->close();

        // Commit transaction
        $conn->commit();

        $message = 'Item marked as returned successfully!';
        if ($late_fee > 0) {
            $message .= ' A late fee of $' . number_format($late_fee, 2) . ' has been assessed.';
        }
        echo json_encode(['success' => true, 'message' => $message]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        error_log("Return item transaction failed: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to return item: ' . $e->getMessage()]);
    } finally {
        // Close connection
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request. No checkout ID provided.']);
}
?>
