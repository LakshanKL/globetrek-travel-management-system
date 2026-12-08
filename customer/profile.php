<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('customer');
$page_title = 'My Profile';
$uid = (int)$_SESSION['user_id'];

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$uid"));
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($conn, $_POST['full_name'] ?? '');
    $phone     = sanitize($conn, $_POST['phone'] ?? '');
    $address   = sanitize($conn, $_POST['address'] ?? '');
    $new_pass  = $_POST['new_password'] ?? '';
    $cur_pass  = $_POST['current_password'] ?? '';

    if (empty($full_name)) {
        $error = 'Full name is required.';
    } else {
        // Update profile info
        mysqli_query($conn, "UPDATE users SET full_name='$full_name', phone='$phone', address='$address' WHERE id=$uid");
        $_SESSION['user_name'] = $full_name;

        // Change password if provided
        if (!empty($new_pass)) {
            if (!password_verify($cur_pass, $user['password'])) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($new_pass) < 8) {
                $error = 'New password must be at least 8 characters.';
            } else {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE users SET password='$hashed' WHERE id=$uid");
                $success = 'Profile and password updated successfully!';
            }
        } else {
            $success = 'Profile updated successfully!';
        }

        // Refresh user
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$uid"));
    }
}

$extra_css = '<link rel="stylesheet" href="/globetrek/css/dashboard.css">';
include '../includes/header.php';
?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">👤</div>
            <h4><?php echo clean($_SESSION['user_name']); ?></h4>
            <span>Customer</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="/globetrek/customer/dashboard.php"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <li><a href="/globetrek/customer/browse-packages.php"><span class="nav-icon">✈</span> Browse Packages</a></li>
            <li><a href="/globetrek/customer/my-bookings.php"><span class="nav-icon">📋</span> My Bookings</a></li>
            <li><a href="/globetrek/customer/queries.php"><span class="nav-icon">💬</span> My Queries</a></li>
            <li><a href="/globetrek/customer/profile.php" class="active"><span class="nav-icon">👤</span> My Profile</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>👤 My Profile</h1>
            <p>Update your personal information</p>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <div style="display:grid; grid-template-columns:2fr 1fr; gap:25px;">
            <div class="dash-section">
                <div class="dash-section-header"><h3>Personal Information</h3></div>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control"
                               value="<?php echo clean($user['full_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" class="form-control" value="<?php echo clean($user['email']); ?>" disabled>
                        <div class="form-text">Email cannot be changed. Contact support if needed.</div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?php echo clean($user['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Member Since</label>
                            <input type="text" class="form-control" value="<?php echo formatDate($user['created_at']); ?>" disabled>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="3"><?php echo clean($user['address'] ?? ''); ?></textarea>
                    </div>

                    <hr style="margin:25px 0; border-color:var(--border);">
                    <h4 style="color:var(--primary); margin-bottom:20px;">Change Password</h4>
                    <div class="form-text" style="margin-bottom:15px;">Leave blank if you don't want to change your password.</div>

                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter current password">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Min 8 characters">
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_new_password" class="form-control" placeholder="Repeat new password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
                </form>
            </div>

            <div>
                <div class="booking-sidebar">
                    <div style="text-align:center;">
                        <div style="width:80px;height:80px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:2.5rem;margin:0 auto 15px;">👤</div>
                        <h3 style="color:var(--primary);"><?php echo clean($user['full_name']); ?></h3>
                        <p style="color:var(--text-light); font-size:0.88rem;"><?php echo clean($user['email']); ?></p>
                        <?php echo getStatusBadge($user['status']); ?>
                    </div>
                    <hr style="margin:20px 0;">
                    <div class="detail-row">
                        <span class="detail-label">Account Type</span>
                        <span class="detail-value" style="text-transform:capitalize;"><?php echo $user['user_type']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Member Since</span>
                        <span class="detail-value"><?php echo formatDate($user['created_at']); ?></span>
                    </div>
                    <?php
                    $bcount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE user_id=$uid"))['c'];
                    ?>
                    <div class="detail-row">
                        <span class="detail-label">Total Bookings</span>
                        <span class="detail-value"><?php echo $bcount; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
