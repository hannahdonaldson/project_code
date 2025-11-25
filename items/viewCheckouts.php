<?php
// This page displays checked out items for members, and all checkouts for employees/admins.

// Define allowed roles for this page
$page_roles = array('admin', 'employee', 'member');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$checkouts = [];
$js_code_to_execute = '';

// Get current user type and ID for conditional rendering
$current_user_type = $_SESSION['user_type'] ?? '';
$current_user_id = $_SESSION['user_id'] ?? null;
$nav_root_path = '../'; // This file is one level deep
require_once '../auth_includes/nav.php';

// Build the query to fetch checkout details
// Join with 'user' to get username, 'member' to get member details, 'copy' to get copy details, and 'items' to get item details
$query = "SELECT ch.*, u.username, m.first_name AS member_first_name, m.last_name AS member_last_name,
                 c.copy_id, c.copy_condition, i.title, i.type, i.author
          FROM checkout ch
          JOIN user u ON ch.user_id = u.user_id -- Use ch.user_id to join with user table
          LEFT JOIN member m ON u.user_id = m.user_id -- LEFT JOIN to member table, as not all users are members
          JOIN copy c ON ch.copy_id = c.copy_id
          JOIN items i ON c.item_id = i.item_id";

// Filter by user_id if the logged-in user is a 'member'
if ($current_user_type === 'member') {
    $query .= " WHERE ch.user_id = ?"; // Filter by ch.user_id
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        $js_code_to_execute = "showCustomAlert('Database error during checkout fetch preparation: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("i", $current_user_id); // Use session user_id for filtering
        $stmt->execute();
        $result = $stmt->get_result();
    }
} else {
    // Admins and Employees see all checkouts
    $query .= " ORDER BY ch.checkout_date DESC, ch.checkout_id DESC"; // Order for better viewing
    $result = $conn->query($query);
}

if (isset($result) && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $checkouts[] = $row;
    }
} else if (isset($result) && $result->num_rows === 0) {
    // No checkouts found, but no error
} else if (!isset($result)) {
    // Query failed or not prepared
    // Error message already set in $js_code_to_execute if prepare failed
}

if (isset($stmt)) $stmt->close(); // Close statement if it was prepared

// Close connection once at the very end of the script
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Library - View Checkouts</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <main class="content-container">
        <h2>Library Checkouts</h2>

        <?php if (empty($checkouts)): ?>
            <p>No checkouts found.</p>
        <?php else: ?>
            <table class="data-table checkout-table">
                <thead>
                    <tr>
                        <th>Checkout ID</th>
                        <th>Member</th>
                        <th>Item Title</th>
                        <th>Copy ID</th>
                        <th>Condition</th>
                        <th>Checkout Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                        <!-- Only show Actions column if an admin/employee OR a member is logged in -->
                        <?php if ($current_user_type === 'admin' || $current_user_type === 'employee' || $current_user_type === 'member'): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checkouts as $checkout): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($checkout['checkout_id']); ?></td>
                            <td><?php echo htmlspecialchars($checkout['member_first_name'] . ' ' . $checkout['member_last_name']); ?> (<?php echo htmlspecialchars($checkout['username']); ?>)</td>
                            <td><?php echo htmlspecialchars($checkout['title']); ?> (<?php echo htmlspecialchars(ucfirst($checkout['type'])); ?>)</td>
                            <td><?php echo htmlspecialchars($checkout['copy_id']); ?></td>
                            <td><?php echo htmlspecialchars($checkout['copy_condition']); ?></td>
                            <td><?php echo htmlspecialchars($checkout['checkout_date']); ?></td>
                            <td><?php echo htmlspecialchars($checkout['due_date']); ?></td>
                            <td><?php echo htmlspecialchars($checkout['return_date'] ?? 'N/A'); ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                if ($checkout['status'] === 'checked_out') {
                                    $status_class = 'status-checked-out';
                                } elseif ($checkout['status'] === 'returned') {
                                    $status_class = 'status-returned';
                                } elseif ($checkout['status'] === 'overdue') {
                                    $status_class = 'status-overdue';
                                }
                                ?>
                                <span class="<?php echo $status_class; ?>"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $checkout['status']))); ?></span>
                            </td>
                            <!-- Conditional Actions column for Admin/Employee OR Member (for their own items) -->
                            <?php if ($current_user_type === 'admin' || $current_user_type === 'employee' ||
                                      ($current_user_type === 'member' && $checkout['user_id'] === $current_user_id)): ?>
                                <td>
                                    <?php if ($checkout['status'] === 'checked_out' || $checkout['status'] === 'overdue'): ?>
                                        <button class="return-btn" onclick="returnItem(<?php echo htmlspecialchars($checkout['checkout_id']); ?>)">Return</button>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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

        // JavaScript function to mark item as returned
        function returnItem(checkoutId) {
            showCustomConfirm('Are you sure you want to mark this item as returned?', function() {
                fetch('returnItem.php', { // Path to returnItem.php (relative to viewCheckouts.php)
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'checkout_id=' + checkoutId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showCustomAlert(data.message, function() {
                            location.reload(); // Reload page to update status
                        });
                    } else {
                        showCustomAlert('Error returning item: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('An unexpected error occurred while returning item.');
                });
            });
        }
    </script>
</body>
</html>
