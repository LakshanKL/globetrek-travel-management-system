<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('admin');
$page_title = 'Manage Staff';
$error = $success = '';

// Toggle status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $cur = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM users WHERE id=$tid AND user_type='staff'"));
    if ($cur) {
        $new_status = $cur['status'] === 'active' ? 'inactive' : 'active';
        mysqli_query($conn, "UPDATE users SET status='$new_status' WHERE id=$tid");
        $success = "Staff status updated to $new_status.";
    }
}

// Add new staff
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($conn, $_POST['full_name'] ?? '');
    $email     = sanitize($conn, $_POST['email'] ?? '');
    $phone     = sanitize($conn, $_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Name, email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = 'Email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (full_name, email, password, phone, user_type) VALUES ('$full_name', '$email', '$hashed', '$phone', 'staff')";
            if (mysqli_query($conn, $sql)) {
                $success = 'Staff member added successfully.';
            } else {
                $error = 'Failed to add staff.';
            }
        }
    }
}

$staff = mysqli_query($conn, "SELECT * FROM users WHERE user_type='staff' ORDER BY created_at DESC");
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
            <li><a href="/globetrek/admin/manage-users.php"><span class="nav-icon">👥</span> Manage Users</a></li>
            <li><a href="/globetrek/admin/manage-staff.php" class="active"><span class="nav-icon">👷</span> Manage Staff</a></li>
            <li><a href="/globetrek/admin/reports.php"><span class="nav-icon">📊</span> Reports</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/admin/manage-packages.php"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/admin/manage-bookings.php"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Queries</a></li>
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="page-toolbar">
            <h2>👷 Manage Staff</h2>
            <button onclick="toggleForm('staff-form')" class="btn btn-primary">+ Add Staff</button>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <!-- Add Staff Form -->
        <div id="staff-form" class="dash-section" style="<?php echo $error ? '' : 'display:none;'; ?>">
            <div class="dash-section-header">
                <h3>+ Add New Staff Member</h3>
                <button onclick="toggleForm('staff-form')" class="btn btn-secondary btn-sm">✕ Cancel</button>
            </div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required
                               value="<?php echo clean($_POST['full_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" required
                               value="<?php echo clean($_POST['email'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?php echo clean($_POST['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" class="form-control" placeholder="Min 8 characters" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Add Staff Member</button>
            </form>
        </div>

        <!-- Staff Table -->
        <div class="dash-section">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($staff) > 0): while ($s = mysqli_fetch_assoc($staff)): ?>
                        <tr>
                            <td><?php echo $s['id']; ?></td>
                            <td><strong><?php echo clean($s['full_name']); ?></strong></td>
                            <td><?php echo clean($s['email']); ?></td>
                            <td><?php echo clean($s['phone'] ?? '—'); ?></td>
                            <td><?php echo formatDate($s['created_at']); ?></td>
                            <td><?php echo getStatusBadge($s['status']); ?></td>
                            <td>
                                <a href="?toggle=<?php echo $s['id']; ?>" class="btn btn-sm <?php echo $s['status']==='active' ? 'btn-danger' : 'btn-success'; ?>">
                                    <?php echo $s['status']==='active' ? 'Deactivate' : 'Activate'; ?>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-light);">No staff found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
