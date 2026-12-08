<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('admin');
$page_title = 'Manage Users';
$error = $success = '';

// Toggle status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $cur = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM users WHERE id=$tid AND user_type='customer'"));
    if ($cur) {
        $new_status = $cur['status'] === 'active' ? 'inactive' : 'active';
        mysqli_query($conn, "UPDATE users SET status='$new_status' WHERE id=$tid");
        $success = "User status updated to $new_status.";
    }
}

// Search filter
$where = "user_type='customer'";
if (!empty($_GET['search'])) {
    $s = sanitize($conn, $_GET['search']);
    $where .= " AND (full_name LIKE '%$s%' OR email LIKE '%$s%')";
}

$users = mysqli_query($conn, "SELECT * FROM users WHERE $where ORDER BY created_at DESC");
$extra_css = '<link rel="stylesheet" href="/globetrek/css/dashboard.css">';
include '../includes/header.php';
?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">👑</div>
            <h4><?php echo clean($_SESSION['user_name']); ?></h4>
            <span>Admin</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="/globetrek/admin/dashboard.php"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <li><a href="/globetrek/admin/manage-users.php" class="active"><span class="nav-icon">👥</span> Manage Users</a></li>
            <li><a href="/globetrek/admin/manage-staff.php"><span class="nav-icon">👷</span> Manage Staff</a></li>
            <li><a href="/globetrek/admin/reports.php"><span class="nav-icon">📊</span> Reports</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/admin/manage-packages.php"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/admin/manage-bookings.php"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Queries</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="page-toolbar">
            <h2>👥 Manage Customers</h2>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <form method="GET" class="filter-bar" style="background:white; margin-bottom:20px;">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name or email..."
                       value="<?php echo clean($_GET['search'] ?? ''); ?>">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="manage-users.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
            </div>
        </form>

        <div class="dash-section">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Joined</th><th>Bookings</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($users) > 0): while ($u = mysqli_fetch_assoc($users)):
                            $bcount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE user_id=" . $u['id']))['c'];
                        ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><strong><?php echo clean($u['full_name']); ?></strong></td>
                            <td><?php echo clean($u['email']); ?></td>
                            <td><?php echo clean($u['phone'] ?? '—'); ?></td>
                            <td><?php echo clean($u['address'] ?? '—'); ?></td>
                            <td><?php echo formatDate($u['created_at']); ?></td>
                            <td style="text-align:center;"><?php echo $bcount; ?></td>
                            <td><?php echo getStatusBadge($u['status']); ?></td>
                            <td>
                                <a href="?toggle=<?php echo $u['id']; ?>" class="btn btn-sm <?php echo $u['status']==='active' ? 'btn-danger' : 'btn-success'; ?>">
                                    <?php echo $u['status']==='active' ? 'Deactivate' : 'Activate'; ?>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="9" style="text-align:center;padding:30px;color:var(--text-light);">No users found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
