<?php
// This page displays the employee's profile and allows them to update it.

// Define allowed roles for this page
$page_roles = array('employee', 'admin'); // Admins can also view employee profiles

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$user_id = $_SESSION['user_id'];
$employee_data = null;
$js_code_to_execute = '';

// Fetch Employee Profile Data
$stmt_employee = $conn->prepare("
    SELECT u.username, u.email, u.user_type,
           e.first_name, e.last_name, e.phone, e.hire_date, e.job_title
    FROM `user` u
    JOIN employee e ON u.user_id = e.user_id
    WHERE u.user_id = ?
");
if (!$stmt_employee) {
    throw new Exception("Database error (employee profile): " . htmlspecialchars($conn->error));
}
$stmt_employee->bind_param("i", $user_id);
$stmt_employee->execute();
$result_employee = $stmt_employee->get_result();
if ($result_employee->num_rows > 0) {
    $employee_data = $result_employee->fetch_assoc();
}
$stmt_employee->close();

// Close connection
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - My Employee Profile</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Removed internal <style> block -->
</head>
<body>
    <?php
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php';
    ?>

    <main class="content-container">
        <h2>My Employee Profile</h2>

        <?php if ($employee_data): ?>
            <section class="profile-section">
                <h3>Personal Details</h3>
                <div class="profile-details-grid">
                    <strong>Username:</strong> <span><?php echo htmlspecialchars($employee_data['username']); ?></span>
                    <strong>First Name:</strong> <span><?php echo htmlspecialchars($employee_data['first_name'] ?? 'N/A'); ?></span>
                    <strong>Last Name:</strong> <span><?php echo htmlspecialchars($employee_data['last_name'] ?? 'N/A'); ?></span>
                    <strong>Phone:</strong> <span><?php echo htmlspecialchars($employee_data['phone'] ?? 'N/A'); ?></span>
                    <strong>Email:</strong> <span><?php echo htmlspecialchars($employee_data['email']); ?></span>
                    <strong>Hire Date:</strong> <span><?php echo htmlspecialchars($employee_data['hire_date'] ?? 'N/A'); ?></span>
                    <strong>Job Title:</strong> <span><?php echo htmlspecialchars($employee_data['job_title'] ?? 'N/A'); ?></span>
                </div>
                <div class="profile-actions">
                    <a href='updateEmployee.php?user_id=<?php echo htmlspecialchars($user_id); ?>' class="edit-profile-btn">Edit Profile</a>
                    <!-- Employee accounts are typically deleted by Admin, not self-deleted -->
                    <!-- If you want a self-delete option for employees, you can add a button here -->
                </div>
            </section>

        <?php else: ?>
            <p>Employee profile data not found.</p>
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

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
        // JavaScript function to delete the currently logged-in user's account
        function deleteMyAccount() {
            fetch('../users/deleteAccount.php', { // Path to the new deleteAccount.php
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'confirm_delete=true' // Send a confirmation flag
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message, '../index.php'); // Redirect to login after successful deletion
                } else {
                    showCustomAlert('Error deleting account: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An unexpected error occurred while deleting your account.');
            });
        }
    </script>
</body>
</html>
