<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('staff');
$page_title = 'Manage Bookings';
$error = $success = '';

// Quick action buttons — confirm / cancel
if (isset($_GET['confirm']) && is_numeric($_GET['confirm'])) {
    $bid = (int)$_GET['confirm'];
    mysqli_query($conn, "UPDATE bookings SET booking_status='confirmed' WHERE id=$bid AND booking_status='pending'");
    $success = "Booking #$bid confirmed successfully! ✅";
}
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $bid = (int)$_GET['cancel'];
    mysqli_query($conn, "UPDATE bookings SET booking_status='cancelled', payment_status='cancelled' WHERE id=$bid");
    $success = "Booking #$bid has been cancelled.";
}

// Full status update form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking'])) {
    $bid     = (int)($_POST['booking_id'] ?? 0);
    $bstatus = sanitize($conn, $_POST['booking_status'] ?? '');
    $pstatus = sanitize($conn, $_POST['payment_status'] ?? '');
    if ($bid && in_array($bstatus, ['pending','confirmed','cancelled']) && in_array($pstatus, ['pending','paid','cancelled'])) {
        mysqli_query($conn, "UPDATE bookings SET booking_status='$bstatus', payment_status='$pstatus' WHERE id=$bid");
        $success = "Booking #$bid updated successfully.";
    } else {
        $error = 'Invalid update. Please try again.';
    }
}

// Filters
$where = '1=1';
if (!empty($_GET['status'])) {
    $fs = sanitize($conn, $_GET['status']);
    $where .= " AND b.booking_status='$fs'";
}
if (!empty($_GET['search'])) {
    $fs = sanitize($conn, $_GET['search']);
    $where .= " AND (u.full_name LIKE '%$fs%' OR p.package_name LIKE '%$fs%' OR b.id LIKE '%$fs%')";
}

