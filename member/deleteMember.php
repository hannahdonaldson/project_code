<?php
// This page handles deleting member details.

// Define allowed roles for this page. Only Admins can delete members.
$page_roles = array('admin');

require_once '../auth_includes/db_login.php'; // Adjust path
require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // Include db_login.php for database credentials
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$conn = new mysqli($hn, $un, $pw, $db);
if($conn->connect_error) die($conn->connect_error);

$js_code_to_execute = '';

if(isset($_GET['user_id'])) // Assuming user_id is passed via GET for deletion
{
	$user_id_to_delete = htmlspecialchars($_GET['user_id']);

    // Prevent an admin from deleting their own account (optional, but good practice)
    if ($_SESSION['user_id'] == $user_id_to_delete) {
        $js_code_to_execute = "showCustomAlert('You cannot delete your own member profile here. Delete your user account first if needed.', function() { window.location.href='viewMember.php'; });";
    } else {
        // Use prepared statement for deleting data from the 'member' table
        $query = "DELETE FROM member WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            $js_code_to_execute = "showCustomAlert('Database error during delete preparation: " . htmlspecialchars($conn->error) . "');";
        } else {
            $stmt->bind_param("i", $user_id_to_delete);

            if ($stmt->execute()) {
                $js_code_to_execute = "showCustomAlert('Member with User ID " . $user_id_to_delete . " deleted successfully!', function() { window.location.href='viewMember.php'; });";
            } else {
                $js_code_to_execute = "showCustomAlert('Error deleting member: " . htmlspecialchars($stmt->error) . "', function() { window.location.href='viewMember.php'; });";
            }
            $stmt->close();
        }
    }
} else {
    $js_code_to_execute = "showCustomAlert('No user ID provided for deletion.', function() { window.location.href='viewMember.php'; });";
}

$conn->close();


$user_type = $_SESSION['user_type'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Delete Member</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Delete Member Status</h2>
        <p>You should be redirected shortly. If not, an error occurred or no member ID was provided.</p>
        <p>
            <a href="viewMember.php" class="button">Back to Members List</a>
        </p>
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
        let customAlertCallback = null;

        function showCustomAlert(message, callback = null) {
            document.getElementById('custom-alert-message').innerText = message;
            document.getElementById('custom-alert-modal').style.display = 'block';
            customAlertCallback = callback;

            document.getElementById('custom-alert-ok-button').onclick = function() {
                hideCustomAlert();
                if (customAlertCallback && typeof customAlertCallback === 'function') {
                    customAlertCallback();
                } else if (typeof callback === 'string') {
                    window.location.href = callback;
                }
            };
        }

        function hideCustomAlert() {
            document.getElementById('custom-alert-modal').style.display = 'none';
            customAlertCallback = null;
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>