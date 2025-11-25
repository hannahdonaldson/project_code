<?php
// This page displays all users in the system.

// Define allowed roles for this page
$page_roles = array('admin', 'employee'); // Employees can view users, but only admins can add/delete

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$users = [];
$js_code_to_execute = '';

// Build the query to fetch user details
$query = "SELECT user_id, username, email, user_type FROM `user` ORDER BY username"; // Added backticks for 'user' table name

$result = $conn->query($query);

if(!$result) {
    $js_code_to_execute = "showCustomAlert('Database error fetching users: " . htmlspecialchars($conn->error) . "');";
} else {
    if($result->num_rows > 0){
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }
}

// Close connection once at the very end of the script
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - View Users</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Removed internal <style> block -->
</head>
<body>
    <?php
    // Set the root path for navigation links
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php'; // Include the centralized navigation
    ?>

    <main class="content-container">
        <h2>System Users</h2>
        <p>Click a username to update their details, or delete a user using the red button.</p>

        <?php if ($_SESSION['user_type'] === 'admin'): ?>
            <!-- Ensure this button has the correct class -->
            <a href="add_user.php" class="add-user-btn">Add New User</a>
        <?php endif; ?>

        <?php if (empty($users)): ?>
            <p>No users found in the system.</p>
        <?php else: ?>
            <!-- Ensure table has data-table class -->
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>User Type</th>
                        <?php if ($_SESSION['user_type'] === 'admin'): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                            <td><a href='update_user.php?user_id=<?php echo htmlspecialchars($user['user_id']); ?>'><?php echo htmlspecialchars($user['username']); ?></a></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['user_type']); ?></td>
                            <?php if ($_SESSION['user_type'] === 'admin'): ?>
                                <td>
                                    <!-- Prevent admin from deleting their own account from this list -->
                                    <?php if ($user['user_id'] !== $_SESSION['user_id']): ?>
                                        <!-- Ensure this button has the delete-btn class -->
                                        <button class="delete-btn" onclick="showCustomConfirm('Are you sure you want to delete user <?php echo htmlspecialchars($user['username']); ?>?', function() { deleteUser(<?php echo htmlspecialchars($user['user_id']); ?>); })">Delete</button>
                                    <?php else: ?>
                                        <span style="color: #6c757d;">(Self)</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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

    <div id="custom-confirm-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 400px; border-radius: 8px; text-align: center;">
            <p id="custom-confirm-message"></p>
            <button onclick="handleCustomConfirm(true)" style="background-color: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin-right: 10px;">Yes</button>
            <button onclick="handleCustomConfirm(false)" style="background-color: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">No</button>
        </div>
    </div>

    <script>
        let customAlertCallback = null;
        let confirmCallback = null;

        function showCustomAlert(message, callback = null) {
            document.getElementById('custom-alert-message').innerText = message;
            document.getElementById('custom-alert-modal').style.display = 'block';
            customAlertCallback = callback;

            document.getElementById('custom-alert-ok-button').onclick = function() {
                hideCustomAlert();
                if (customAlertCallback && typeof customAlertCallback === 'function') {
                    callback();
                } else if (typeof callback === 'string') {
                    window.location.href = callback;
                }
            };
        }

        function hideCustomAlert() {
            document.getElementById('custom-alert-modal').style.display = 'none';
            customAlertCallback = null;
        }

        function showCustomConfirm(message, callback) {
            document.getElementById('custom-confirm-message').innerText = message;
            confirmCallback = callback;
            document.getElementById('custom-confirm-modal').style.display = 'block';
        }

        function handleCustomConfirm(response) {
            document.getElementById('custom-confirm-modal').style.display = 'none';
            if (confirmCallback && response) {
                confirmCallback();
            }
            confirmCallback = null; // Reset callback
        }

        // JavaScript function to delete a user
        function deleteUser(userId) {
            fetch('delete_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'user_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message, function() {
                        location.reload();
                    });
                } else {
                    showCustomAlert('Error deleting user: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An unexpected error occurred while deleting user.');
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>
