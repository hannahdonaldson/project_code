<?php
// This page handles deleting library copies.

// Define allowed roles for this page. Only Admins and Employees can delete copies.
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$js_code_to_execute = '';

if(isset($_GET['copy_id'])) // Assuming copy_id is passed via GET for deletion
{
	$copy_id_to_delete = htmlspecialchars($_GET['copy_id']);

    // Check if the copy is currently checked out before allowing deletion
    $check_checkout_stmt = $conn->prepare("SELECT COUNT(*) FROM checkout WHERE copy_id = ? AND status = 'checked_out'");
    if ($check_checkout_stmt) {
        $check_checkout_stmt->bind_param("i", $copy_id_to_delete);
        $check_checkout_stmt->execute();
        $check_checkout_result = $check_checkout_stmt->get_result();
        $is_checked_out = ($check_checkout_result->fetch_row()[0] > 0);
        $check_checkout_stmt->close();

        if ($is_checked_out) {
            $js_code_to_execute = "showCustomAlert('Cannot delete copy ID " . $copy_id_to_delete . " because it is currently checked out. It must be returned first.', 'viewCopy.php');";
        } else {
            // Use prepared statement for deleting data from the 'copy' table
            $query = "DELETE FROM copy WHERE copy_id = ?";
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                $js_code_to_execute = "showCustomAlert('Database error during delete preparation: " . htmlspecialchars($conn->error) . "');";
            } else {
                $stmt->bind_param("i", $copy_id_to_delete);

                if ($stmt->execute()) {
                    $js_code_to_execute = "showCustomAlert('Copy with ID " . $copy_id_to_delete . " deleted successfully!', 'viewCopy.php');";
                } else {
                    $js_code_to_execute = "showCustomAlert('Error deleting copy: " . htmlspecialchars($stmt->error) . "', 'viewCopy.php');";
                }
                $stmt->close();
            }
        }
    } else {
        $js_code_to_execute = "showCustomAlert('Database error checking copy status: " . htmlspecialchars($conn->error) . "', 'viewCopy.php');";
    }
} else {
    $js_code_to_execute = "showCustomAlert('No Copy ID provided for deletion.', 'viewCopy.php');";
}

// Close connection once at the very end of the script
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}


$user_type = $_SESSION['user_type'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Delete Copy</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>


    <main class="content-container">
        <h2>Delete Copy Status</h2>
        <p>You should be redirected shortly. If not, an error occurred or no copy ID was provided.</p>
        <p>
            <a href="viewCopy.php" class="button">Back to Copies List</a>
        </p>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Public Library System. All rights reserved.</p>
    </footer>

    <!-- Custom Alert/Confirm Modals -->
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
