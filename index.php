<?php
// This is now your main entry point and login page, displaying the login form.

session_start(); // Start the session at the very beginning

// Include necessary files for database connection, user class, and sanitization
// These are needed only if you process the form directly on this page,
// but since authenticate.php handles submission, you only need them for error messages.
// For simplicity, let's keep them if you display error messages from session.
require_once 'auth_includes/db_login.php'; // Your database credentials
require_once 'auth_includes/user.php';     // Your User class
require_once 'auth_includes/sanitize.php'; // Your sanitization function
// $nav_root_path = ''; // This file is at the root
// require_once 'auth_includes/nav.php';

// Check for any login error messages passed via session from authenticate.php
$login_error_message = '';
if (isset($_SESSION['login_error'])) {
    $login_error_message = $_SESSION['login_error'];
    unset($_SESSION['login_error']); // Clear the error message after displaying
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Login</title>
    <link rel="stylesheet" href="css/style.css"> <!-- Path to your main CSS -->
    <style>
        /* Specific styling for the login page */
        .login-container {
            width: 350px;
            margin: 100px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .login-container h2 {
            color: #0056b3;
            margin-bottom: 25px;
        }

        .login-container p.error-message {
            color: #dc3545; /* Red for errors */
            margin-bottom: 15px;
            font-weight: bold;
        }

        /* Form Group Styling (used for login and user CRUD forms) */
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-group input[type="text"],
        .form-group input[type="password"],
        .form-group input[type="email"],
        .form-group select {
            width: calc(100% - 20px); /* Account for padding */
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            box-sizing: border-box; /* Include padding in width */
        }

        /* Button Styling */
        button[type="submit"] {
            width: 100%;
            padding: 12px;
            background-color: #007bff; /* Blue */
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button[type="submit"]:hover {
            background-color: #0056b3; /* Darker blue on hover */
        }

        .login-container p {
            margin-top: 20px;
            font-size: 0.9rem;
        }

        .login-container p a {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }

        .login-container p a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="logo">
            <h1>Public Library</h1>
        </div>
        <nav>
            <ul>
                <!-- Only Login and Register links before login -->
                <li><a href="index.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
            </ul>
        </nav>
    </header>

    <main class="content-container">
        <div class="login-container">
            <h2>Public Library Login</h2>
            <?php if (!empty($login_error_message)): ?>
                <p class="error-message"><?php echo htmlspecialchars($login_error_message); ?></p>
            <?php endif; ?>
            <!-- Form action now points to authenticate.php -->
            <form action="auth_includes/authenticate.php" method="POST">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit">Login</button>
            </form>
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> Public Library System. All rights reserved.</p>
    </footer>
</body>
</html>