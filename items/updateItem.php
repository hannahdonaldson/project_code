<?php
// This page allows Admins and Employees to update library item metadata.
// Quantity and availability are managed via individual copies.

// Define allowed roles for this page
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$item_data = null;
$item_id_to_update = null;
$js_code_to_execute = '';

// Handle form submission for updating item (POST request)
if(isset($_POST['update_item'])) {
    $item_id_to_update = $_POST['item_id'];
    $title = $_POST['title'];
    $type = $_POST['type'];
    $author = $_POST['author'];
    $genre = $_POST['genre'];
    $publish_date = $_POST['publish_date'];

    $query = "UPDATE items SET title=?, type=?, author=?, genre=?, publish_date=? WHERE item_id=?";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        $js_code_to_execute = "showCustomAlert('Database error during update preparation: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("sssssi", $title, $type, $author, $genre, $publish_date, $item_id_to_update);

        if ($stmt->execute()) {
            $js_code_to_execute = "showCustomAlert('Item metadata updated successfully!', 'viewItem.php');";
        } else {
            $js_code_to_execute = "showCustomAlert('Error updating item metadata: " . htmlspecialchars($stmt->error) . "');";
        }
        $stmt->close();
    }
}

// Fetch item data for pre-filling the form (GET request)
if(isset($_GET['item_id'])) {
    $item_id_to_update = htmlspecialchars($_GET['item_id']);
    $query = "SELECT * FROM items WHERE item_id = ?";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        $js_code_to_execute = "showCustomAlert('Database error during fetch preparation: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("i", $item_id_to_update);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0){
            $item_data = $result->fetch_array(MYSQLI_ASSOC);
        } else {
            $js_code_to_execute = "showCustomAlert('Item not found.', 'viewItem.php');";
        }
        $stmt->close();
    }
} else if (!isset($_POST['update_item'])) { // Only redirect if not a POST request trying to update
    $js_code_to_execute = "showCustomAlert('No item ID provided for update.', 'viewItem.php');";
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
    <title>Public Library - Update Item</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>


    <main class="content-container">
        <h2>Update Library Item Metadata</h2>
        <?php if ($item_data): ?>
            <form action='updateItem.php?item_id=<?php echo htmlspecialchars($item_id_to_update); ?>' method='post'>
                <input type='hidden' name='update_item' value='yes'>
                <input type='hidden' name='item_id' value='<?php echo htmlspecialchars($item_data['item_id']); ?>'>

                <div class="form-group">
                    <label for="title">Title:</label>
                    <input type='text' id="title" name='title' value='<?php echo htmlspecialchars($item_data['title']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="type">Type:</label>
                    <select id="type" name="type" required>
                        <option value="book" <?php echo ($item_data['type'] === 'book') ? 'selected' : ''; ?>>Book</option>
                        <option value="audiobook" <?php echo ($item_data['type'] === 'audiobook') ? 'selected' : ''; ?>>Audiobook</option>
                        <option value="music" <?php echo ($item_data['type'] === 'music') ? 'selected' : ''; ?>>Music</option>
                        <option value="film" <?php echo ($item_data['type'] === 'film') ? 'selected' : ''; ?>>Film</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="author">Author:</label>
                    <input type='text' id="author" name='author' value='<?php echo htmlspecialchars($item_data['author']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="genre">Genre:</label>
                    <input type='text' id="genre" name='genre' value='<?php echo htmlspecialchars($item_data['genre']); ?>' required>
                </div>
                <div class="form-group">
                    <label for="publish_date">Publish Date:</label>
                    <input type='date' id="publish_date" name='publish_date' value='<?php echo htmlspecialchars($item_data['publish_date']); ?>'>
                </div>
                <!-- Quantity and Availability are now managed via copies -->

                <button type='submit'>UPDATE RECORD</button>
            </form>
        <?php else: ?>
            <p>No item data to display. Please return to the <a href="viewItem.php">Items list</a>.</p>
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
        let customAlertCallback = null;

        function showCustomAlert(message, callback = null) {
            document.getElementById('custom-alert-message').innerText = message;
            document.getElementById('custom-alert-modal').style.display = 'block';
            customAlertCallback = callback;

            document.getElementById('custom-alert-ok-button').onclick = function() {
                hideCustomAlert();
                if (customAlertCallback && typeof customAlertCallback === 'function') {
                    customAlertCallback();
                } else if (typeof callback === 'string') {
                    window.location.href = callback;
                }
            };
        }

        function hideCustomAlert() {
            document.getElementById('custom-alert-modal').style.display = 'none';
            customAlertCallback = null;
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>