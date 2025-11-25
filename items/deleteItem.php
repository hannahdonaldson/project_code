<?php
// This script handles deleting library items.
// It responds with JSON.

// Define allowed roles for this page. Only Admins and Employees can delete items.
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

header('Content-Type: application/json'); // Ensure JSON response

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER["REQUEST_METHOD"] == "POST") { // Ensure it's a POST request
    $item_id_to_delete = $_POST['item_id'] ?? null; // Get item_id from POST

    if (empty($item_id_to_delete)) {
        $response['message'] = 'Item ID not provided.';
        echo json_encode($response);
        exit();
    }

    // Start a transaction for atomicity
    $conn->begin_transaction();

    try {
        // First, check if any copies of this item are currently checked out.
        // If they are, we cannot delete the item or its copies.
        $check_checkout_stmt = $conn->prepare("SELECT COUNT(c.copy_id) FROM copy c JOIN checkout ch ON c.copy_id = ch.copy_id WHERE c.item_id = ? AND ch.status = 'checked_out'");
        if (!$check_checkout_stmt) {
            throw new Exception("Database error preparing checkout status check: " . $conn->error);
        }
        $check_checkout_stmt->bind_param("i", $item_id_to_delete);
        $check_checkout_stmt->execute();
        $check_checkout_result = $check_checkout_stmt->get_result();
        $checked_out_copies_count = $check_checkout_result->fetch_row()[0];
        $check_checkout_stmt->close();

        if ($checked_out_copies_count > 0) {
            // If copies are checked out, prevent deletion
            throw new Exception('Cannot delete item ID ' . $item_id_to_delete . ' because it has ' . $checked_out_copies_count . ' copy(ies) currently checked out. All copies must be returned first.');
        }

        // If no copies are checked out, proceed with deletion.
        // CRITICAL FIX: Explicitly delete all associated copies first due to foreign key constraint.
        $stmt_copies = $conn->prepare("DELETE FROM copy WHERE item_id = ?");
        if (!$stmt_copies) {
            throw new Exception("Error preparing copy deletion: " . $conn->error);
        }
        $stmt_copies->bind_param("i", $item_id_to_delete);
        if (!$stmt_copies->execute()) {
            throw new Exception("Error deleting associated copies: " . $stmt_copies->error);
        }
        $stmt_copies->close();

        // Now delete the item itself
        $stmt_item = $conn->prepare("DELETE FROM items WHERE item_id = ?");
        if (!$stmt_item) {
            throw new Exception("Error preparing item deletion: " . $conn->error);
        }
        $stmt_item->bind_param("i", $item_id_to_delete);
        if (!$stmt_item->execute()) {
            throw new Exception("Error deleting item: " . $stmt_item->error);
        }
        $stmt_item->close();

        $conn->commit(); // Commit transaction if all deletions were successful
        $response['success'] = true;
        $response['message'] = 'Item with ID ' . $item_id_to_delete . ' and all its copies deleted successfully!';

    } catch (Exception $e) {
        $conn->rollback(); // Rollback transaction on any error
        $response['message'] = $e->getMessage();
    }
} else {
    $response['message'] = 'Invalid request method.';
}

// Close connection once at the very end of the script
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

echo json_encode($response);
exit(); // Ensure no further output
?>


