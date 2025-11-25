<?php
// This page displays a member's personal profile, current checkouts, and outstanding fees.

// Define allowed roles for this page (only members can view their own profile)
$page_roles = array('member');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$member_data = null;
$current_checkouts = [];
$outstanding_fees = [];
$js_code_to_execute = '';

$current_user_id = $_SESSION['user_id'];

// 1. Fetch Member Details (INCLUDING EMAIL FROM USER TABLE)
// Note: Changed 'start_date' to 'member_since' in SELECT to match your database schema if 'member_since' is the correct column name.
// If your column is actually 'start_date', change 'm.member_since' back to 'm.start_date'.
$stmt_member = $conn->prepare("SELECT m.*, u.username, u.email FROM member m JOIN user u ON m.user_id = u.user_id WHERE m.user_id = ?");
if ($stmt_member) {
    $stmt_member->bind_param("i", $current_user_id);
    $stmt_member->execute();
    $result_member = $stmt_member->get_result();
    if ($result_member->num_rows > 0) {
        $member_data = $result_member->fetch_assoc();
    } else {
        $js_code_to_execute .= "showCustomAlert('Member profile not found.', '../home.php');";
    }
    $stmt_member->close();
} else {
    $js_code_to_execute .= "showCustomAlert('Database error fetching member details: " . htmlspecialchars($conn->error) . "');";
}

