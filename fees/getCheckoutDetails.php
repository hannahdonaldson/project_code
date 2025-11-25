<?php
// This script provides checkout details (member name, item title, copy ID, and status)
// for a given checkout_id via AJAX.

session_start();
// This endpoint is called via AJAX from addDamageFee.php, which is restricted to admin/employee.
// No need for a separate $page_roles check here, as the calling page already handles auth.
require_once '../auth_includes/db_login.php'; // This provides the $conn object

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request.', 'data' => null];

if (isset($_GET['checkout_id'])) {
    $checkout_id = intval($_GET['checkout_id']);

    if ($checkout_id <= 0) {
        $response['message'] = 'Invalid Checkout ID.';
        echo json_encode($response);
        exit();
    }

    // Query to fetch relevant details, including checkout status
    $query = "SELECT
                ch.checkout_id,
                ch.status, -- NEW: Select the status
                u.username,
                m.first_name,
                m.last_name,
                i.title AS item_title,
                c.copy_id,
                c.copy_condition
              FROM checkout ch
              JOIN user u ON ch.user_id = u.user_id
              LEFT JOIN member m ON u.user_id = m.user_id
              JOIN copy c ON ch.copy_id = c.copy_id
              JOIN items i ON c.item_id = i.item_id
              WHERE ch.checkout_id = ?";

    $stmt = $conn->prepare($query);

    if ($stmt) {
        $stmt->bind_param("i", $checkout_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $response['success'] = true;
            $response['message'] = 'Details fetched successfully.';
            $response['data'] = $data;
        } else {
            $response['message'] = 'No checkout found with that ID.';
        }
        $stmt->close();
    } else {
        $response['message'] = 'Database error: ' . htmlspecialchars($conn->error);
    }
}

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

echo json_encode($response);
?>