<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('staff');
$page_title = 'Staff Dashboard';

// Stats
$total_packages  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM tour_packages WHERE status='active'"))['c'];
$total_bookings  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings"))['c'];
$pending_queries = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM queries WHERE status='open'"))['c'];
$confirmed       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE booking_status='confirmed'"))['c'];

// Recent bookings
$recent_bookings = mysqli_query($conn,
    "SELECT b.*, u.full_name, p.package_name FROM bookings b
     JOIN users u ON b.user_id=u.id
     JOIN tour_packages p ON b.package_id=p.id
     ORDER BY b.created_at DESC LIMIT 6");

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
            <li><a href="/globetrek/staff/dashboard.php" class="active"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <li><a href="/globetrek/staff/manage-packages.php"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/staff/manage-bookings.php"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Respond Queries</a></li>
            <li><a href="/globetrek/staff/accommodations.php"><span class="nav-icon">🏨</span> Accommodations</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>Staff Dashboard 👷</h1>
            <p>Welcome, <?php echo clean(explode(' ', $_SESSION['user_name'])[0]); ?>! Manage GlobeTrek operations.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">✈</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $total_packages; ?></div>
                    <div class="stat-label">Active Packages</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">📋</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $total_bookings; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $confirmed; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">💬</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $pending_queries; ?></div>
                    <div class="stat-label">Open Queries</div>
                </div>
            </div>
        </div>

        <div class="dash-section">
            <div class="dash-section-header">
                <h3>📋 Recent Bookings</h3>
                <a href="/globetrek/staff/manage-bookings.php" class="btn btn-secondary btn-sm">View All</a>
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
                            <th>Total</th>
                            <th>Booking</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($b = mysqli_fetch_assoc($recent_bookings)): ?>
                        <tr>
                            <td>#<?php echo $b['id']; ?></td>
                            <td><?php echo clean($b['full_name']); ?></td>
                            <td><?php echo clean($b['package_name']); ?></td>
                            <td><?php echo formatDate($b['travel_date']); ?></td>
                            <td><?php echo $b['num_persons']; ?></td>
                            <td><?php echo formatPrice($b['total_price']); ?></td>
                            <td><?php echo getStatusBadge($b['booking_status']); ?></td>
                            <td><?php echo getStatusBadge($b['payment_status']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="dash-section">
            <div class="dash-section-header"><h3>⚡ Quick Actions</h3></div>
            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <a href="/globetrek/staff/manage-packages.php?action=add" class="btn btn-primary">+ Add Package</a>
                <a href="/globetrek/staff/respond-queries.php" class="btn btn-secondary">💬 Answer Queries (<?php echo $pending_queries; ?>)</a>
                <a href="/globetrek/staff/accommodations.php?action=add" class="btn btn-secondary">+ Add Accommodation</a>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