// 2. Fetch Current Checkouts for this Member
$stmt_checkouts = $conn->prepare("SELECT
    ch.*, i.title AS item_title, i.type AS item_type, i.author AS item_author,
    c.copy_id, c.copy_condition
    FROM checkout ch
    JOIN copy c ON ch.copy_id = c.copy_id
    JOIN items i ON c.item_id = i.item_id
    WHERE ch.user_id = ? AND ch.status IN ('checked_out', 'overdue')
    ORDER BY ch.due_date ASC");

if ($stmt_checkouts) {
    $stmt_checkouts->bind_param("i", $current_user_id);
    $stmt_checkouts->execute();
    $result_checkouts = $stmt_checkouts->get_result();
    while ($row = $result_checkouts->fetch_assoc()) {
        $current_checkouts[] = $row;
    }
    $stmt_checkouts->close();
} else {
    $js_code_to_execute .= "showCustomAlert('Database error fetching checkouts: " . htmlspecialchars($conn->error) . "');";
}

// 3. Fetch Outstanding Fees for this Member
$stmt_fees = $conn->prepare("SELECT f.*, i.title AS item_title, c.copy_id
    FROM fees f
    LEFT JOIN checkout ch ON f.checkout_id = ch.checkout_id
    LEFT JOIN copy c ON ch.copy_id = c.copy_id
    LEFT JOIN items i ON c.item_id = i.item_id
    WHERE f.member_id = ? AND f.paid = FALSE
    ORDER BY f.fee_date ASC");

if ($stmt_fees) {
    $stmt_fees->bind_param("i", $current_user_id);
    $stmt_fees->execute();
    $result_fees = $stmt_fees->get_result();
    while ($row = $result_fees->fetch_assoc()) {
        $outstanding_fees[] = $row;
    }
    $stmt_fees->close();
} else {
    $js_code_to_execute .= "showCustomAlert('Database error fetching fees: " . htmlspecialchars($conn->error) . "');";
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
    <title>Public Library - My Profile</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Removed internal <style> block - ALL CSS IS NOW IN style.css -->
</head>
<body>
    <?php
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php';
    ?>

    <main class="content-container">
        <h2>My Profile</h2>

        <?php if ($member_data): ?>
            <section class="profile-section">
                <h3>Personal Details</h3>
                <div class="profile-details-grid">
                    <strong>Username:</strong> <span><?php echo htmlspecialchars($member_data['username']); ?></span>
                    <strong>First Name:</strong> <span><?php echo htmlspecialchars($member_data['first_name'] ?? 'N/A'); ?></span>
                    <strong>Last Name:</strong> <span><?php echo htmlspecialchars($member_data['last_name'] ?? 'N/A'); ?></span>
                    <strong>Phone:</strong> <span><?php echo htmlspecialchars($member_data['phone'] ?? 'N/A'); ?></span>
                    <strong>Email:</strong> <span><?php echo htmlspecialchars($member_data['email']); ?></span>
                    <strong>Street:</strong> <span><?php echo htmlspecialchars($member_data['address'] ?? 'N/A'); ?></span>
                    <strong>City:</strong> <span><?php echo htmlspecialchars($member_data['city'] ?? 'N/A'); ?></span>
                    <strong>State:</strong> <span><?php echo htmlspecialchars($member_data['state'] ?? 'N/A'); ?></span>
                    <strong>ZIP:</strong> <span><?php echo htmlspecialchars($member_data['zip'] ?? 'N/A'); ?></span>
                    <!-- Corrected column name from 'start_date' to 'member_since' based on common schema, adjust if needed -->
                    <strong>Member Since:</strong> <span><?php echo htmlspecialchars($member_data['member_since'] ?? 'N/A'); ?></span>
                </div>
                <div class="profile-actions">
                    <a href='updateMember.php?user_id=<?php echo htmlspecialchars($current_user_id); ?>' class="edit-profile-btn">Edit Profile</a>
                </div>
            </section>

            <section class="profile-section">
                <h3>Current Checkouts</h3>
                <?php if (empty($current_checkouts)): ?>
                    <p>You currently have no items checked out.</p>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Checkout ID</th>
                                <th>Item Title (Copy ID)</th>
                                <th>Condition</th>
                                <th>Checkout Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($current_checkouts as $checkout): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($checkout['checkout_id']); ?></td>
                                    <td><?php echo htmlspecialchars($checkout['item_title']); ?> (Copy ID: <?php echo htmlspecialchars($checkout['copy_id']); ?>)</td>
                                    <td><?php echo htmlspecialchars($checkout['copy_condition']); ?></td>
                                    <td><?php echo htmlspecialchars($checkout['checkout_date']); ?></td>
                                    <td><?php echo htmlspecialchars($checkout['due_date']); ?></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch ($checkout['status']) {
                                            case 'checked_out':
                                                $status_class = 'status-checked-out';
                                                break;
                                            case 'overdue':
                                                $status_class = 'status-overdue';
                                                break;
                                            default:
                                                $status_class = '';
                                        }
                                        ?>
                                        <span class="<?php echo $status_class; ?>"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $checkout['status']))); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($checkout['status'] === 'checked_out' || $checkout['status'] === 'overdue'): ?>
                                            <button class="return-item-btn" onclick="showCustomConfirm('Are you sure you want to return this item?', function() { returnItem(<?php echo htmlspecialchars($checkout['checkout_id']); ?>); })">Return</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="profile-section">
                <h3>Outstanding Fees</h3>
                <?php if (empty($outstanding_fees)): ?>
                    <p>You currently have no outstanding fees.</p>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Fee ID</th>
                                <th>Associated Item (Copy ID)</th>
                                <th>Late Fee</th>
                                <th>Damage Fee</th>
                                <th>Total Due</th>
                                <th>Fee Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($outstanding_fees as $fee):
                                $total_fee = ($fee['late_fee'] ?? 0) + ($fee['damage_fee'] ?? 0); // Handle potential nulls
                                $status_text = $fee['paid'] ? 'Paid' : 'Unpaid';
                                $status_class = $fee['paid'] ? 'status-paid' : 'status-unpaid';
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($fee['fee_id']); ?></td>
                                    <td><?php echo htmlspecialchars($fee['item_title'] ?? 'N/A') . ' (Copy ID: ' . htmlspecialchars($fee['copy_id'] ?? 'N/A') . ')'; ?></td>
                                    <td>$<?php echo number_format($fee['late_fee'] ?? 0, 2); ?></td>
                                    <td>$<?php echo number_format($fee['damage_fee'] ?? 0, 2); ?></td>
                                    <td>$<?php echo number_format($total_fee, 2); ?></td>
                                    <td><?php echo htmlspecialchars($fee['fee_date']); ?></td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo htmlspecialchars($status_text); ?></span></td>
                                    <td>
                                        <?php if (!$fee['paid']): ?>
                                            <button class="pay-fee-btn" onclick="showCustomConfirm('Are you sure you want to mark this fee as paid?', function() { payFee(<?php echo htmlspecialchars($fee['fee_id']); ?>); })">Pay Now</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="profile-section">
                <h3>Account Management</h3>
                <div class="profile-actions">
                    <button class="delete-btn delete-account-btn" onclick="showCustomConfirm('Are you sure you want to delete YOUR account? This action is irreversible and will log you out.', function() { deleteMyAccount(); })">Delete My Account</button>
                </div>
            </section>

        <?php else: ?>
            <p>Unable to load member profile. Please ensure your member account is set up correctly.</p>
        <?php endif; ?>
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

        // JavaScript function to mark fee as paid (calls payFee.php in the fees folder)
        function payFee(feeId) {
            showCustomConfirm('Are you sure you want to mark this fee as paid?', function() {
                fetch('../fees/payFee.php', {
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
                            location.reload(); // Reload page to update status
                        });
                    } else {
                        showCustomAlert('Error marking fee as paid: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('An unexpected error occurred while marking fee as paid.');
                });
            });
        }

        // JavaScript function for members to return their own items
        function returnItem(checkoutId) {
            showCustomConfirm('Are you sure you want to return this item? This action cannot be undone.', function() {
                fetch('../items/returnItem.php', {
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
                            location.reload(); // Reload page to update checkouts list
                        });
                    } else {
                        showCustomAlert('Error returning item: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('An unexpected error occurred while processing your return.');
                });
            });
        }

        // NEW: JavaScript function to delete the currently logged-in user's account
        // This will call a dedicated deleteAccount.php script
        function deleteMyAccount() {
            showCustomConfirm('Are you sure you want to delete YOUR account? This action is irreversible and will log you out.', function() {
                fetch('../users/deleteAccount.php', { // Path to the new deleteAccount.php
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'confirm_delete=true' // Send a confirmation flag
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showCustomAlert(data.message, '../index.php'); // Redirect to login after successful deletion
                    } else {
                        showCustomAlert('Error deleting account: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('An unexpected error occurred while deleting your account.');
                });
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?>
        });
    </script>
</body>
</html>
