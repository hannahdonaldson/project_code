<?php
// This page allows Admins and Employees to add a damage fee to a specific checkout.

// Define allowed roles for this page
$page_roles = array('admin', 'employee');

require_once '../auth_includes/checksession.php'; // Include authorization
require_once '../auth_includes/db_login.php'; // This provides the $conn object

$js_code_to_execute = '';
$checkout_id_prefill = '';
$member_info_display = ''; // Will hold formatted member info for display
$item_info_display = '';   // Will hold formatted item info for display

// Handle form submission for adding damage fee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_damage_fee'])) {
    $checkout_id = intval($_POST['checkout_id']);
    $damage_amount = floatval($_POST['damage_amount']);
    $fee_date = date('Y-m-d'); // Date the fee is assessed
    $paid_status = 0; // NEW: Set paid status to 0 (FALSE) for new damage fees

    if ($damage_amount <= 0) {
        $js_code_to_execute = "showCustomAlert('Damage amount must be greater than 0.');";
    } else {
        // First, get the user_id (member_id) associated with this checkout_id
        $stmt_get_user = $conn->prepare("SELECT user_id FROM checkout WHERE checkout_id = ?");
        if (!$stmt_get_user) {
            throw new Exception("Database error (get user for fee): " . htmlspecialchars($conn->error));
        }
        $stmt_get_user->bind_param("i", $checkout_id);
        $stmt_get_user->execute();
        $result_user = $stmt_get_user->get_result();
        if ($result_user->num_rows > 0) {
            $user_data = $result_user->fetch_assoc();
            $member_id = $user_data['user_id']; // This is the user_id from the 'user' table, which is also the member_id

            // Insert the damage fee
            // FIX: Removed FALSE from SQL, will pass $paid_status as a bound parameter
            $stmt_insert_fee = $conn->prepare("INSERT INTO fees (member_id, checkout_id, damage_fee, fee_date, paid) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt_insert_fee) {
                throw new Exception("Failed to prepare fee insertion statement: " . htmlspecialchars($conn->error));
            }
            // FIX: Added 'i' for $paid_status in bind_param, now 5 types for 5 variables
            $stmt_insert_fee->bind_param("iidsi", $member_id, $checkout_id, $damage_amount, $fee_date, $paid_status);
            if ($stmt_insert_fee->execute()) {
                $js_code_to_execute = "showCustomAlert('Damage fee of $" . number_format($damage_amount, 2) . " added successfully for Checkout ID " . $checkout_id . "!', 'viewFees.php');";
            } else {
                throw new Exception("Error adding damage fee: " . htmlspecialchars($stmt_insert_fee->error));
            }
            $stmt_insert_fee->close();
        } else {
            $js_code_to_execute = "showCustomAlert('Checkout ID " . $checkout_id . " not found or invalid.');";
        }
        $stmt_get_user->close();
    }
}

// Pre-fill checkout_id if provided via GET (e.g., from viewCheckouts.php)
if (isset($_GET['checkout_id'])) {
    $checkout_id_prefill = htmlspecialchars($_GET['checkout_id']);
    // We'll use JavaScript to fetch and display details for pre-filled ID on page load
    $js_code_to_execute .= "fetchCheckoutDetails(" . $checkout_id_prefill . ");";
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
    <title>Public Library - Add Damage Fee</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php
    // Set the root path for navigation links
    $nav_root_path = '../';
    require_once '../auth_includes/nav.php'; // Include the centralized navigation
    ?>

    <main class="content-container">
        <h2>Add Damage Fee</h2>
        <form method="post" action="addDamageFee.php">
            <input type="hidden" name="add_damage_fee" value="1">
            <div class="form-group">
                <label for="checkout_id">Checkout ID:</label>
                <input type="number" id="checkout_id" name="checkout_id" value="<?php echo htmlspecialchars($checkout_id_prefill); ?>" required onkeyup="fetchCheckoutDetails(this.value)" onchange="fetchCheckoutDetails(this.value)">
                <!-- THIS IS WHERE THE MEMBER NAME, COPY ID, AND STATUS ARE DISPLAYED -->
                <small id="checkout-details-info" style="display: block; margin-top: 5px; color: #555;"></small>
            </div>
            <div class="form-group">
                <label for="damage_amount">Damage Amount ($):</label>
                <input type="number" id="damage_amount" name="damage_amount" step="0.01" min="0.01" required>
            </div>
            <button type="submit">Add Damage Fee</button>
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

        // Function to fetch and display checkout details via AJAX
        function fetchCheckoutDetails(checkoutId) {
            const detailsInfo = document.getElementById('checkout-details-info');
            detailsInfo.innerHTML = ''; // Clear previous info

            if (!checkoutId || parseInt(checkoutId) <= 0) {
                return; // Do nothing if ID is empty or invalid
            }

            detailsInfo.innerHTML = 'Loading details...'; // Show loading message

            fetch('getCheckoutDetails.php?checkout_id=' + checkoutId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const checkout = data.data;
                        let memberName = 'N/A';
                        // Use nullish coalescing operator (??) to ensure values are strings before htmlspecialchars
                        const firstName = checkout.first_name ?? '';
                        const lastName = checkout.last_name ?? '';
                        const username = checkout.username ?? '';
                        const itemTitle = checkout.item_title ?? '';
                        const copyId = checkout.copy_id ?? 'N/A'; // Default to 'N/A' if null
                        const copyCondition = checkout.copy_condition ?? 'N/A'; // Default to 'N/A' if null
                        const status = checkout.status ?? 'N/A'; // NEW: Get the status

                        if (firstName && lastName) {
                            memberName = `${firstName} ${lastName}`;
                        } else if (username) {
                            memberName = username; // Fallback to username if name not available
                        }

                        // THIS IS THE LINE THAT BUILDS THE DISPLAY STRING
                        detailsInfo.innerHTML = `
                            <strong>Member:</strong> ${htmlspecialchars(memberName)}<br>
                            <strong>Item:</strong> ${htmlspecialchars(itemTitle)} (Copy ID: ${htmlspecialchars(String(copyId))})<br>
                            <strong>Copy Condition:</strong> ${htmlspecialchars(copyCondition)}<br>
                            <strong>Current Status:</strong> ${htmlspecialchars(status.replace('_', ' '))}
                        `;
                        detailsInfo.style.color = '#333'; // Reset color
                    } else {
                        detailsInfo.innerHTML = 'No checkout found with this ID or error fetching details.';
                        detailsInfo.style.color = 'red';
                    }
                })
                .catch(error => {
                    console.error('Error fetching checkout details:', error);
                    detailsInfo.innerHTML = 'Error fetching details. Please try again.';
                    detailsInfo.style.color = 'red';
                });
        }

        // Helper function for HTML escaping in JavaScript
        function htmlspecialchars(str) {
            // Ensure str is converted to a string to prevent TypeError if it's null/undefined/number
            str = String(str);
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return str.replace(/[&<>"']/g, function(m) { return map[m]; });
        }


        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $js_code_to_execute; ?> // Execute PHP-generated JS (e.g., pre-fill)
        });
    </script>
</body>
</html>
