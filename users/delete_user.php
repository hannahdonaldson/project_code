<?php
// This script handles deleting a user (admin functionality).

// Define allowed roles for this page
$page_roles = array('admin');

require_once '../auth_includes/checksession.php';
require_once '../auth_includes/db_login.php';

header('Content-Type: application/json'); // Ensure JSON response

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id_to_delete = $_POST['user_id'] ?? null;

    if (empty($user_id_to_delete)) {
        $response['message'] = 'User ID not provided.';
        echo json_encode($response);
        exit();
    }

    // Prevent admin from deleting their own account via this script
    if ($user_id_to_delete == $_SESSION['user_id']) {
        $response['message'] = 'You cannot delete your own account from here. Please use "Delete My Account" on your profile page.';
        echo json_encode($response);
        exit();
    }

    // Start a transaction for atomicity
    $conn->begin_transaction();

    try {
        // Determine user type to delete from the correct child table first
        $stmt_get_type = $conn->prepare("SELECT user_type FROM `user` WHERE user_id = ?");
        if (!$stmt_get_type) {
            throw new Exception("Error preparing user type fetch: " . $conn->error);
        }
        $stmt_get_type->bind_param("i", $user_id_to_delete);
        $stmt_get_type->execute();
        $result_type = $stmt_get_type->get_result();
        $user_type_to_delete = $result_type->fetch_assoc()['user_type'] ?? null;
        $stmt_get_type->close();

        if (!$user_type_to_delete) {
            throw new Exception("User not found.");
        }

        // IMPORTANT: Handle foreign key constraints by deleting from child tables first
        if ($user_type_to_delete === 'member') {
            // Delete related checkouts and fees first if necessary, or set ON DELETE CASCADE in DB
            // For simplicity, assuming ON DELETE CASCADE is NOT set, so we delete manually
            // If checkouts/fees have FK to member_id/user_id, they must be handled first.
            // Assuming direct deletion of member record is safe or handled by DB CASCADE.
            $stmt_child = $conn->prepare("DELETE FROM member WHERE user_id = ?");
            if (!$stmt_child) {
                throw new Exception("Error preparing member child deletion: " . $conn->error);
            }
            $stmt_child->bind_param("i", $user_id_to_delete);
            if (!$stmt_child->execute()) {
                throw new Exception("Error deleting from member table: " . $stmt_child->error);
            }
            $stmt_child->close();
        } elseif ($user_type_to_delete === 'employee') {
            $stmt_child = $conn->prepare("DELETE FROM employee WHERE user_id = ?");
            if (!$stmt_child) {
                throw new Exception("Error preparing employee child deletion: " . $conn->error);
            }
            $stmt_child->bind_param("i", $user_id_to_delete);
            if (!$stmt_child->execute()) {
                throw new Exception("Error deleting from employee table: " . $stmt_child->error);
            }
            $stmt_child->close();
        }

        // Now delete from the parent 'user' table
        $stmt_user = $conn->prepare("DELETE FROM `user` WHERE user_id = ?");
        if (!$stmt_user) {
            throw new Exception("Error preparing user deletion: " . $conn->error);
        }
        $stmt_user->bind_param("i", $user_id_to_delete);
        if (!$stmt_user->execute()) {
            throw new Exception("Error deleting from user table: " . $stmt_user->error);
        }
        $stmt_user->close();

        $conn->commit();
        $response['success'] = true;
        $response['message'] = 'User deleted successfully.';

    } catch (Exception $e) {
        $conn->rollback();
        $response['message'] = 'Failed to delete user: ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Invalid request method.';
}

// Close connection at the very end
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

echo json_encode($response);
exit();
?>
