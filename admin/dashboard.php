<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('admin');
$page_title = 'Admin Dashboard';
$error = $success = '';
$sid = (int)$_SESSION['user_id'];

// ── ADD PACKAGE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_package'])) {
    $pkg_name    = sanitize($conn, $_POST['package_name']  ?? '');
    $destination = sanitize($conn, $_POST['destination']   ?? '');
    $description = sanitize($conn, $_POST['description']   ?? '');
    $duration    = (int)($_POST['duration_days']  ?? 1);
    $price       = (float)($_POST['price']        ?? 0);
    $max_persons = (int)($_POST['max_persons']    ?? 10);
    $category    = sanitize($conn, $_POST['category']      ?? 'cultural');
    $image_url   = mysqli_real_escape_string($conn, trim($_POST['image_url'] ?? ''));

    if (empty($pkg_name) || empty($destination) || $price <= 0) {
        $error = 'Package name, destination and price are required.';
    } else {
        $sql = "INSERT INTO tour_packages
                    (package_name,destination,description,duration_days,price,max_persons,image_url,category,status)
                VALUES
                    ('$pkg_name','$destination','$description',$duration,$price,$max_persons,'$image_url','$category','active')";
        if (mysqli_query($conn, $sql)) {
            $success = "Package \"$pkg_name\" added successfully! ✅";
        } else {
            $error = 'DB error: ' . mysqli_error($conn);
        }
    }
}

// ── QUICK BOOKING CONFIRM / CANCEL ───────────────────────────
if (isset($_GET['confirm_booking']) && is_numeric($_GET['confirm_booking'])) {
    $bid = (int)$_GET['confirm_booking'];
    mysqli_query($conn, "UPDATE bookings SET booking_status='confirmed' WHERE id=$bid");
    $success = "Booking #$bid confirmed! ✅";
}
if (isset($_GET['cancel_booking']) && is_numeric($_GET['cancel_booking'])) {
    $bid = (int)$_GET['cancel_booking'];
    mysqli_query($conn, "UPDATE bookings SET booking_status='cancelled', payment_status='cancelled' WHERE id=$bid");
    $success = "Booking #$bid cancelled.";
}

// ── REPLY TO QUERY ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_query'])) {
    $qid      = (int)($_POST['query_id']  ?? 0);
    $response = sanitize($conn, $_POST['response'] ?? '');
    $qstatus  = sanitize($conn, $_POST['qstatus']  ?? 'responded');
    if ($qid && !empty($response)) {
        mysqli_query($conn, "UPDATE queries SET response='$response', status='$qstatus', responded_by=$sid WHERE id=$qid");
        $success = 'Query reply sent! ✅';
    } else {
        $error = 'Response cannot be empty.';
    }
}

// ── ASSIGN QUERY TO STAFF ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_query'])) {
    $qid   = (int)($_POST['query_id']    ?? 0);
    $staff = (int)($_POST['assign_staff'] ?? 0);
    if ($qid && $staff) {
        mysqli_query($conn, "UPDATE queries SET responded_by=$staff WHERE id=$qid");
        $success = 'Query assigned to staff. ✅';
    }
}

// ── STATS ────────────────────────────────────────────────────
$stat_customers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE user_type='customer'"))['c'];
$stat_staff     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE user_type='staff'"))['c'];
$stat_packages  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM tour_packages WHERE status='active'"))['c'];
$stat_bookings  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings"))['c'];
$stat_revenue   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) as s FROM bookings WHERE payment_status='paid'"))['s'];
$stat_open_q    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM queries WHERE status='open'"))['c'];
$stat_pending_b = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE booking_status='pending'"))['c'];

