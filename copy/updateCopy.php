<?php
// This page allows Admins and Employees to update the condition of a specific copy.

// Define allowed roles for this page
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$copy_data = null;
$copy_id_to_update = null;
$js_code_to_execute = '';

// Handle form submission for updating copy
if(isset($_POST['update_copy'])) {
    $copy_id_to_update = $_POST['copy_id'];
    $copy_condition = $_POST['copy_condition'];

    $query = "UPDATE copy SET copy_condition=? WHERE copy_id=?";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        $js_code_to_execute = "showCustomAlert('Database error during update preparation: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("si", $copy_condition, $copy_id_to_update);

        if ($stmt->execute()) {
            $js_code_to_execute = "showCustomAlert('Copy details updated successfully!', 'viewCopy.php?item_id=" . htmlspecialchars($_POST['item_id']) . "');"; // Redirect back to item's copies
        } else {
            $js_code_to_execute = "showCustomAlert('Error updating copy details: " . htmlspecialchars($stmt->error) . "');";
        }
        $stmt->close();
    }
}

// Fetch copy data for pre-filling the form (GET request)
if(isset($_GET['copy_id'])) {
    $copy_id_to_update = htmlspecialchars($_GET['copy_id']);
    $query = "SELECT c.*, i.title as item_title FROM copy c JOIN items i ON c.item_id = i.item_id WHERE c.copy_id = ?";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        $js_code_to_execute = "showCustomAlert('Database error during fetch preparation: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("i", $copy_id_to_update);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0){
            $copy_data = $result->fetch_assoc();
        } else {
            $js_code_to_execute = "showCustomAlert('Copy not found.', 'viewCopy.php');";
        }
        $stmt->close();
    }
} else if (!isset($_POST['update_copy'])) { // Only redirect if not a POST request trying to update
    $js_code_to_execute = "showCustomAlert('No Copy ID provided for update.', 'viewCopy.php');";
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
    <title>Public Library - Update Copy</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Update Copy Details</h2>
        <?php if ($copy_data): ?>
            <form action='updateCopy.php?copy_id=<?php echo htmlspecialchars($copy_id_to_update); ?>' method='post'>
                <input type='hidden' name='update_copy' value='yes'>
                <input type='hidden' name='copy_id' value='<?php echo htmlspecialchars($copy_data['copy_id']); ?>'>
                <input type='hidden' name='item_id' value='<?php echo htmlspecialchars($copy_data['item_id']); ?>'> <!-- Pass item_id for redirect -->

                <div class="form-group">
                    <label>Item Title:</label>
                    <p><?php echo htmlspecialchars($copy_data['item_title']); ?></p>
                </div>
                <div class="form-group">
                    <label>Copy ID:</label>
                    <p><?php echo htmlspecialchars($copy_data['copy_id']); ?></p>
                </div>
                <div class="form-group">
                    <label for="copy_condition">Condition:</label>
                    <select id="copy_condition" name="copy_condition" required>
                        <option value="New" <?php echo ($copy_data['copy_condition'] === 'New') ? 'selected' : ''; ?>>New</option>
                        <option value="Good" <?php echo ($copy_data['copy_condition'] === 'Good') ? 'selected' : ''; ?>>Good</option>
                        <option value="Fair" <?php echo ($copy_data['copy_condition'] === 'Fair') ? 'selected' : ''; ?>>Fair</option>
                        <option value="Damaged" <?php echo ($copy_data['copy_condition'] === 'Damaged') ? 'selected' : ''; ?>>Damaged</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status:</label>
                    <p><?php echo $copy_data['checkout_status'] ? 'Checked Out' : 'Available'; ?></p>
                </div>

                <button type='submit'>UPDATE COPY</button>
            </form>
        <?php else: ?>
            <p>No copy data to display. Please return to the <a href="viewCopy.php">Copies list</a>.</p>
        <?php endif; ?>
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