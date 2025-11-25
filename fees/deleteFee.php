<?php
// This script handles deleting a fee record.
// It responds with JSON.

session_start(); // Start the session

// Define allowed roles for this page (Only Admins can delete fees)
$page_roles = array('admin'); // Typically, only admins should delete financial records
require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

// Set content type to JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fee_id'])) {
    $fee_id = intval($_POST['fee_id']);

    // Start a transaction for atomicity
    $conn->begin_transaction();

    try {
        // Delete the fee record
        $stmt = $conn->prepare("DELETE FROM fees WHERE fee_id = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare delete statement: " . htmlspecialchars($conn->error));
        }
        $stmt->bind_param("i", $fee_id);

        if (!$stmt->execute()) {
            throw new Exception("Error deleting fee: " . htmlspecialchars($stmt->error));
        }
        $stmt->close();

        $conn->commit(); // Commit transaction
        echo json_encode(['success' => true, 'message' => 'Fee deleted successfully!']);

    } catch (Exception $e) {
        $conn->rollback(); // Rollback on error
        error_log("Delete fee transaction failed: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to delete fee: ' . $e->getMessage()]);
    } finally {
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request. No fee ID provided.']);
}
?>
