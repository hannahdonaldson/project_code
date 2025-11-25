<?php
// This page allows users to add their member-specific details after account creation
// Or for admins to add member details for a specific user_id.

// Define allowed roles for this page.
$page_roles = array('admin', 'member'); // Admin and Members can access this page

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php';
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$conn = new mysqli($hn, $un, $pw, $db);
if ($conn->connect_error) die($conn->connect_error);

$user_id_for_details = null;
$js_code_to_execute = '';

// Determine the user_id for which details are being added
// Priority: 1. GET parameter (for admin adding for specific user)
//           2. Session (for logged-in user adding their own details)
if (isset($_GET['user_id'])) {
    $user_id_for_details = htmlspecialchars($_GET['user_id']);

    // Security check: If a normal 'member' is logged in, ensure they can only edit their own profile.
    if ($_SESSION['user_type'] === 'member' && $_SESSION['user_id'] != $user_id_for_details) {
        $js_code_to_execute = "showCustomAlert('You are not authorized to add details for another user.', function() { window.location.href='../home.php'; });";
        $user_id_for_details = null; // Invalidate for processing
    }

} else if (isset($_SESSION['user_id'])) {
    // If no user_id in GET, assume the logged-in user is adding their own details
    $user_id_for_details = $_SESSION['user_id'];
    // If a member is redirected here, we must ensure their user_type is 'member'
    if ($_SESSION['user_type'] !== 'member' && $_SESSION['user_type'] !== 'admin') { // Only members or admins should be redirected here without GET user_id
        $js_code_to_execute = "showCustomAlert('Access denied to add member details.', function() { window.location.href='../home.php'; });";
        $user_id_for_details = null;
    }
} else {
    // Should not happen if checksession.php is working, but as a fallback
    header("Location: ../index.php");
    exit();
}

// Handle form submission for adding member details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member_details']) && $user_id_for_details !== null) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $street = $_POST['street'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $zip = $_POST['ZIP'];
    $start_date = $_POST['start_date'];

    // Check if member details already exist for this user_id (prevent duplicates)
    $checkMemberStmt = $conn->prepare("SELECT COUNT(*) FROM member WHERE user_id = ?");
    $checkMemberStmt->bind_param("i", $user_id_for_details);
    $checkMemberStmt->execute();
    $checkMemberResult = $checkMemberStmt->get_result();
    $memberCount = $checkMemberResult->fetch_row()[0];
    $checkMemberStmt->close();

    if ($memberCount > 0) {
        $js_code_to_execute = "showCustomAlert('Member details already exist for this account. Please use the update function instead.', 'viewMember.php');";
    } else {
        $stmt = $conn->prepare("INSERT INTO member (user_id, first_name, last_name, phone, street, city, state, ZIP, start_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            $js_code_to_execute = "showCustomAlert('Database error during member details preparation: " . htmlspecialchars($conn->error) . "');";
        } else {
            $stmt->bind_param("issssssss", $user_id_for_details, $first_name, $last_name, $phone, $street, $city, $state, $zip, $start_date);

            if ($stmt->execute()) {
                $js_code_to_execute = "showCustomAlert('Member details added successfully!', '../home.php');"; // Redirect to home.php after completion
            } else {
                $js_code_to_execute = "showCustomAlert('Error adding member details: " . htmlspecialchars($stmt->error) . "');";
            }
            $stmt->close();
        }
    }
}
$conn->close();


$user_type = $_SESSION['user_type'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Add Member Details</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Add Member Details</h2>
        <?php if ($user_id_for_details !== null): ?>
            <form method="post" action="addMember.php<?php echo isset($_GET['user_id']) ? '?user_id=' . htmlspecialchars($_GET['user_id']) : ''; ?>">
                <input type="hidden" name="add_member_details" value="1">
                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type="text" id="first_name" name="first_name" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name:</label>
                    <input type="text" id="last_name" name="last_name" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="text" id="phone" name="phone" required>
                </div>
                <div class="form-group">
                    <label for="street">Street:</label>
                    <input type="text" id="street" name="street" required>
                </div>
                <div class="form-group">
                    <label for="city">City:</label>
                    <input type="text" id="city" name="city" required>
                </div>
                <div class="form-group">
                    <label for="state">State:</label>
                    <input type="text" id="state" name="state" required>
                </div>
                <div class="form-group">
                    <label for="ZIP">ZIP:</label>
                    <input type="text" id="ZIP" name="ZIP" required>
                </div>
                <div class="form-group">
                    <label for="start_date">Start Date:</label>
                    <input type="date" id="start_date" name="start_date" required>
                </div>
                <button type="submit">Add Member Details</button>
            </form>
        <?php else: ?>
            <p>Error: No user ID provided for adding member details. Please register first or contact an administrator.</p>
            <p><a href="../index.php">Back to Login</a></p>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Public Library System. All rights reserved.</p>
    </footer>

    <!-- Custom Alert/Confirm Modals (Copy these to all pages that use them) -->
    <div id="custom-alert-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 400px; border-radius: 8px; text-align: center;">
            <p id="custom-alert-message"></p>
            <button id="custom-alert-ok-button" style="background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">OK</button>
        </div>
    </div>
    <script>
        function showCustomAlert(message, callback = null) {
            document.getElementById('custom-alert-message').innerText = message;
            document.getElementById('custom-alert-modal').style.display = 'block';

            document.getElementById('custom-alert-ok-button').onclick = function() {
                hideCustomAlert();
                if (callback && typeof callback === 'function') {
                    callback();
                } else if (typeof callback === 'string') {
                    window.location.href = callback;
                }
            };
        }

        function hideCustomAlert() {
            document.getElementById('custom-alert-modal').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>
