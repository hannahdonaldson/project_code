<?php
// This page displays all member details.

// Define allowed roles for this page.
// Admins and Employees can view all members. Members can view their own profile.
$page_roles = array('admin', 'employee', 'member');

require_once '../auth_includes/db_login.php'; // Adjust path
require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // Include db_login.php for database credentials
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$conn = new mysqli($hn, $un, $pw, $db);
if($conn->connect_error) die($conn->connect_error);

$members = [];
// Join 'member' table with 'user' table to get username and email
$query = "SELECT m.*, u.username, u.email FROM member m JOIN user u ON m.user_id = u.user_id";

// If a 'member' is logged in, they should only see their own profile.
// Admins/Employees see all.
if ($_SESSION['user_type'] === 'member') {
    $query .= " WHERE m.user_id = " . $_SESSION['user_id'];
}

$result = $conn->query($query);
if(!$result) die($conn->error);

if($result->num_rows > 0){
    while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
        $members[] = $row;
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
    <title>Public Library - View Members</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Library Members</h2>
        <?php if ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'employee'): ?>
            <a href="addMember.php" class="add-member-btn">Add New Member</a>
        <?php endif; ?>

        <section class="member-list">
            <?php if (empty($members)): ?>
                <p>No members found in the system.</p>
            <?php else: ?>
                <table class="data-table member-table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Start Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($member['user_id']); ?></td>
                                <td><?php echo htmlspecialchars($member['username']); ?></td>
                                <td><?php echo htmlspecialchars($member['first_name']); ?></td>
                                <td><?php echo htmlspecialchars($member['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($member['phone']); ?></td>
                                <td><?php echo htmlspecialchars($member['email']); ?></td>
                                <td><?php echo htmlspecialchars($member['street'] . ', ' . $member['city'] . ', ' . $member['state'] . ' ' . $member['ZIP']); ?></td>
                                <td><?php echo htmlspecialchars($member['start_date']); ?></td>
                                <td>
                                    <a href="updateMember.php?user_id=<?php echo htmlspecialchars($member['user_id']); ?>" class="action-link edit-link">Edit</a>
                                    <?php if ($_SESSION['user_type'] === 'admin'): ?>
                                    | <button class="action-link delete-btn" onclick="showCustomConfirm('Are you sure you want to delete this member?', function() { window.location.href='deleteMember.php?user_id=<?php echo htmlspecialchars($member['user_id']); ?>'; })">Delete</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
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
    </script>
</body>
</html>
