<?php
// This file checks user session and role authorization.

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Assume user is not authorized by default
$authorized = false;
$user_type = $_SESSION['user_type'] ?? null;

// Check if the current request is an AJAX request
// This header is typically sent by JavaScript's Fetch API or XMLHttpRequest
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Check if user is logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['user_type'])) {
    // If $page_roles is defined in the calling script, check if the user's role is allowed
    if (isset($page_roles) && is_array($page_roles)) {
        if (in_array($user_type, $page_roles)) {
            $authorized = true;
        }
    } else {
        // If $page_roles is NOT defined (e.g., for a general page that just needs login),
        // assume access is allowed if any user is logged in.
        $authorized = true;
    }
}

// If not authorized, handle based on request type
if (!$authorized) {
    if ($is_ajax) {
        // For AJAX requests, send a JSON error response with 403 Forbidden status
        header('Content-Type: application/json', true, 403); // Set HTTP status code
        echo json_encode(['success' => false, 'message' => 'Access Denied: You do not have permission to perform this action.']);
        exit(); // Terminate script execution immediately
    } else {
        // For regular browser requests, redirect to unauthorized page
        // Path from checksession.php (in auth_includes/) to unauthorized.php (also in auth_includes/)
        header('Location: ../auth_includes/unauthorized.php');
        exit(); // Terminate script execution immediately
    }
}

// If authorized, script continues normally.
?>
