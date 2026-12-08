<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('admin');
$page_title = 'Manage Bookings';
$error = $success = '';

// ── QUICK CONFIRM ────────────────────────────────────────────
if (isset($_GET['confirm']) && is_numeric($_GET['confirm'])) {
    $bid = (int)$_GET['confirm'];
    mysqli_query($conn, "UPDATE bookings SET booking_status='confirmed' WHERE id=$bid");
    $success = "Booking #$bid confirmed successfully! ✅";
}

// ── QUICK CANCEL ─────────────────────────────────────────────
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $bid = (int)$_GET['cancel'];
    mysqli_query($conn, "UPDATE bookings SET booking_status='cancelled', payment_status='cancelled' WHERE id=$bid");
    $success = "Booking #$bid has been cancelled.";
}

// ── FULL STATUS UPDATE ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking'])) {
    $bid     = (int)($_POST['booking_id']    ?? 0);
    $bstatus = sanitize($conn, $_POST['booking_status']  ?? '');
    $pstatus = sanitize($conn, $_POST['payment_status']  ?? '');
    $valid_b = ['pending','confirmed','cancelled'];
    $valid_p = ['pending','paid','cancelled'];
    if ($bid && in_array($bstatus,$valid_b) && in_array($pstatus,$valid_p)) {
        mysqli_query($conn, "UPDATE bookings SET booking_status='$bstatus', payment_status='$pstatus' WHERE id=$bid");
        $success = "Booking #$bid updated.";
    } else {
        $error = 'Invalid update request.';
    }
}

// ── FILTERS ──────────────────────────────────────────────────
$where = '1=1';
if (!empty($_GET['bstatus'])) { $fs=sanitize($conn,$_GET['bstatus']); $where.=" AND b.booking_status='$fs'"; }
if (!empty($_GET['pstatus'])) { $fp=sanitize($conn,$_GET['pstatus']); $where.=" AND b.payment_status='$fp'"; }
if (!empty($_GET['search']))  { $fq=sanitize($conn,$_GET['search']);
    $where.=" AND (u.full_name LIKE '%$fq%' OR p.package_name LIKE '%$fq%' OR b.id LIKE '%$fq%')"; }

