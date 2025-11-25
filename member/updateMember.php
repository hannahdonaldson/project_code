<?php
// This page allows updating member details.

// Define allowed roles for this page.
$page_roles = array('admin', 'employee', 'member');

// Removed: require_once '../db_config.php'; // This is no longer needed
require_once '../auth_includes/db_login.php'; // This provides the $conn object
require_once '../auth_includes/checksession.php'; // Include authorization
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

// $conn is now available from db_login.php, no need to re-establish here.

$member_data = null;
$user_id_to_update = null;
$js_code_to_execute = '';

// Handle form submission for updating member (POST request)
if(isset($_POST['update_member'])) {
    $user_id_to_update = $_POST['user_id']; // Hidden input from form
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $street = $_POST['street'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $zip = $_POST['ZIP'];
    $start_date = $_POST['start_date'];

    // Security check: Ensure logged-in member can only update their own profile
    if ($_SESSION['user_type'] === 'member' && $_SESSION['user_id'] != $user_id_to_update) {
        $js_code_to_execute = "showCustomAlert('You are not authorized to update another user\'s details.', function() { window.location.href='viewMember.php'; });";
        $user_id_to_update = null; // Invalidate for processing
    } else {
        $query = "UPDATE member SET first_name=?, last_name=?, phone=?, street=?, city=?, state=?, ZIP=?, start_date=? WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        if (!$stmt) { // Add error check for prepare
            $js_code_to_execute = "showCustomAlert('Database error during update preparation: " . htmlspecialchars($conn->error) . "');";
        } else {
            $stmt->bind_param("ssssssssi", $first_name, $last_name, $phone, $street, $city, $state, $zip, $start_date, $user_id_to_update);

            if ($stmt->execute()) {
                $js_code_to_execute = "showCustomAlert('Member details updated successfully!', function() { window.location.href='viewMember.php'; });";
            } else {
                $js_code_to_execute = "showCustomAlert('Error updating member details: " . htmlspecialchars($stmt->error) . "');";
            }
            $stmt->close();
        }
    }
    // DO NOT CLOSE $conn HERE. It needs to be available for GET request processing if the page reloads.
}

// Fetch member data for pre-filling the form (GET request)
// This block will execute on initial page load or if a POST request didn't happen (e.g., direct navigation)
if(isset($_GET['user_id'])) {
    $user_id_to_update = htmlspecialchars($_GET['user_id']);

    // Security check: Ensure logged-in member can only view/update their own profile
    if ($_SESSION['user_type'] === 'member' && $_SESSION['user_id'] != $user_id_to_update) {
        $js_code_to_execute = "showCustomAlert('You are not authorized to view another user\'s details.', function() { window.location.href='viewMember.php'; });";
        $user_id_to_update = null; // Invalidate for display
    } else {
        $query = "SELECT * FROM member WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        if (!$stmt) { // Add error check for prepare
            $js_code_to_execute = "showCustomAlert('Database error during fetch preparation: " . htmlspecialchars($conn->error) . "');";
        } else {
            $stmt->bind_param("i", $user_id_to_update);
            $stmt->execute();
            $result = $stmt->get_result();

            if($result->num_rows > 0){
                $member_data = $result->fetch_array(MYSQLI_ASSOC);
            } else {
                $js_code_to_execute = "showCustomAlert('Member not found.', function() { window.location.href='viewMember.php'; });";
            }
            $stmt->close();
        }
    }
    // DO NOT CLOSE $conn HERE. It needs to be available for POST request processing if the form is submitted.
} else if (!isset($_POST['update_member'])) { // Only redirect if not a POST request trying to update
    $js_code_to_execute = "showCustomAlert('No user ID provided for update.', function() { window.location.href='viewMember.php'; });";
}

// --- CLOSE CONNECTION ONCE AT THE VERY END OF THE SCRIPT ---
// Ensure $conn exists and is an object before attempting to close it.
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
    <title>Public Library - Update Member</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Update Member Details</h2>
        <?php if ($member_data): ?>
            <form action='updateMember.php?user_id=<?php echo htmlspecialchars($user_id_to_update); ?>' method='post'>
                <input type='hidden' name='update_member' value='yes'>
                <input type='hidden' name='user_id' value='<?php echo htmlspecialchars($member_data['user_id']); ?>'>

                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type='text' id="first_name" name='first_name' value='<?php echo htmlspecialchars($member_data['first_name']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name:</label>
                    <input type='text' id="last_name" name='last_name' value='<?php echo htmlspecialchars($member_data['last_name']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type='text' id="phone" name='phone' value='<?php echo htmlspecialchars($member_data['phone']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="street">Street:</label>
                    <input type='text' id="street" name='street' value='<?php echo htmlspecialchars($member_data['street']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="city">City:</label>
                    <input type='text' id="city" name='city' value='<?php echo htmlspecialchars($member_data['city']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="state">State:</label>
                    <input type='text' id="state" name='state' value='<?php echo htmlspecialchars($member_data['state']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="ZIP">ZIP:</label>
                    <input type='text' id="ZIP" name='ZIP' value='<?php echo htmlspecialchars($member_data['ZIP']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="start_date">Start Date:</label>
                    <input type='date' id="start_date" name='start_date' value='<?php echo htmlspecialchars($member_data['start_date']); ?>' required>
                </div>

                <button type='submit'>UPDATE RECORD</button>
            </form>
        <?php else: ?>
            <p>No member data to display. Please return to the <a href="viewMember.php">Members list</a>.</p>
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
