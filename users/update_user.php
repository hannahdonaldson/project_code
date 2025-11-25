<?php
// Define allowed roles for this page
$page_roles = array('admin', 'employee'); // Admins and Employees can update users (using lowercase)

// Removed: require_once '../db_config.php'; // This is no longer needed
require_once '../auth_includes/db_login.php'; // This provides the $conn object
require_once '../auth_includes/checksession.php'; // Include authorization
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

// $conn is now available from db_login.php, no need to re-establish here.

$user = null;
$userId = null;
$js_code_to_execute = '';

// Handle form submission for updating user (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $userId = $_POST['user_id'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $user_type = $_POST['user_type'];
    //$password = $_POST['password']; // New password, if provided

    // Start building the SQL query and parameters
    $sql = "UPDATE user SET username = ?, email = ?, user_type = ?";
    $params = "sss";
    $paramValues = [&$username, &$email, &$user_type];

    // Add password to update if it's not empty
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql .= ", password = ?"; // Assuming column is 'password'
        $params .= "s";
        $paramValues[] = &$hashedPassword;
    }

    $sql .= " WHERE user_id = ?";
    $params .= "i";
    $paramValues[] = &$userId;

    $stmt = $conn->prepare($sql);
    if (!$stmt) { // Add error check for prepare
        $js_code_to_execute = "showCustomAlert('Database error during update preparation: " . htmlspecialchars($conn->error) . "');";
    } else {
        // Use call_user_func_array for dynamic bind_param
        call_user_func_array([$stmt, 'bind_param'], array_merge([$params], $paramValues));

        if ($stmt->execute()) {
            $js_code_to_execute = "showCustomAlert('User updated successfully!', 'view_users.php');";
            // No exit() here, allow JS to render
        } else {
            $js_code_to_execute = "showCustomAlert('Error updating user: " . htmlspecialchars($stmt->error) . "');";
        }
        $stmt->close();
    }
    // DO NOT CLOSE $conn HERE. It needs to be available for GET request processing if the page reloads.
}

// Fetch user data for pre-filling the form if user_id is provided in GET
// This block will execute on initial page load or if a POST request didn't happen (e.g., direct navigation)
if (isset($_GET['user_id'])) {
    $userId = htmlspecialchars($_GET['user_id']);
    $stmt = $conn->prepare("SELECT user_id, username, email, user_type FROM user WHERE user_id = ?");
    if (!$stmt) { // Add error check for prepare
        $js_code_to_execute = "showCustomAlert('Database error during fetch preparation: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
        } else {
            $js_code_to_execute = "showCustomAlert('User not found.', 'view_users.php');";
        }
        $stmt->close();
    }
    // DO NOT CLOSE $conn HERE. It needs to be available for POST request processing if the form is submitted.
} else if (!isset($_POST['update_user'])) { // Only redirect if not a POST request trying to update
    $js_code_to_execute = "showCustomAlert('No user ID provided.', 'view_users.php');";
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
    <title>Public Library - Update User</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Update User</h2>
        <?php if ($user): ?>
            <form method="post" action="update_user.php">
                <input type="hidden" name="update_user" value="1">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['user_id']); ?>">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="user_type">User Type:</label>
                    <select id="user_type" name="user_type" required>
                        <option value="admin" <?php echo ($user['user_type'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="employee" <?php echo ($user['user_type'] === 'employee') ? 'selected' : ''; ?>>Employee</option>
                        <option value="member" <?php echo ($user['user_type'] === 'member') ? 'selected' : ''; ?>>Member</option>
                    </select>
                </div>
                <!-- <div class="form-group">
                    <label for="password">New Password (optional):</label>
                    <input type="password" id="password" name="password">
                    <small>Leave blank if you don't want to change the password.</small>
                </div> -->
                <button type="submit">Update User</button>
            </form>
        <?php else: ?>
            <p>No user data to display. Please return to the <a href="view_users.php">Users list</a>.</p>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Public Library System. All rights reserved.</p>
    </footer>

    <!-- Include custom alert/confirm modals -->
    <div id="custom-alert-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 400px; border-radius: 8px; text-align: center;">
            <p id="custom-alert-message"></p>
            <button onclick="hideCustomAlert()" style="background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">OK</button>
        </div>
    </div>
    <script>
        function showCustomAlert(message) {
            document.getElementById('custom-alert-message').innerText = message;
            document.getElementById('custom-alert-modal').style.display = 'block';
        }
        function hideCustomAlert() {
            document.getElementById('custom-alert-modal').style.display = 'none';
        }
    </script>
</body>
</html>