// Recent pending bookings
$recent_bookings = mysqli_query($conn,
    "SELECT b.*, u.full_name, u.email, p.package_name, p.destination
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     JOIN tour_packages p ON b.package_id = p.id
     ORDER BY b.created_at DESC LIMIT 8");

// Open queries
$open_queries = mysqli_query($conn,
    "SELECT q.*, u.full_name as responder FROM queries q
     LEFT JOIN users u ON q.responded_by = u.id
     WHERE q.status = 'open'
     ORDER BY q.created_at DESC LIMIT 5");

// Staff list for assign
$staff_list = mysqli_query($conn, "SELECT id, full_name FROM users WHERE user_type='staff' AND status='active' ORDER BY full_name");
$staff_arr  = [];
while ($s = mysqli_fetch_assoc($staff_list)) {
    $staff_arr[$s['id']] = $s['full_name'];
}

$extra_css = '<link rel="stylesheet" href="/globetrek/css/dashboard.css">';
include '../includes/header.php';
?>

<div class="dashboard-layout">

    <!-- ── SIDEBAR ─────────────────────────────────────────── -->
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">👑</div>
            <h4><?php echo clean($_SESSION['user_name']); ?></h4>
            <span>Admin</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="/globetrek/admin/dashboard.php" class="active"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/admin/manage-users.php"><span class="nav-icon">👥</span> Manage Users</a></li>
            <li><a href="/globetrek/admin/manage-staff.php"><span class="nav-icon">👷</span> Manage Staff</a></li>
            <li><a href="/globetrek/admin/manage-packages.php"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/admin/manage-bookings.php"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> All Queries</a></li>
            <li><a href="/globetrek/admin/reports.php"><span class="nav-icon">📊</span> Reports</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>

    <!-- ── MAIN ────────────────────────────────────────────── -->
    <div class="dashboard-main">

        <div class="dashboard-header">
            <h1>👑 Admin Dashboard</h1>
            <p>Welcome, <?php echo clean(explode(' ', $_SESSION['user_name'])[0]); ?>! Full system overview and control.</p>
        </div>

        <?php if ($error):   echo showAlert($error,   'danger');  endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <!-- ── STATS ─────────────────────────────────────── -->
        <div class="stats-grid">
            <div class="stat-card" onclick="window.location='/globetrek/admin/manage-users.php'" style="cursor:pointer;">
                <div class="stat-icon blue">👥</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stat_customers; ?></div>
                    <div class="stat-label">Customers</div>
                </div>
            </div>
            <div class="stat-card" onclick="window.location='/globetrek/admin/manage-staff.php'" style="cursor:pointer;">
                <div class="stat-icon gold">👷</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stat_staff; ?></div>
                    <div class="stat-label">Staff Members</div>
                </div>
            </div>
            <div class="stat-card" onclick="window.location='/globetrek/admin/manage-packages.php'" style="cursor:pointer;">
                <div class="stat-icon blue">✈</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stat_packages; ?></div>
                    <div class="stat-label">Active Packages</div>
                </div>
            </div>
            <div class="stat-card" onclick="window.location='/globetrek/admin/manage-bookings.php'" style="cursor:pointer;">
                <div class="stat-icon gold">📋</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stat_bookings; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
            <div class="stat-card" onclick="window.location='/globetrek/admin/reports.php'" style="cursor:pointer;">
                <div class="stat-icon green">💰</div>
                <div class="stat-info">
                    <div class="stat-value" style="font-size:1rem;"><?php echo number_format($stat_revenue); ?></div>
                    <div class="stat-label">Revenue (LKR)</div>
                </div>
            </div>
            <div class="stat-card" onclick="window.location='/globetrek/staff/respond-queries.php'" style="cursor:pointer;">
                <div class="stat-icon red">💬</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stat_open_q; ?></div>
                    <div class="stat-label">Open Queries</div>
                </div>
            </div>
        </div>

        <!-- ── QUICK ACTION BUTTONS ───────────────────────── -->
        <div class="dash-section" style="padding:20px 30px;">
            <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                <span style="font-weight:600;color:var(--primary);font-family:var(--font-main);">⚡ Quick Access:</span>
                <a href="/globetrek/admin/manage-packages.php" class="btn btn-primary">✈ Manage Packages</a>
                <a href="/globetrek/admin/manage-bookings.php" class="btn btn-primary">📋 Manage Bookings</a>
                <a href="/globetrek/admin/manage-bookings.php?bstatus=pending" class="btn btn-secondary">
                    ⏳ Pending Bookings
                    <?php if ($stat_pending_b > 0): ?>
                        <span style="background:var(--danger);color:white;border-radius:20px;padding:1px 8px;font-size:0.75rem;margin-left:4px;"><?php echo $stat_pending_b; ?></span>
                    <?php endif; ?>
                </a>
                <a href="/globetrek/admin/manage-users.php" class="btn btn-secondary">👥 Users</a>
                <a href="/globetrek/admin/reports.php" class="btn btn-secondary">📊 Reports</a>
            </div>
        </div>

        <!-- ── ADD PACKAGE ────────────────────────────────── -->
        <div class="dash-section">
            <div class="dash-section-header">
                <h3>✈ Add New Tour Package</h3>
                <button onclick="toggleForm('addPkgForm')" class="btn btn-primary btn-sm">+ Add Package</button>
            </div>
            <div id="addPkgForm" style="display:none; margin-top:20px;">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Package Name *</label>
                            <input type="text" name="package_name" class="form-control" required placeholder="e.g. Kandy Cultural Tour">
                        </div>
                        <div class="form-group">
                            <label>Destination *</label>
                            <input type="text" name="destination" class="form-control" required placeholder="e.g. Kandy, Sri Lanka">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Describe this package..."></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Duration (Days) *</label>
                            <input type="number" name="duration_days" class="form-control" min="1" value="3" required>
                        </div>
                        <div class="form-group">
                            <label>Price (LKR) *</label>
                            <input type="number" name="price" class="form-control" min="1" step="0.01" required placeholder="e.g. 25000">
                        </div>
                        <div class="form-group">
                            <label>Max Persons</label>
                            <input type="number" name="max_persons" class="form-control" min="1" value="15">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" class="form-control">
                                <option value="cultural">🏛 Cultural</option>
                                <option value="beach">🏖 Beach</option>
                                <option value="adventure">🏔 Adventure</option>
                                <option value="wellness">🧘 Wellness</option>
                                <option value="city">🌆 City</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Photo URL (Unsplash)</label>
                            <input type="text" name="image_url" class="form-control" placeholder="https://images.unsplash.com/photo-...?w=800&q=80">
                        </div>
                    </div>
                    <div style="display:flex;gap:10px;">
                        <button type="submit" name="add_package" class="btn btn-primary">✅ Add Package</button>
                        <button type="button" onclick="toggleForm('addPkgForm')" class="btn btn-secondary">Cancel</button>
                    </div>
                </form>
            </div>
            <!-- Quick link to full package management -->
            <div style="margin-top:15px;padding-top:15px;border-top:1px solid var(--border);display:flex;align-items:center;gap:12px;">
                <span style="color:var(--text-light);font-size:0.88rem;">Need to edit or delete packages?</span>
                <a href="/globetrek/admin/manage-packages.php" class="btn btn-secondary btn-sm">✈ Full Package Manager →</a>
            </div>
        </div>

        <!-- ── RECENT BOOKINGS WITH CONFIRM/CANCEL ────────── -->
        <div class="dash-section">
            <div class="dash-section-header">
                <h3>📋 Recent Bookings
                    <?php if ($stat_pending_b > 0): ?>
                        <span style="background:var(--warning);color:var(--primary);border-radius:20px;padding:2px 10px;font-size:0.75rem;margin-left:8px;"><?php echo $stat_pending_b; ?> pending</span>
                    <?php endif; ?>
                </h3>
                <a href="/globetrek/admin/manage-bookings.php" class="btn btn-primary btn-sm">📋 Full Bookings Manager →</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Travel Date</th>
                            <th>Persons</th>
                            <th>Total (LKR)</th>
                            <th>Booking</th>
                            <th>Payment</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($b = mysqli_fetch_assoc($recent_bookings)): ?>
                        <tr>
                            <td><strong>#<?php echo $b['id']; ?></strong></td>
                            <td>
                                <?php echo clean($b['full_name']); ?><br>
                                <small style="color:var(--text-light);"><?php echo clean($b['email']); ?></small>
                            </td>
                            <td>
                                <?php echo clean($b['package_name']); ?><br>
                                <small style="color:var(--text-light);">📍 <?php echo clean($b['destination']); ?></small>
                            </td>
                            <td><?php echo formatDate($b['travel_date']); ?></td>
                            <td style="text-align:center;"><?php echo $b['num_persons']; ?></td>
                            <td><?php echo number_format($b['total_price'], 2); ?></td>
                            <td><?php echo getStatusBadge($b['booking_status']); ?></td>
                            <td><?php echo getStatusBadge($b['payment_status']); ?></td>
                            <td>
                                <?php if ($b['booking_status'] === 'pending'): ?>
                                    <div style="display:flex;gap:4px;flex-direction:column;">
                                        <a href="?confirm_booking=<?php echo $b['id']; ?>"
                                           class="btn btn-success btn-sm"
                                           onclick="return confirm('Confirm booking #<?php echo $b['id']; ?>?')">
                                            ✅ Confirm
                                        </a>
                                        <a href="?cancel_booking=<?php echo $b['id']; ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Cancel booking #<?php echo $b['id']; ?>?')">
                                            ❌ Cancel
                                        </a>
                                    </div>
                                <?php elseif ($b['booking_status'] === 'confirmed'): ?>
                                    <a href="?cancel_booking=<?php echo $b['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Cancel this booking?')">
                                        ❌ Cancel
                                    </a>
                                <?php else: ?>
                                    <span style="color:var(--text-light);font-size:0.82rem;">Cancelled</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── OPEN QUERIES WITH REPLY ────────────────────── -->
        <div class="dash-section">
            <div class="dash-section-header">
                <h3>💬 Open Queries
                    <?php if ($stat_open_q > 0): ?>
                        <span style="background:var(--danger);color:white;border-radius:20px;padding:2px 10px;font-size:0.75rem;margin-left:8px;"><?php echo $stat_open_q; ?></span>
                    <?php endif; ?>
                </h3>
                <a href="/globetrek/staff/respond-queries.php" class="btn btn-secondary btn-sm">View All Queries →</a>
            </div>

            <?php if (mysqli_num_rows($open_queries) > 0): while ($q = mysqli_fetch_assoc($open_queries)): ?>
            <div style="border:1px solid var(--border);border-radius:8px;padding:18px;margin-bottom:15px;background:#fffef5;">
                <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
                    <div>
                        <strong style="color:var(--primary);"><?php echo clean($q['subject']); ?></strong>
                        <div style="font-size:0.8rem;color:var(--text-light);margin-top:3px;">
                            From: <strong><?php echo clean($q['name']); ?></strong>
                            (<?php echo clean($q['email']); ?>)
                            &nbsp;|&nbsp; <?php echo formatDate($q['created_at']); ?>
                            <?php if (!empty($q['responder'])): ?>
                                &nbsp;|&nbsp; Assigned: <strong style="color:var(--primary);"><?php echo clean($q['responder']); ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php echo getStatusBadge($q['status']); ?>
                </div>

                <!-- Customer message -->
                <div style="background:white;padding:10px 14px;border-radius:6px;font-size:0.88rem;border-left:3px solid var(--gold);margin-bottom:12px;">
                    <?php echo nl2br(clean($q['message'])); ?>
                </div>

                <div style="display:grid;grid-template-columns:1fr auto;gap:12px;align-items:start;">
                    <!-- Reply form -->
                    <form method="POST">
                        <input type="hidden" name="query_id" value="<?php echo $q['id']; ?>">
                        <textarea name="response" class="form-control" rows="2"
                            placeholder="Type your reply here..." required
                            style="background:white;font-size:0.88rem;margin-bottom:8px;"></textarea>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <select name="qstatus" class="form-control" style="width:auto;padding:6px 10px;font-size:0.82rem;">
                                <option value="responded">Mark Responded</option>
                                <option value="closed">Mark Closed</option>
                            </select>
                            <button type="submit" name="reply_query" class="btn btn-primary btn-sm">📩 Send Reply</button>
                        </div>
                    </form>

                    <!-- Assign to staff -->
                    <?php if (!empty($staff_arr)): ?>
                    <form method="POST" style="min-width:170px;">
                        <input type="hidden" name="query_id" value="<?php echo $q['id']; ?>">
                        <label style="font-size:0.78rem;color:var(--text-light);font-weight:600;display:block;margin-bottom:5px;">Assign to Staff</label>
                        <select name="assign_staff" class="form-control" style="padding:6px 10px;font-size:0.82rem;margin-bottom:8px;">
                            <option value="">Select staff...</option>
                            <?php foreach ($staff_arr as $sid => $sname): ?>
                                <option value="<?php echo $sid; ?>" <?php echo $q['responded_by'] == $sid ? 'selected' : ''; ?>>
                                    <?php echo clean($sname); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="assign_query" class="btn btn-secondary btn-sm" style="width:100%;">👷 Assign</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; else: ?>
            <div style="text-align:center;padding:30px;color:var(--text-light);">
                <div style="font-size:2.5rem;margin-bottom:10px;">✅</div>
                <p>No open queries! All caught up.</p>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>
