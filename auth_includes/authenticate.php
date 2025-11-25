<?php
// This file handles the login processing. It should NOT have any HTML form.

session_start(); // MUST be the very first thing in your PHP file

require_once 'db_login.php'; // Your database credentials
require_once 'user.php';     // Your User class
require_once 'sanitize.php'; // Your sanitization function

$conn = new mysqli($hn, $un, $pw, $db);
if ($conn->connect_error) die($conn->connect_error);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php"); // Redirect to login page if accessed directly
    exit();
}

if (isset($_POST['username']) && isset($_POST['password'])) {

    $tmp_username = sanitize($conn, $_POST['username']);
    $tmp_password = $_POST['password'];

    $stmt = $conn->prepare("SELECT password FROM user WHERE username = ?");
    if (!$stmt) {
        $_SESSION['login_error'] = "Database error during login preparation.";
        header("Location: ../index.php");
        exit();
    }
    $stmt->bind_param("s", $tmp_username);
    $stmt->execute();
    $result = $stmt->get_result();

    $passwordFromDB = "";
    if ($result->num_rows > 0) {
        $row = $result->fetch_array(MYSQLI_ASSOC);
        $passwordFromDB = $row['password'];
    }
    $stmt->close();

    if (password_verify($tmp_password, $passwordFromDB)) {
        $_SESSION = array(); // Clear all existing session variables
        session_regenerate_id(true); // Generate a new session ID for security

        $user = new User($tmp_username);

        if ($user->getUserType() === null || $user->getUserType() === '') {
            $_SESSION['login_error'] = "User account found, but user type is missing. Please contact support or check database.";
            header("Location: ../index.php");
            exit();
        }

        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $user->user_id;
        $_SESSION['user_type'] = $user->getUserType();
        $_SESSION['username'] = $user->username;

        // --- NEW LOGIC FOR EMPLOYEE DETAILS CHECK ---
        if ($_SESSION['user_type'] === 'employee') {
            // Check if employee details already exist in the 'employee' table
            $checkEmployeeStmt = $conn->prepare("SELECT COUNT(*) FROM employee WHERE user_id = ?");
            if (!$checkEmployeeStmt) {
                error_log("Failed to prepare employee details check: " . $conn->error);
                header("Location: ../home.php"); // Fallback to home if DB error
                exit();
            }
            $checkEmployeeStmt->bind_param("i", $_SESSION['user_id']);
            $checkEmployeeStmt->execute();
            $checkEmployeeResult = $checkEmployeeStmt->get_result();
            $employeeDetailsExist = ($checkEmployeeResult->fetch_row()[0] > 0);
            $checkEmployeeStmt->close();

            if (!$employeeDetailsExist) {
                // If employee details are missing, redirect to the addEmployee.php page
                header("Location: ../employee/addEmployee.php"); // Assuming 'employee' folder
                exit();
            }
        }
        // --- END NEW EMPLOYEE LOGIC ---

        // --- EXISTING LOGIC FOR MEMBER DETAILS CHECK ---
        if ($_SESSION['user_type'] === 'member') {
            $checkMemberStmt = $conn->prepare("SELECT COUNT(*) FROM member WHERE user_id = ?");
            if (!$checkMemberStmt) {
                error_log("Failed to prepare member details check: " . $conn->error);
                header("Location: ../home.php");
                exit();
            }
            $checkMemberStmt->bind_param("i", $_SESSION['user_id']);
            $checkMemberStmt->execute();
            $checkMemberResult = $checkMemberStmt->get_result();
            $memberDetailsExist = ($checkMemberResult->fetch_row()[0] > 0);
            $checkMemberStmt->close();

            if (!$memberDetailsExist) {
                header("Location: ../member/addMember.php");
                exit();
            }
        }
        // --- END EXISTING MEMBER LOGIC ---

        header("Location: ../home.php"); // Redirect to home.php if all checks pass or not a special type
        exit();
    } else {
        $_SESSION['login_error'] = "Invalid username or password. Please try again.";
        header("Location: ../index.php");
        exit();
    }
} else {
    $_SESSION['login_error'] = "Please enter both username and password.";
    header("Location: ../index.php");
    exit();
}

$conn->close();
?>
