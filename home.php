<?php
// This is your new main dashboard page after successful login

// Define allowed roles for this page.
$page_roles = array('admin', 'employee', 'member');

// Path from project_code/ to project_code/auth_includes/checksession.php
require_once 'auth_includes/checksession.php';
require_once 'auth_includes/db_login.php'; // Include db_login to get $conn object

// Initialize variables for counts
$total_books = 0;
$active_members = 0;
$items_checked_out = 0;

// Fetch dynamic data from the database
if ($conn) {
    // 1. Total Books (count of distinct items)
    $query_total_books = "SELECT COUNT(DISTINCT item_id) AS count FROM items";
    $result_total_books = $conn->query($query_total_books);
    if ($result_total_books && $row = $result_total_books->fetch_assoc()) {
        $total_books = $row['count'];
    }

    // 2. Active Members (count of users with 'member' role)
    $query_active_members = "SELECT COUNT(user_id) AS count FROM member";
    $result_active_members = $conn->query($query_active_members);
    if ($result_active_members && $row = $result_active_members->fetch_assoc()) {
        $active_members = $row['count'];
    }

    // 3. Items Checked Out (count of checkouts with status 'checked_out' or 'overdue')
    $query_items_checked_out = "SELECT COUNT(checkout_id) AS count FROM checkout WHERE status IN ('checked_out', 'overdue')";
    $result_items_checked_out = $conn->query($query_items_checked_out);
    if ($result_items_checked_out && $row = $result_items_checked_out->fetch_assoc()) {
        $items_checked_out = $row['count'];
    }

    // Close database connection
    $conn->close();
} else {
    // Handle database connection error if $conn is not set
    error_log("Database connection failed in home.php");
}

// At this point, if checksession.php didn't redirect, the user is authenticated.
// You can access $_SESSION['user_id'], $_SESSION['username'], $_SESSION['user_type'] here.
$user_type = $_SESSION['user_type'] ?? ''; // Get the user type for conditional rendering
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - Home</title>
    <link rel="stylesheet" href="css/style.css"> <!-- Path to your main CSS -->
    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php
    // Set the root path for navigation links
    $nav_root_path = ''; // This file is at the root of project_code
    require_once 'auth_includes/nav.php'; // Include the centralized navigation
    ?>

    <main class="content-container">
        <!-- New Hero Section -->
        <section class="hero-section">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
            <p>Your gateway to knowledge and community. Explore our vast collection or manage your account with ease.</p>
            <?php if ($user_type === 'member'): ?>
                <a href="items/viewItem.php" class="hero-button">Browse Books Now</a>
            <?php elseif ($user_type === 'employee' || $user_type === 'admin'): ?>
                <a href="items/viewCheckouts.php" class="hero-button">Manage Checkouts</a>
            <?php endif; ?>
        </section>

        <section class="quick-links">
            <h3>Quick Actions</h3>
            <ul>
                <?php if ($user_type === 'admin' || $user_type === 'employee'): ?>
                    <li><a href="users/view_users.php">Manage Users</a></li>
                    <li><a href="items/addItem.php">Add New Item</a></li>
                <?php endif; ?>
                <li><a href="items/viewItem.php">Browse Books</a></li>
                <?php if ($user_type === 'member'): ?>
                    <li><a href="items/viewCheckouts.php">View My Checkouts</a></li>
                <?php elseif ($user_type === 'admin' || $user_type === 'employee'): ?>
                    <li><a href="items/viewCheckouts.php">View All Checkouts</a></li>
                <?php endif; ?>
            </ul>
        </section>

        <section class="system-overview">
            <h3>System Overview</h3>
            <div class="overview-cards">
                <div class="card">
                    <h4>Total Books</h4>
                    <p><?php echo htmlspecialchars($total_books); ?></p>
                </div>
                <div class="card">
                    <h4>Total Members</h4>
                    <p><?php echo htmlspecialchars($active_members); ?></p>
                </div>
                <div class="card">
                    <h4>Items Checked Out</h4>
                    <p><?php echo htmlspecialchars($items_checked_out); ?></p>
                </div>
            </div>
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
        let confirmCallback = null;

        function showCustomAlert(message) {
            document.getElementById('custom-alert-message').innerText = message;
            document.getElementById('custom-alert-modal').style.display = 'block';
        }

        function hideCustomAlert() {
            document.getElementById('custom-alert-modal').style.display = 'none';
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
