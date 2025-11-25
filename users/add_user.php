<?php
// This page allows an admin to add a new user (member or employee).

// Define allowed roles for this page
$page_roles = array('admin');

require_once '../auth_includes/checksession.php';
require_once '../auth_includes/db_login.php'; // Provides $conn

$js_code_to_execute = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $email = trim($_POST['email']);
    // CRITICAL FIX: user_type is now expected from the form, with a default for safety
    $user_type = $_POST['user_type'] ?? ''; // Get from form, default to empty string if not set

    // Common fields for both member and employee
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Member Specific Fields (using 'address' for form, 'street' for DB)
    $street = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $ZIP = trim($_POST['zip'] ?? ''); // Using 'zip' for form, 'ZIP' for DB
    $start_date = trim($_POST['start_date'] ?? date('Y-m-d')); // Auto-set to today if not provided

    // Employee Specific Fields
    $hire_date = trim($_POST['hire_date'] ?? '');
    $job_title = trim($_POST['job_title'] ?? '');

    // Basic validation
    if (empty($username) || empty($password) || empty($email) || empty($user_type)) {
        $js_code_to_execute = "showCustomAlert('Please fill in all required fields (Username, Password, Email, User Type).');";
    } else {
        // Additional validation based on user type
        if ($user_type === 'member' && (empty($first_name) || empty($last_name) || empty($street) || empty($city) || empty($state) || empty($ZIP) || empty($start_date))) {
            $js_code_to_execute = "showCustomAlert('Please fill in all required member details (First Name, Last Name, Address, City, State, ZIP, Start Date).');";
        } elseif ($user_type === 'employee' && (empty($first_name) || empty($last_name) || empty($hire_date) || empty($job_title))) {
            $js_code_to_execute = "showCustomAlert('Please fill in all required employee details (First Name, Last Name, Hire Date, Job Title).');";
        } else {
            // Start a transaction
            $conn->begin_transaction();

            try {
                // Check if username or email already exists
                $stmt_check = $conn->prepare("SELECT user_id FROM `user` WHERE username = ? OR email = ?");
                if (!$stmt_check) {
                    throw new Exception("Error preparing user check: " . $conn->error);
                }
                $stmt_check->bind_param("ss", $username, $email);
                $stmt_check->execute();
                $stmt_check->store_result();

                if ($stmt_check->num_rows > 0) {
                    throw new Exception("Username or Email already exists. Please choose another.");
                }
                $stmt_check->close();

                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert into user table
                $stmt_user = $conn->prepare("INSERT INTO `user` (username, password, email, user_type) VALUES (?, ?, ?, ?)");
                if (!$stmt_user) {
                    throw new Exception("Error preparing user insert: " . $conn->error);
                }
                $stmt_user->bind_param("ssss", $username, $hashed_password, $email, $user_type);
                if (!$stmt_user->execute()) {
                    throw new Exception("Error inserting user: " . $stmt_user->error);
                }
                $new_user_id = $conn->insert_id;
                $stmt_user->close();

                // Insert into member or employee table
                if ($user_type === 'member') {
                    $stmt_member = $conn->prepare("INSERT INTO member (user_id, first_name, last_name, phone, street, city, state, ZIP, start_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if (!$stmt_member) {
                        throw new Exception("Error preparing member insert: " . $conn->error);
                    }
                    $stmt_member->bind_param("issssssss", $new_user_id, $first_name, $last_name, $phone,
                                             $street, $city, $state, $ZIP, $start_date);
                    if (!$stmt_member->execute()) {
                        throw new Exception("Error inserting member details: " . $stmt_member->error);
                    }
                    $stmt_member->close();
                } elseif ($user_type === 'employee') {
                    $stmt_employee = $conn->prepare("INSERT INTO employee (user_id, first_name, last_name, phone, hire_date, job_title) VALUES (?, ?, ?, ?, ?, ?)");
                    if (!$stmt_employee) {
                        throw new Exception("Error preparing employee insert: " . $conn->error);
                    }
                    $stmt_employee->bind_param("isssss", $new_user_id, $first_name, $last_name, $phone,
                                               $hire_date, $job_title);
                    if (!$stmt_employee->execute()) {
                        throw new Exception("Error inserting employee details: " . $stmt_employee->error);
                    }
                    $stmt_employee->close();
                }

                // Commit the transaction if all inserts were successful
                $conn->commit();
                $js_code_to_execute = "showCustomAlert('User registered successfully!', 'view_users.php');";

            } catch (Exception $e) {
                // Rollback the transaction on any error
                $conn->rollback();
                $js_code_to_execute = "showCustomAlert('Registration failed: " . htmlspecialchars($e->getMessage()) . "');";
            }
        }
    }
}

