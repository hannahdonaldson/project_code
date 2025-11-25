<?php
// This page allows Admins and Employees to add new copies for an existing item.

// Define allowed roles for this page
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$item_id = null;
$item_title = '';
$js_code_to_execute = '';

// Get item_id from GET parameter
if (isset($_GET['item_id'])) {
    $item_id = htmlspecialchars($_GET['item_id']);

    // Fetch item title to display for context
    $stmt = $conn->prepare("SELECT title FROM items WHERE item_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $item_data = $result->fetch_assoc();
            $item_title = $item_data['title'];
        } else {
            $js_code_to_execute = "showCustomAlert('Item not found.', '../items/viewItem.php');";
            $item_id = null; // Invalidate if item not found
        }
        $stmt->close();
    } else {
        $js_code_to_execute = "showCustomAlert('Database error fetching item details: " . htmlspecialchars($conn->error) . "');";
        $item_id = null;
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // If no item_id is provided on initial GET request
    $js_code_to_execute = "showCustomAlert('No Item ID provided. Please select an item to add copies for.', '../items/viewItem.php');";
}


// Handle form submission for adding copies
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_copies']) && $item_id !== null) {
    $copy_condition = $_POST['copy_condition'];
    $num_copies = intval($_POST['num_copies']);

    if ($num_copies <= 0) {
        $js_code_to_execute = "showCustomAlert('Number of copies must be at least 1.');";
    } else {
        $insert_success = true;
        $conn->begin_transaction(); // Start transaction for multiple inserts

        $stmt = $conn->prepare("INSERT INTO copy (item_id, copy_condition, checkout_status) VALUES (?, ?, FALSE)");
        if (!$stmt) {
            $js_code_to_execute = "showCustomAlert('Database error during copy insertion preparation: " . htmlspecialchars($conn->error) . "');";
            $insert_success = false;
        } else {
            for ($i = 0; $i < $num_copies; $i++) {
                $stmt->bind_param("is", $item_id, $copy_condition);
                if (!$stmt->execute()) {
                    $js_code_to_execute = "showCustomAlert('Error adding copy " . ($i + 1) . ": " . htmlspecialchars($stmt->error) . "');";
                    $insert_success = false;
                    break; // Exit loop on first error
                }
            }
            $stmt->close();
        }

        if ($insert_success) {
            $conn->commit(); // Commit transaction
            $js_code_to_execute = "showCustomAlert('" . $num_copies . " copy(ies) added successfully for " . htmlspecialchars($item_title) . "!', 'viewCopy.php?item_id=" . $item_id . "');";
        } else {
            $conn->rollback(); // Rollback on error
            // Error message already set by previous showCustomAlert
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
    <title>Public Library - Add Copies</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>


    <main class="content-container">
        <h2>Add Copies for "<?php echo htmlspecialchars($item_title); ?>" (Item ID: <?php echo htmlspecialchars($item_id); ?>)</h2>
        <?php if ($item_id !== null): ?>
            <form method="post" action="addCopy.php?item_id=<?php echo htmlspecialchars($item_id); ?>">
                <input type="hidden" name="add_copies" value="1">
                <div class="form-group">
                    <label for="copy_condition">Condition:</label>
                    <select id="copy_condition" name="copy_condition" required>
                        <option value="New">New</option>
                        <option value="Good">Good</option>
                        <option value="Fair">Fair</option>
                        <option value="Damaged">Damaged</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="num_copies">Number of Copies to Add:</label>
                    <input type="number" id="num_copies" name="num_copies" min="1" value="1" required>
                </div>
                <button type="submit">Add Copies</button>
            </form>
        <?php else: ?>
            <p>Please select an item from the <a href="../items/viewItem.php">Item Rentals</a> page to add copies.</p>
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
