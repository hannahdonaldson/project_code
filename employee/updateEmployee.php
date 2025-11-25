<?php
// This page allows updating employee details.

// Define allowed roles for this page.
// Admins can update any employee. An 'employee' can only update their own profile.
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$employee_data = null;
$user_id_to_update = null;
$js_code_to_execute = '';

// Handle form submission for updating employee
if (isset($_POST['update_employee'])) {
    $user_id_to_update = $_POST['user_id']; // Hidden input from form
    $username = $_POST['username'];
    $email = $_POST['email'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $hire_date = $_POST['hire_date']; // NEW FIELD
    $job_title = $_POST['job_title']; // NEW FIELD
    $password = $_POST['password']; // New password, if provided

    // Security check: Ensure logged-in employee can only update their own profile
    if ($_SESSION['user_type'] === 'employee' && $_SESSION['user_id'] != $user_id_to_update) {
        $js_code_to_execute = "showCustomAlert('Access Denied: You can only update your own profile.', 'viewEmployee.php');";
        // Close connection and exit if unauthorized
        if (isset($conn) && $conn instanceof mysqli) { $conn->close(); }
        exit();
    }

    // Start building the SQL query and parameters for 'user' table
    $sql_user = "UPDATE user SET username = ?, email = ?";
    $params_user = "ss";
    $param_values_user = [&$username, &$email];

    // Add password to update if it's not empty
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql_user .= ", password = ?";
        $params_user .= "s";
        $param_values_user[] = &$hashedPassword;
    }
    $sql_user .= " WHERE user_id = ?";
    $params_user .= "i";
    $param_values_user[] = &$user_id_to_update;

    // Build the SQL query and parameters for 'employee' table
    // NEW: Added hire_date and job_title
    $sql_employee = "UPDATE employee SET first_name = ?, last_name = ?, phone = ?, hire_date = ?, job_title = ? WHERE user_id = ?";
    $params_employee = "sssssi"; // NEW: Added 'ss' for hire_date and job_title
    $param_values_employee = [&$first_name, &$last_name, &$phone, &$hire_date, &$job_title, &$user_id_to_update]; // NEW: Added hire_date and job_title

    // Start transaction
    $conn->begin_transaction();

    try {
        // Update 'user' table
        $stmt_user = $conn->prepare($sql_user);
        if (!$stmt_user) {
            throw new Exception("Failed to prepare user update statement: " . htmlspecialchars($conn->error));
        }
        $stmt_user->bind_param($params_user, ...$param_values_user);
        if (!$stmt_user->execute()) {
            // Check for duplicate username/email error
            if ($conn->errno == 1062) {
                throw new Exception("Username or Email already exists. Please choose a different one.");
            } else {
                throw new Exception("Error updating user details: " . htmlspecialchars($stmt_user->error));
            }
        }
        $stmt_user->close();

        // Update 'employee' table
        $stmt_employee = $conn->prepare($sql_employee);
        if (!$stmt_employee) {
            throw new Exception("Failed to prepare employee update statement: " . htmlspecialchars($conn->error));
        }
        $stmt_employee->bind_param($params_employee, ...$param_values_employee);
        if (!$stmt_employee->execute()) {
            throw new Exception("Error updating employee details: " . htmlspecialchars($stmt_employee->error));
        }
        $stmt_employee->close();

        $conn->commit(); // Commit transaction
        $js_code_to_execute = "showCustomAlert('Employee details updated successfully!', 'viewEmployee.php');";

    } catch (Exception $e) {
        $conn->rollback(); // Rollback on error
        error_log("Update employee transaction failed: " . $e->getMessage());
        $js_code_to_execute = "showCustomAlert('Failed to update employee: " . $e->getMessage() . "');";
    } finally {
        // Close connection
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    }
}

// Fetch employee data if user_id is provided in GET (for initial form load)
if (isset($_GET['user_id'])) {
    $user_id_to_update = intval($_GET['user_id']);

    // Security check: Ensure logged-in employee can only view/update their own profile
    if ($_SESSION['user_type'] === 'employee' && $_SESSION['user_id'] != $user_id_to_update) {
        $js_code_to_execute = "showCustomAlert('Access Denied: You can only view/update your own profile.', 'viewEmployee.php');";
        // Close connection and exit if unauthorized
        if (isset($conn) && $conn instanceof mysqli) { $conn->close(); }
        exit();
    }

    // Fetch employee data along with user data (username, email)
    // NEW: Select hire_date and job_title
    $stmt = $conn->prepare("SELECT e.*, u.username, u.email FROM employee e JOIN user u ON e.user_id = u.user_id WHERE e.user_id = ?");
    if (!$stmt) {
        $js_code_to_execute = "showCustomAlert('Database error fetching employee data for update: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("i", $user_id_to_update);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $employee_data = $result->fetch_assoc();
        } else {
            $js_code_to_execute = "showCustomAlert('Employee not found.', 'viewEmployee.php');";
        }
        $stmt->close();
    }
} else {
    // If no user_id is provided, redirect to view all employees
    header('Location: viewEmployee.php');
    exit();
}

// Close connection if it's still open and not handled by finally block
if (isset($conn) && $conn instanceof mysqli && $conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Update Employee</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php
    // Set the root path for navigation links
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php'; // Include the centralized navigation
    ?>

    <main class="content-container">
        <h2>Update Employee Details</h2>
        <?php if ($employee_data): ?>
            <form method="post" action="updateEmployee.php">
                <input type="hidden" name="update_employee" value="1">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($employee_data['user_id']); ?>">

                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($employee_data['username']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($employee_data['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">New Password (leave blank to keep current):</label>
                    <input type="password" id="password" name="password">
                    <small>Leave blank if you don't want to change the password.</small>
                </div>
                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($employee_data['first_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name:</label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($employee_data['last_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($employee_data['phone']); ?>">
                </div>
                <div class="form-group">
                    <label for="hire_date">Hire Date:</label>
                    <input type="date" id="hire_date" name="hire_date" value="<?php echo htmlspecialchars($employee_data['hire_date']); ?>">
                </div>
                <div class="form-group">
                    <label for="job_title">Job Title:</label>
                    <input type="text" id="job_title" name="job_title" value="<?php echo htmlspecialchars($employee_data['job_title']); ?>">
                </div>
                <button type="submit">Update Employee</button>
            </form>
        <?php else: ?>
            <p>No employee data to display. Please return to the <a href="viewEmployee.php">Employees list</a>.</p>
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
