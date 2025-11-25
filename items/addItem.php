<?php
// This page allows Admins and Employees to add new library items and their initial copies.

// Define allowed roles for this page
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$js_code_to_execute = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from POST object
    $title = $_POST['title'];
    $type = $_POST['type'];
    $author = $_POST['author'];
    $genre = $_POST['genre'];
    $publish_date = $_POST['publish_date'];
    $num_initial_copies = intval($_POST['num_initial_copies']);
    $initial_copy_condition = $_POST['initial_copy_condition'];

    if ($num_initial_copies <= 0) {
        $js_code_to_execute = "showCustomAlert('Number of initial copies must be at least 1.');";
    } else {
        $conn->begin_transaction(); // Start transaction for item and copies

        try {
            // 1. Insert the new item
            $stmt_item = $conn->prepare("INSERT INTO items (title, type, author, genre, publish_date) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt_item) {
                throw new Exception("Database error during item insertion preparation: " . htmlspecialchars($conn->error));
            }
            $stmt_item->bind_param("sssss", $title, $type, $author, $genre, $publish_date);
            if (!$stmt_item->execute()) {
                throw new Exception("Error adding item: " . htmlspecialchars($stmt_item->error));
            }
            $new_item_id = $conn->insert_id;
            $stmt_item->close();

            // 2. Insert initial copies for the new item
            $stmt_copy = $conn->prepare("INSERT INTO copy (item_id, copy_condition, checkout_status) VALUES (?, ?, FALSE)");
            if (!$stmt_copy) {
                throw new Exception("Database error during copy insertion preparation: " . htmlspecialchars($conn->error));
            }
            for ($i = 0; $i < $num_initial_copies; $i++) {
                $stmt_copy->bind_param("is", $new_item_id, $initial_copy_condition);
                if (!$stmt_copy->execute()) {
                    throw new Exception("Error adding copy " . ($i + 1) . ": " . htmlspecialchars($stmt_copy->error));
                }
            }
            $stmt_copy->close();

            $conn->commit(); // Commit transaction
            $js_code_to_execute = "showCustomAlert('Item and " . $num_initial_copies . " copy(ies) added successfully!', 'viewItem.php');";

        } catch (Exception $e) {
            $conn->rollback(); // Rollback on error
            $js_code_to_execute = "showCustomAlert('Failed to add item and copies: " . $e->getMessage() . "');";
        }
    }
}

// Close connection once at the very end of the script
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
    <title>Public Library - Add Item</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>



    <main class="content-container">
        <h2>Add New Library Item and Initial Copies</h2>
        <form method="post" action="addItem.php">
            <div class="form-group">
                <label for="title">Title:</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="type">Type:</label>
                <select id="type" name="type" required>
                    <option value="">Select Type</option>
                    <option value="book">Book</option>
                    <option value="audiobook">Audiobook</option>
                    <option value="music">Music</option>
                    <option value="film">Film</option>
                </select>
            </div>
            <div class="form-group">
                <label for="author">Author:</label>
                <input type="text" id="author" name="author" required>
            </div>
            <div class="form-group">
                <label for="genre">Genre:</label>
                <input type="text" id="genre" name="genre" required>
            </div>
            <div class="form-group">
                <label for="publish_date">Publish Date:</label>
                <input type="date" id="publish_date" name="publish_date">
            </div>
            <hr>
            <h3>Initial Copies Details:</h3>
            <div class="form-group">
                <label for="num_initial_copies">Number of Initial Copies:</label>
                <input type="number" id="num_initial_copies" name="num_initial_copies" min="1" value="1" required>
            </div>
            <div class="form-group">
                <label for="initial_copy_condition">Initial Condition:</label>
                <select id="initial_copy_condition" name="initial_copy_condition" required>
                    <option value="New">New</option>
                    <option value="Good">Good</option>
                    <option value="Fair">Fair</option>
                    <option value="Damaged">Damaged</option>
                </select>
            </div>
            <button type="submit">Add Item & Copies</button>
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