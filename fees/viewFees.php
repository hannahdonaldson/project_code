<?php
// This page displays all fees (late fees and damage fees).
// Members can only see their own fees. Admins/Employees can see all fees.

// Define allowed roles for this page
$page_roles = array('admin', 'employee', 'member');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$fees = [];
$js_code_to_execute = '';

// Base query to fetch fees
$query = "SELECT f.fee_id, f.member_id, f.checkout_id, f.late_fee, f.damage_fee, f.fee_date, f.paid,
                 m.first_name, m.last_name, u.username,
                 i.title AS item_title, c.copy_id
          FROM fees f
          JOIN `user` u ON f.member_id = u.user_id
          LEFT JOIN member m ON u.user_id = m.user_id
          LEFT JOIN checkout ch ON f.checkout_id = ch.checkout_id
          LEFT JOIN copy c ON ch.copy_id = c.copy_id
          LEFT JOIN items i ON c.item_id = i.item_id";

// Add condition for members to only see their own fees
if ($_SESSION['user_type'] === 'member') {
    $query .= " WHERE f.member_id = ?";
    $stmt = $conn->prepare($query . " ORDER BY f.fee_date DESC");
    if (!$stmt) {
        $js_code_to_execute = "showCustomAlert('Database error preparing query: " . htmlspecialchars($conn->error) . "');";
    } else {
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
    }
} else { // Admin or Employee sees all fees
    $result = $conn->query($query . " ORDER BY f.fee_date DESC");
}

if(isset($result) && !$result) {
    $js_code_to_execute = "showCustomAlert('Database error fetching fees: " . htmlspecialchars($conn->error) . "');";
} elseif (isset($result) && $result->num_rows > 0){
    while ($row = $result->fetch_assoc()) {
        $fees[] = $row;
    }
}

// Close statement if it was prepared
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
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
    <title>Public Library - View Fees</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Removed internal <style> block -->
</head>
<body>
    <?php
    // Set the root path for navigation links
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php'; // Include the centralized navigation
    ?>

    <main class="content-container">
        <h2>Library Fees</h2>

        <?php if ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'employee'): ?>
            <!-- Ensure this link has the correct class -->
            <a href="addDamageFee.php" class="add-damage-fee-btn">Add Damage Fee</a>
        <?php endif; ?>

        <?php if (empty($fees)): ?>
            <p>No fees found in the system.</p>
        <?php else: ?>
            <!-- Ensure table has data-table class -->
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fee ID</th>
                        <th>Member</th>
                        <th>Checkout ID</th>
                        <th>Item Title (Copy ID)</th>
                        <th>Late Fee</th>
                        <th>Damage Fee</th>
                        <th>Total Fee</th>
                        <th>Fee Date</th>
                        <th>Status</th>
                        <?php if ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'employee'): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fees as $fee): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($fee['fee_id']); ?></td>
                            <td>
                                <?php
                                $memberName = htmlspecialchars($fee['username']); // Fallback to username
                                if (!empty($fee['first_name']) && !empty($fee['last_name'])) {
                                    $memberName = htmlspecialchars($fee['first_name'] . ' ' . $fee['last_name']);
                                }
                                echo $memberName;
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($fee['checkout_id'] ?? 'N/A'); ?></td>
                            <td>
                                <?php
                                $itemInfo = 'N/A';
                                if (!empty($fee['item_title'])) {
                                    $itemInfo = htmlspecialchars($fee['item_title']);
                                    if (!empty($fee['copy_id'])) {
                                        $itemInfo .= ' (Copy ID: ' . htmlspecialchars($fee['copy_id']) . ')';
                                    }
                                }
                                echo $itemInfo;
                                ?>
                            </td>
                            <td>$<?php echo htmlspecialchars(number_format($fee['late_fee'] ?? 0, 2)); ?></td>
                            <td>$<?php echo htmlspecialchars(number_format($fee['damage_fee'] ?? 0, 2)); ?></td>
                            <td>$<?php echo htmlspecialchars(number_format(($fee['late_fee'] ?? 0) + ($fee['damage_fee'] ?? 0), 2)); ?></td>
                            <td><?php echo htmlspecialchars($fee['fee_date']); ?></td>
                            <td>
                                <?php
                                $status_class = $fee['paid'] ? 'status-paid' : 'status-unpaid';
                                $status_text = $fee['paid'] ? 'Paid' : 'Unpaid';
                                ?>
                                <span class="<?php echo $status_class; ?>"><?php echo htmlspecialchars($status_text); ?></span>
                            </td>
                            <?php if ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'employee'): ?>
                                <td>
                                    <?php if (!$fee['paid']): ?>
                                        <!-- Ensure this button has the correct class -->
                                        <button class="pay-fee-btn" onclick="showCustomConfirm('Mark Fee ID <?php echo htmlspecialchars($fee['fee_id']); ?> as Paid?', function() { payFee(<?php echo htmlspecialchars($fee['fee_id']); ?>); })">Mark Paid</button>
                                    <?php endif; ?>
                                    <?php if ($_SESSION['user_type'] === 'admin'): ?>
                                        <!-- Ensure this button has the delete-btn class -->
                                        <button class="delete-btn" onclick="showCustomConfirm('Are you sure you want to delete Fee ID <?php echo htmlspecialchars($fee['fee_id']); ?>?', function() { deleteFee(<?php echo htmlspecialchars($fee['fee_id']); ?>); })">Delete</button>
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

        // JavaScript function to mark a fee as paid
        function payFee(feeId) {
            fetch('payFee.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'fee_id=' + feeId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message, function() {
                        location.reload();
                    });
                } else {
                    showCustomAlert('Error marking fee as paid: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An unexpected error occurred while marking fee as paid.');
            });
        }

        // JavaScript function to delete a fee
        function deleteFee(feeId) {
            fetch('deleteFee.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'fee_id=' + feeId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message, function() {
                        location.reload();
                    });
                } else {
                    showCustomAlert('Error deleting fee: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An unexpected error occurred while deleting fee.');
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>