$bookings = mysqli_query($conn,
    "SELECT b.*, u.full_name, u.email, u.phone, p.package_name, p.destination
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     JOIN tour_packages p ON b.package_id = p.id
     WHERE $where ORDER BY b.created_at DESC");

// Stats
$pending_count   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE booking_status='pending'"))['c'];
$confirmed_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE booking_status='confirmed'"))['c'];
$cancelled_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE booking_status='cancelled'"))['c'];

$extra_css = '<link rel="stylesheet" href="/globetrek/css/dashboard.css">';
include '../includes/header.php';
?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">👷</div>
            <h4><?php echo clean($_SESSION['user_name']); ?></h4>
            <span>Staff</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="/globetrek/staff/dashboard.php"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <li><a href="/globetrek/staff/manage-packages.php"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/staff/manage-bookings.php" class="active"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Respond Queries</a></li>
            <li><a href="/globetrek/staff/accommodations.php"><span class="nav-icon">🏨</span> Accommodations</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>

    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>📋 Manage Bookings</h1>
            <p>Confirm, cancel and manage all customer bookings</p>
        </div>

        <?php if ($error):  echo showAlert($error,   'danger');  endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <!-- Quick Stats -->
        <div class="stats-grid" style="margin-bottom:25px;">
            <div class="stat-card">
                <div class="stat-icon gold">⏳</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $confirmed_count; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">❌</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $cancelled_count; ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
            </div>
        </div>

        <!-- Quick Filter Buttons -->
        <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
            <a href="manage-bookings.php" class="btn btn-sm <?php echo empty($_GET['status']) ? 'btn-primary' : 'btn-secondary'; ?>">All</a>
            <a href="?status=pending"   class="btn btn-sm <?php echo ($_GET['status']??'')==='pending'   ? 'btn-primary' : 'btn-secondary'; ?>">⏳ Pending (<?php echo $pending_count; ?>)</a>
            <a href="?status=confirmed" class="btn btn-sm <?php echo ($_GET['status']??'')==='confirmed' ? 'btn-primary' : 'btn-secondary'; ?>">✅ Confirmed</a>
            <a href="?status=cancelled" class="btn btn-sm <?php echo ($_GET['status']??'')==='cancelled' ? 'btn-primary' : 'btn-secondary'; ?>">❌ Cancelled</a>
        </div>

        <!-- Search -->
        <form method="GET" class="filter-bar" style="background:white; margin-bottom:20px;">
            <?php if (!empty($_GET['status'])): ?>
                <input type="hidden" name="status" value="<?php echo clean($_GET['status']); ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Customer name, package, or booking #"
                       value="<?php echo clean($_GET['search'] ?? ''); ?>">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="manage-bookings.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
            </div>
        </form>

        <!-- Bookings Table -->
        <div class="dash-section">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Travel Date</th>
                            <th>Persons</th>
                            <th>Total</th>
                            <th>Booking</th>
                            <th>Payment</th>
                            <th>Quick Action</th>
                            <th>Full Update</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($bookings) > 0): while ($b = mysqli_fetch_assoc($bookings)): ?>
                        <tr>
                            <td><strong>#<?php echo $b['id']; ?></strong></td>
                            <td>
                                <strong><?php echo clean($b['full_name']); ?></strong><br>
                                <small style="color:var(--text-light);"><?php echo clean($b['email']); ?></small><br>
                                <?php if (!empty($b['phone'])): ?>
                                <small style="color:var(--text-light);">📞 <?php echo clean($b['phone']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo clean($b['package_name']); ?></strong><br>
                                <small style="color:var(--text-light);">📍 <?php echo clean($b['destination']); ?></small>
                            </td>
                            <td>
                                <?php echo formatDate($b['travel_date']); ?><br>
                                <small style="color:var(--text-light);">→ <?php echo formatDate($b['return_date']); ?></small>
                            </td>
                            <td style="text-align:center;"><strong><?php echo $b['num_persons']; ?></strong></td>
                            <td><strong><?php echo formatPrice($b['total_price']); ?></strong></td>
                            <td><?php echo getStatusBadge($b['booking_status']); ?></td>
                            <td><?php echo getStatusBadge($b['payment_status']); ?></td>

                            <!-- Quick Action Buttons -->
                            <td>
                                <?php if ($b['booking_status'] === 'pending'): ?>
                                    <div style="display:flex; gap:5px; flex-direction:column;">
                                        <a href="?confirm=<?php echo $b['id']; ?>&<?php echo http_build_query(array_filter(['status'=>$_GET['status']??'','search'=>$_GET['search']??''])); ?>"
                                           class="btn btn-success btn-sm"
                                           onclick="return confirm('Confirm booking #<?php echo $b['id']; ?> for <?php echo clean($b['full_name']); ?>?')">
                                            ✅ Confirm
                                        </a>
                                        <a href="?cancel=<?php echo $b['id']; ?>&<?php echo http_build_query(array_filter(['status'=>$_GET['status']??'','search'=>$_GET['search']??''])); ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Cancel booking #<?php echo $b['id']; ?>? This cannot be undone.')">
                                            ❌ Cancel
                                        </a>
                                    </div>
                                <?php elseif ($b['booking_status'] === 'confirmed'): ?>
                                    <a href="?cancel=<?php echo $b['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Cancel confirmed booking #<?php echo $b['id']; ?>?')">
                                        ❌ Cancel
                                    </a>
                                <?php else: ?>
                                    <span style="color:var(--text-light); font-size:0.8rem;">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- Full update form -->
                            <td>
                                <form method="POST" style="display:flex; flex-direction:column; gap:5px; min-width:160px;">
                                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                    <select name="booking_status" class="form-control" style="padding:5px; font-size:0.8rem;">
                                        <option value="pending"   <?php echo $b['booking_status']==='pending'   ? 'selected':''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $b['booking_status']==='confirmed' ? 'selected':''; ?>>Confirmed</option>
                                        <option value="cancelled" <?php echo $b['booking_status']==='cancelled' ? 'selected':''; ?>>Cancelled</option>
                                    </select>
                                    <select name="payment_status" class="form-control" style="padding:5px; font-size:0.8rem;">
                                        <option value="pending"   <?php echo $b['payment_status']==='pending'   ? 'selected':''; ?>>Pay Pending</option>
                                        <option value="paid"      <?php echo $b['payment_status']==='paid'      ? 'selected':''; ?>>Paid</option>
                                        <option value="cancelled" <?php echo $b['payment_status']==='cancelled' ? 'selected':''; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_booking" class="btn btn-secondary btn-sm">💾 Save</button>
                                </form>
                            </td>
                        </tr>
                        <?php if (!empty($b['special_requests'])): ?>
                        <tr style="background:#fafafa;">
                            <td colspan="10" style="padding:8px 16px; font-size:0.82rem; color:var(--text-light);">
                                💬 Special Requests: <?php echo clean($b['special_requests']); ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php endwhile; else: ?>
                        <tr>
                            <td colspan="10" style="text-align:center; padding:40px; color:var(--text-light);">
                                No bookings found.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