// Close connection at the very end, after all operations
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

// Get user_type from session if available, otherwise default for form display
$user_type = $_SESSION['user_type'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Add New Member</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php'; // Keep nav for admin pages
    ?>

    <main class="content-container">
        <h2>Add New User</h2>
        <p>Create a new member or employee account.</p>

        <form method="post" action="add_user.php">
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
                <label for="user_type">User Type:</label>
                <select id="user_type" name="user_type" onchange="toggleUserTypeFields()" required>
                    <option value="">Select User Type</option>
                    <option value="member" selected>Member</option> <!-- Default to Member -->
                    <option value="employee">Employee</option>
                    <option value="admin">Admin</option> <!-- Admins can also be created by other admins -->
                </select>
            </div>

            <!-- Common Fields -->
            <div class="form-group common-fields">
                <label for="first_name">First Name:</label>
                <input type="text" id="first_name" name="first_name">
            </div>
            <div class="form-group common-fields">
                <label for="last_name">Last Name:</label>
                <input type="text" id="last_name" name="last_name">
            </div>
            <div class="form-group common-fields">
                <label for="phone">Phone:</label>
                <input type="tel" id="phone" name="phone">
            </div>

            <!-- Member Specific Fields -->
            <div id="member-fields" style="display: block;"> <!-- Initially visible as 'member' is default -->
                <h3>Member Details</h3>
                <div class="form-group">
                    <label for="address">Address:</label>
                    <input type="text" id="address" name="address">
                </div>
                <div class="form-group">
                    <label for="city">City:</label>
                    <input type="text" id="city" name="city">
                </div>
                <div class="form-group">
                    <label for="state">State:</label>
                    <input type="text" id="state" name="state">
                </div>
                <div class="form-group">
                    <label for="zip">ZIP:</label>
                    <input type="text" id="zip" name="zip">
                </div>
                <div class="form-group">
                    <label for="start_date">Member Since Date:</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>

            <!-- Employee Specific Fields -->
            <div id="employee-fields" style="display: none;">
                <h3>Employee Details</h3>
                <div class="form-group">
                    <label for="hire_date">Hire Date:</label>
                    <input type="date" id="hire_date" name="hire_date">
                </div>
                <div class="form-group">
                    <label for="job_title">Job Title:</label>
                    <input type="text" id="job_title" name="job_title">
                </div>
            </div>

            <button type="submit">Add User</button>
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

        function toggleUserTypeFields() {
            const userType = document.getElementById('user_type').value;
            const memberFields = document.getElementById('member-fields');
            const employeeFields = document.getElementById('employee-fields');

            if (userType === 'member') {
                memberFields.style.display = 'block';
                employeeFields.style.display = 'none';
            } else if (userType === 'employee') {
                memberFields.style.display = 'none';
                employeeFields.style.display = 'block';
            } else { // Handles "Select Type" option
                memberFields.style.display = 'none';
                employeeFields.style.display = 'none';
            }
        }

        // Call on page load to set initial state based on any pre-selected value
        document.addEventListener('DOMContentLoaded', function() {
            toggleUserTypeFields(); // Ensures correct fields are shown on load
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>
