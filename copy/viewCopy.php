<?php
// This page displays library copies. It can show all copies or filter by item_id.

// Define allowed roles for this page
$page_roles = array('admin', 'employee'); // Members can view items, but not individual copies for management

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

$copies = [];
$item_id_filter = null;
$item_title_filter = '';
$js_code_to_execute = '';

// Check for item_id filter in GET request
if (isset($_GET['item_id'])) {
    $item_id_filter = htmlspecialchars($_GET['item_id']);

    // Fetch item title for display
    $stmt = $conn->prepare("SELECT title FROM items WHERE item_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $item_id_filter);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $item_data = $result->fetch_assoc();
            $item_title_filter = $item_data['title'];
        }
        $stmt->close();
    }
}

// Build the query
$query = "SELECT c.*, i.title as item_title, i.type as item_type, i.author as item_author
          FROM copy c
          JOIN items i ON c.item_id = i.item_id";

$params = '';
$param_values = [];

if ($item_id_filter !== null) {
    $query .= " WHERE c.item_id = ?";
    $params .= 'i';
    $param_values[] = &$item_id_filter;
}

$query .= " ORDER BY c.item_id ASC, c.copy_id ASC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    $js_code_to_execute = "showCustomAlert('Database error during copy fetch preparation: " . htmlspecialchars($conn->error) . "');";
} else {
    if ($item_id_filter !== null) {
        call_user_func_array([$stmt, 'bind_param'], array_merge([$params], $param_values));
    }
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $copies[] = $row;
        }
    }
    $stmt->close();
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
    <title>Public Library - View Copies</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Library Copies <?php echo ($item_id_filter !== null) ? 'for "' . htmlspecialchars($item_title_filter) . '" (Item ID: ' . htmlspecialchars($item_id_filter) . ')' : ''; ?></h2>

        <?php if ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'employee'): ?>
            <div style="margin-bottom: 20px;">
                <a href="../items/viewItem.php" class="action-link add-copy-btn" style="background-color: #007bff;">Manage Items (Add Copies)</a>
                <?php if ($item_id_filter !== null): ?>
                    <a href="addCopy.php?item_id=<?php echo htmlspecialchars($item_id_filter); ?>" class="add-copy-btn">Add More Copies for This Item</a>
                <?php endif; ?>
                <a href="viewCopy.php" class="action-link add-copy-btn" style="background-color: #6c757d;">View All Copies</a>
            </div>
        <?php endif; ?>

        <section class="copy-list">
            <?php if (empty($copies)): ?>
                <p>No copies found in the system<?php echo ($item_id_filter !== null) ? ' for this item.' : '.'; ?></p>
            <?php else: ?>
                <table class="data-table copy-table">
                    <thead>
                        <tr>
                            <th>Copy ID</th>
                            <th>Item Title</th>
                            <th>Item Type</th>
                            <th>Item Author</th>
                            <th>Condition</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($copies as $copy):
                            $status_text = $copy['checkout_status'] ? 'Checked Out' : 'Available';
                            $status_class = $copy['checkout_status'] ? 'status-checked-out' : 'status-available';
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($copy['copy_id']); ?></td>
                                <td><?php echo htmlspecialchars($copy['item_title']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($copy['item_type'])); ?></td>
                                <td><?php echo htmlspecialchars($copy['item_author']); ?></td>
                                <td><?php echo htmlspecialchars($copy['copy_condition']); ?></td>
                                <td><span class="<?php echo $status_class; ?>"><?php echo htmlspecialchars($status_text); ?></span></td>
                                <td>
                                    <a href="updateCopy.php?copy_id=<?php echo htmlspecialchars($copy['copy_id']); ?>" class="action-link edit-link">Edit</a>
                                    <?php if ($_SESSION['user_type'] === 'admin'): ?>
                                    | <button class="action-link delete-btn" onclick="showCustomConfirm('Are you sure you want to delete this copy?', function() { window.location.href='deleteCopy.php?copy_id=<?php echo htmlspecialchars($copy['copy_id']); ?>'; })">Delete</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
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
