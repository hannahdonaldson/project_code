<?php
// This file contains the dynamic navigation bar, to be included in all other pages.
// It relies on $user_type and $nav_root_path being set in the including script.

// Ensure $user_type is available (it should be set by checksession.php, but fallback just in case)
$user_type = $_SESSION['user_type'] ?? '';

// $nav_root_path will be set by the including file (e.g., '', '../', '../../')
// It determines the correct relative path for links from the including file's perspective
// to the root of your 'project_code' directory.
$nav_root_path = $nav_root_path ?? ''; // Default to empty if not set

// Helper function to build paths dynamically
function build_nav_path($base_path, $current_nav_root_path) {
    if (empty($current_nav_root_path)) {
        // If the current file is at the root (e.g., home.php), use base_path directly
        return $base_path;
    } else {
        // If the current file is in a subdirectory, prepend the nav_root_path
        return $current_nav_root_path . $base_path;
    }
}
?>
<header class="navbar">
    <div class="logo">
        <h1>Public Library</h1>
    </div>
    <nav>
        <ul>
            <li><a href="<?php echo build_nav_path('home.php', $nav_root_path); ?>">Home</a></li>

            <?php if ($user_type === 'admin' || $user_type === 'employee'): ?>
                <li><a href="<?php echo build_nav_path('users/view_users.php', $nav_root_path); ?>">Users</a></li>
            <?php endif; ?>

            <li><a href="<?php echo build_nav_path('items/viewItem.php', $nav_root_path); ?>">Item Rentals</a></li>

            <?php if ($user_type === 'admin' || $user_type === 'employee'): ?>
                <li><a href="<?php echo build_nav_path('member/viewMember.php', $nav_root_path); ?>">Members</a></li>
                <li><a href="<?php echo build_nav_path('employee/viewEmployee.php', $nav_root_path); ?>">Employees</a></li>
            <?php endif; ?>

            <?php if ($user_type === 'member'): ?>
                <li><a href="<?php echo build_nav_path('cart/viewCart.php', $nav_root_path); ?>">My Cart</a></li>
                <li><a href="<?php echo build_nav_path('items/viewCheckouts.php', $nav_root_path); ?>">Checkouts</a></li>
            <?php endif; ?>

            <?php if ($user_type === 'admin' || $user_type === 'employee'): ?>
                <li><a href="<?php echo build_nav_path('copy/viewCopy.php', $nav_root_path); ?>">Copies</a></li>
            <?php endif; ?>

            <?php if ($user_type === 'admin' || $user_type === 'member'): ?>
                <li><a href="<?php echo build_nav_path('fees/viewFees.php', $nav_root_path); ?>">Fees</a></li>
            <?php endif; ?>

            <?php if ($user_type === 'member'): ?>
                <li><a href="<?php echo build_nav_path('member/myProfile.php', $nav_root_path); ?>">My Profile</a></li>
            <?php elseif ($user_type === 'employee'): ?>
                <li><a href="<?php echo build_nav_path('employee/myProfile.php', $nav_root_path); ?>">My Profile</a></li>
            <?php elseif ($user_type === 'admin'): ?>
                <li><a href="<?php echo build_nav_path('users/update_user.php?user_id=' . $_SESSION['user_id'], $nav_root_path); ?>">My Profile</a></li>
            <?php endif; ?>

            <li><a href="<?php echo build_nav_path('auth_includes/logout.php', $nav_root_path); ?>">Logout</a></li>
        </ul>
    </nav>
</header>
