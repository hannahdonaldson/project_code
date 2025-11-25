<?php
// This page allows Admins to add new employees.

// Define allowed roles for this page (only Admins can add new employees)
$page_roles = array('admin');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$js_code_to_execute = '';

// Handle form submission for adding a new employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = $_POST['email'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $hire_date = $_POST['hire_date']; // NEW FIELD
    $job_title = $_POST['job_title']; // NEW FIELD

    // Input validation (basic example, enhance as needed)
    if (empty($username) || empty($password) || empty($email) || empty($first_name) || empty($last_name)) {
        $js_code_to_execute = "showCustomAlert('Please fill in all required fields.');";
    } else {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $user_type = 'employee'; // Fixed user type for this page

        // Start a transaction for atomicity
        $conn->begin_transaction();

        try {
            // 1. Insert into 'user' table
            $stmt_user = $conn->prepare("INSERT INTO user (username, password, email, user_type) VALUES (?, ?, ?, ?)");
            if (!$stmt_user) {
                throw new Exception("Failed to prepare user insertion statement: " . htmlspecialchars($conn->error));
            }
            $stmt_user->bind_param("ssss", $username, $hashed_password, $email, $user_type);

            if (!$stmt_user->execute()) {
                // Check for duplicate username/email error
                if ($conn->errno == 1062) { // MySQL error code for duplicate entry
                    throw new Exception("Username or Email already exists. Please choose a different one.");
                } else {
                    throw new Exception("Error adding user: " . htmlspecialchars($stmt_user->error));
                }
            }
            $new_user_id = $stmt_user->insert_id; // Get the auto-generated user_id
            $stmt_user->close();

            // 2. Insert into 'employee' table using the new_user_id
            // NEW: Added hire_date and job_title columns
            $stmt_employee = $conn->prepare("INSERT INTO employee (user_id, first_name, last_name, phone, hire_date, job_title) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt_employee) {
                throw new Exception("Failed to prepare employee insertion statement: " . htmlspecialchars($conn->error));
            }
            // NEW: Added 'ss' for hire_date and job_title in bind_param
            $stmt_employee->bind_param("isssss", $new_user_id, $first_name, $last_name, $phone, $hire_date, $job_title);

            if (!$stmt_employee->execute()) {
                throw new Exception("Error adding employee details: " . htmlspecialchars($stmt_employee->error));
            }
            $stmt_employee->close();

            $conn->commit(); // Commit transaction if all successful
            $js_code_to_execute = "showCustomAlert('Employee " . htmlspecialchars($username) . " added successfully!', 'viewEmployee.php');";

        } catch (Exception $e) {
            $conn->rollback(); // Rollback on error
            error_log("Add employee transaction failed: " . $e->getMessage());
            $js_code_to_execute = "showCustomAlert('Failed to add employee: " . $e->getMessage() . "');";
        } finally {
            // Close connection
            if (isset($conn) && $conn instanceof mysqli) {
                $conn->close();
            }
        }
    }
}

// Close connection if it's still open and not handled by finally block (e.g., on initial page load)
if (isset($conn) && $conn instanceof mysqli && $conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Add Employee</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php
    // Set the root path for navigation links
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php'; // Include the centralized navigation
    ?>

    <main class="content-container">
        <h2>Add New Employee</h2>
        <form method="post" action="addEmployee.php">
            <input type="hidden" name="add_employee" value="1">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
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
                <input type="tel" id="phone" name="phone">
            </div>
            <div class="form-group">
                <label for="hire_date">Hire Date:</label>
                <input type="date" id="hire_date" name="hire_date">
            </div>
            <div class="form-group">
                <label for="job_title">Job Title:</label>
                <input type="text" id="job_title" name="job_title">
            </div>
            <button type="submit">Add Employee</button>
        </form>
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