$bookings = mysqli_query($conn,
    "SELECT b.*, u.full_name, u.email, u.phone, p.package_name, p.destination, p.category
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     JOIN tour_packages p ON b.package_id = p.id
     WHERE $where
     ORDER BY b.created_at DESC");

// Stats
$stats = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT
        COUNT(*) as total,
        SUM(booking_status='pending')   as pending,
        SUM(booking_status='confirmed') as confirmed,
        SUM(booking_status='cancelled') as cancelled,
        SUM(CASE WHEN payment_status='paid' THEN total_price ELSE 0 END) as revenue
     FROM bookings"));

$extra_css = '<link rel="stylesheet" href="/globetrek/css/dashboard.css">';
include '../includes/header.php';
?>
<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">👑</div>
            <h4><?php echo clean($_SESSION['user_name']); ?></h4>
            <span>Admin</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="/globetrek/admin/dashboard.php"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <li><a href="/globetrek/admin/manage-users.php"><span class="nav-icon">👥</span> Manage Users</a></li>
            <li><a href="/globetrek/admin/manage-staff.php"><span class="nav-icon">👷</span> Manage Staff</a></li>
            <li><a href="/globetrek/admin/reports.php"><span class="nav-icon">📊</span> Reports</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/admin/manage-packages.php"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/admin/manage-bookings.php" class="active"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Queries</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>

    <!-- MAIN -->
    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>📋 Manage Bookings</h1>
            <p>View, confirm, cancel and update all customer bookings</p>
        </div>

        <?php if ($error):   echo showAlert($error,   'danger');  endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <!-- STATS -->
        <div class="stats-grid" style="margin-bottom:25px;">
            <div class="stat-card">
                <div class="stat-icon blue">📋</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">⏳</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['confirmed']; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">❌</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['cancelled']; ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">💰</div>
                <div class="stat-info">
                    <div class="stat-value" style="font-size:1rem;"><?php echo number_format($stats['revenue']); ?></div>
                    <div class="stat-label">Revenue (LKR)</div>
                </div>
            </div>
        </div>

        <!-- QUICK FILTER BUTTONS -->
        <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
            <a href="manage-bookings.php"
               class="btn btn-sm <?php echo empty($_GET['bstatus'])?'btn-primary':'btn-secondary'; ?>">All</a>
            <a href="?bstatus=pending"
               class="btn btn-sm <?php echo ($_GET['bstatus']??'')==='pending'?'btn-primary':'btn-secondary'; ?>">
               ⏳ Pending (<?php echo $stats['pending']; ?>)
            </a>
            <a href="?bstatus=confirmed"
               class="btn btn-sm <?php echo ($_GET['bstatus']??'')==='confirmed'?'btn-primary':'btn-secondary'; ?>">
               ✅ Confirmed
            </a>
            <a href="?bstatus=cancelled"
               class="btn btn-sm <?php echo ($_GET['bstatus']??'')==='cancelled'?'btn-primary':'btn-secondary'; ?>">
               ❌ Cancelled
            </a>
        </div>

        <!-- SEARCH & FILTER -->
        <form method="GET" class="filter-bar" style="background:white;margin-bottom:20px;">
            <?php if (!empty($_GET['bstatus'])): ?>
                <input type="hidden" name="bstatus" value="<?php echo clean($_GET['bstatus']); ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Customer name, package or booking #"
                       value="<?php echo clean($_GET['search']??''); ?>">
            </div>
            <div class="form-group">
                <label>Payment Status</label>
                <select name="pstatus" class="form-control">
                    <option value="">All Payments</option>
                    <option value="pending"   <?php echo(($_GET['pstatus']??'')==='pending'  ?'selected':''); ?>>Pending</option>
                    <option value="paid"      <?php echo(($_GET['pstatus']??'')==='paid'     ?'selected':''); ?>>Paid</option>
                    <option value="cancelled" <?php echo(($_GET['pstatus']??'')==='cancelled'?'selected':''); ?>>Cancelled</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="manage-bookings.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
            </div>
        </form>

        <!-- BOOKINGS TABLE -->
        <div class="dash-section">
            <div class="dash-section-header">
                <h3>Bookings (<?php echo mysqli_num_rows($bookings); ?> found)</h3>
                <button onclick="printPage()" class="btn btn-secondary btn-sm">🖨 Print</button>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Travel Date</th>
                            <th>Return Date</th>
                            <th>Persons</th>
                            <th>Total (LKR)</th>
                            <th>Booking</th>
                            <th>Payment</th>
                            <th>Quick Action</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($bookings) > 0): while ($b = mysqli_fetch_assoc($bookings)): ?>
                        <tr>
                            <td><strong style="color:var(--primary);">#<?php echo $b['id']; ?></strong></td>
                            <td>
                                <strong><?php echo clean($b['full_name']); ?></strong><br>
                                <small style="color:var(--text-light);"><?php echo clean($b['email']); ?></small>
                                <?php if (!empty($b['phone'])): ?>
                                    <br><small style="color:var(--text-light);">📞 <?php echo clean($b['phone']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo clean($b['package_name']); ?></strong><br>
                                <small style="color:var(--text-light);">📍 <?php echo clean($b['destination']); ?></small>
                            </td>
                            <td><?php echo formatDate($b['travel_date']); ?></td>
                            <td><?php echo formatDate($b['return_date']); ?></td>
                            <td style="text-align:center;"><strong><?php echo $b['num_persons']; ?></strong></td>
                            <td><strong><?php echo number_format($b['total_price'], 2); ?></strong></td>
                            <td><?php echo getStatusBadge($b['booking_status']); ?></td>
                            <td><?php echo getStatusBadge($b['payment_status']); ?></td>

                            <!-- Quick Action -->
                            <td>
                                <?php if ($b['booking_status'] === 'pending'): ?>
                                    <div style="display:flex;gap:4px;flex-direction:column;">
                                        <a href="?confirm=<?php echo $b['id']; ?>"
                                           class="btn btn-success btn-sm"
                                           onclick="return confirm('Confirm booking #<?php echo $b['id']; ?> for <?php echo clean($b['full_name']); ?>?')">
                                            ✅ Confirm
                                        </a>
                                        <a href="?cancel=<?php echo $b['id']; ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Cancel booking #<?php echo $b['id']; ?>?')">
                                            ❌ Cancel
                                        </a>
                                    </div>
                                <?php elseif ($b['booking_status'] === 'confirmed'): ?>
                                    <a href="?cancel=<?php echo $b['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Cancel this confirmed booking?')">
                                        ❌ Cancel
                                    </a>
                                <?php else: ?>
                                    <span style="color:var(--text-light);font-size:0.8rem;">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- Full Update Form -->
                            <td>
                                <form method="POST" style="display:flex;flex-direction:column;gap:4px;min-width:150px;">
                                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                    <select name="booking_status" class="form-control" style="padding:5px;font-size:0.78rem;">
                                        <option value="pending"   <?php echo $b['booking_status']==='pending'  ?'selected':''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $b['booking_status']==='confirmed'?'selected':''; ?>>Confirmed</option>
                                        <option value="cancelled" <?php echo $b['booking_status']==='cancelled'?'selected':''; ?>>Cancelled</option>
                                    </select>
                                    <select name="payment_status" class="form-control" style="padding:5px;font-size:0.78rem;">
                                        <option value="pending"   <?php echo $b['payment_status']==='pending'  ?'selected':''; ?>>Pay Pending</option>
                                        <option value="paid"      <?php echo $b['payment_status']==='paid'     ?'selected':''; ?>>Paid</option>
                                        <option value="cancelled" <?php echo $b['payment_status']==='cancelled'?'selected':''; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_booking" class="btn btn-secondary btn-sm">💾 Save</button>
                                </form>
                            </td>
                        </tr>
                        <?php if (!empty($b['special_requests'])): ?>
                        <tr style="background:#fafafa;">
                            <td colspan="11" style="padding:8px 16px;font-size:0.8rem;color:var(--text-light);">
                                💬 Special Requests: <?php echo clean($b['special_requests']); ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php endwhile; else: ?>
                        <tr>
                            <td colspan="11" style="text-align:center;padding:40px;color:var(--text-light);">
                                No bookings found matching your filters.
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
