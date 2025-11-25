<?php
// This script handles marking a fee as paid.
// It responds with JSON.

session_start(); // Start the session

// Define allowed roles for this page (Admins and Employees can mark fees as paid)
$page_roles = array('admin', 'employee');
require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

// Set content type to JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fee_id'])) {
    $fee_id = intval($_POST['fee_id']);

    // Start a transaction for atomicity
    $conn->begin_transaction();

    try {
        // Update the 'paid' status of the fee
        $stmt = $conn->prepare("UPDATE fees SET paid = TRUE WHERE fee_id = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare update statement: " . htmlspecialchars($conn->error));
        }
        $stmt->bind_param("i", $fee_id);

        if (!$stmt->execute()) {
            throw new Exception("Error marking fee as paid: " . htmlspecialchars($stmt->error));
        }
        $stmt->close();

        $conn->commit(); // Commit transaction
        echo json_encode(['success' => true, 'message' => 'Fee marked as paid successfully!']);

    } catch (Exception $e) {
        $conn->rollback(); // Rollback on error
        error_log("Pay fee transaction failed: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to mark fee as paid: ' . $e->getMessage()]);
    } finally {
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request. No fee ID provided.']);
}
?>
