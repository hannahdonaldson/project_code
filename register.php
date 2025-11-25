<?php
// This page allows a new user to register as a member.

// No session check needed for this page, as it's for public registration.
// We only need the database connection.
require_once 'auth_includes/db_login.php'; // Provides $conn

$js_code_to_execute = '';

// Get today's date in YYYY-MM-DD format for pre-filling the form
$today_date = date('Y-m-d');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $email = trim($_POST['email']);

    // Member-specific fields
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $street = trim($_POST['address'] ?? ''); // Use 'address' from form, map to 'street' column
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $ZIP = trim($_POST['zip'] ?? ''); // Use 'zip' from form, map to 'ZIP' column
    $start_date = trim($_POST['start_date'] ?? $today_date); // Get from form, or default to today if not present

    // Basic validation: Ensure all required fields for a member are filled
    if (empty($username) || empty($password) || empty($email) || empty($first_name) || empty($last_name) || empty($street) || empty($city) || empty($state) || empty($ZIP) || empty($start_date)) {
        $js_code_to_execute = "showCustomAlert('Please fill in all required fields (Username, Password, Email, First Name, Last Name, Address, City, State, ZIP, Start Date).');";
    } else {
        // Start a transaction for atomicity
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
            $user_type = 'member'; // New registrations are always members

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

            // Insert into member table with all details, including start_date
            $stmt_member = $conn->prepare("INSERT INTO member (user_id, first_name, last_name, phone, street, city, state, ZIP, start_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt_member) {
                throw new Exception("Error preparing member insert: " . $conn->error);
            }
            // Adjusted parameter binding to include start_date (s for string/date)
            $stmt_member->bind_param("issssssss", $new_user_id, $first_name, $last_name, $phone,
                                     $street, $city, $state, $ZIP, $start_date);
            if (!$stmt_member->execute()) {
                throw new Exception("Error inserting member details: " . $stmt_member->error);
            }
            $stmt_member->close();

            // Commit the transaction if all inserts were successful
            $conn->commit();
            $js_code_to_execute = "showCustomAlert('Registration successful! Please log in.', 'index.php');";

        } catch (Exception $e) {
            // Rollback the transaction on any error
            $conn->rollback();
            $js_code_to_execute = "showCustomAlert('Registration failed: " . htmlspecialchars($e->getMessage()) . "');";
        }
    }
}

// Close connection at the very end, after all operations
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Register</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Custom Navbar for public pages (Login/Register only) -->
    <header class="navbar">
        <div class="logo">
            <h1>Public Library</h1>
        </div>
        <nav>
            <ul>
                <li><a href="index.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
            </ul>
        </nav>
    </header>

    <main class="login-container"> <!-- Using login-container for consistent styling -->
        <h2>Register New Member Account</h2>
        <p>Fill out the form below to create your library member account.</p>

        <form method="POST" action="register.php">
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
                <label for="address">Address:</label>
                <input type="text" id="address" name="address" required>
            </div>
            <div class="form-group">
                <label for="city">City:</label>
                <input type="text" id="city" name="city" required>
            </div>
            <div class="form-group">
                <label for="state">State:</label>
                <input type="text" id="state" name="state" required>
            </div>
            <div class="form-group">
                <label for="zip">ZIP:</label>
                <input type="text" id="zip" name="zip" required>
            </div>
            <div class="form-group">
                <label for="start_date">Member Since Date:</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($today_date); ?>" required>
            </div>

            <button type="submit">Register Account</button>
        </form>
        <p class="register-link">Already have an account? <a href="index.php">Login here</a></p>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Public Library System. All rights reserved.</p>
    </footer>

    <!-- Custom Alert/Confirm Modals (These are consistent across all pages) -->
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
    </script>
</body>
</html>
