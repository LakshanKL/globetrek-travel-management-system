<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('admin');
$page_title = 'Reports';

// Revenue summary
$total_revenue  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) as s FROM bookings WHERE payment_status='paid'"))['s'];
$pending_rev    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) as s FROM bookings WHERE payment_status='pending'"))['s'];
$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings"))['c'];
$confirmed_cnt  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE booking_status='confirmed'"))['c'];
$cancelled_cnt  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE booking_status='cancelled'"))['c'];

// Monthly bookings
$monthly = mysqli_query($conn,
    "SELECT MONTH(created_at) as month, MONTHNAME(created_at) as month_name,
            COUNT(*) as total, SUM(total_price) as revenue
     FROM bookings GROUP BY MONTH(created_at), MONTHNAME(created_at) ORDER BY month ASC");

// Top packages
$top_packages = mysqli_query($conn,
    "SELECT p.package_name, p.destination, COUNT(b.id) as booking_count,
            SUM(b.total_price) as revenue
     FROM bookings b JOIN tour_packages p ON b.package_id=p.id
     WHERE b.payment_status='paid'
     GROUP BY b.package_id ORDER BY booking_count DESC LIMIT 5");

// Revenue by category
$cat_revenue = mysqli_query($conn,
    "SELECT p.category, COUNT(b.id) as bookings, SUM(b.total_price) as revenue
     FROM bookings b JOIN tour_packages p ON b.package_id=p.id
     WHERE b.payment_status='paid'
     GROUP BY p.category ORDER BY revenue DESC");

// Payment methods breakdown
$payment_methods = mysqli_query($conn,
    "SELECT payment_method, COUNT(*) as cnt, SUM(amount) as total
     FROM payments WHERE status='success'
     GROUP BY payment_method ORDER BY total DESC");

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
            <li><a href="/globetrek/admin/manage-staff.php"><span class="nav-icon">👷</span> Manage Staff</a></li>
            <li><a href="/globetrek/admin/reports.php" class="active"><span class="nav-icon">📊</span> Reports</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/admin/manage-packages.php"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/admin/manage-bookings.php"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Queries</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="dashboard-header">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h1>📊 Business Reports</h1>
                    <p>System-wide analytics and revenue overview</p>
                </div>
                <button onclick="printPage()" class="btn btn-secondary">🖨 Print Report</button>
            </div>
        </div>

        <!-- Revenue Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon green">💰</div>
                <div class="stat-info">
                    <div class="stat-value" style="font-size:1.1rem;"><?php echo number_format($total_revenue); ?></div>
                    <div class="stat-label">Total Revenue (LKR)</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">⏳</div>
                <div class="stat-info">
                    <div class="stat-value" style="font-size:1.1rem;"><?php echo number_format($pending_rev); ?></div>
                    <div class="stat-label">Pending Revenue (LKR)</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">📋</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $total_bookings; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $confirmed_cnt; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">❌</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $cancelled_cnt; ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:25px;">
            <!-- Monthly Bookings -->
            <div class="dash-section">
                <div class="dash-section-header"><h3>📅 Monthly Booking Summary</h3></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Month</th><th>Bookings</th><th>Revenue (LKR)</th></tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($monthly) > 0): while ($m = mysqli_fetch_assoc($monthly)): ?>
                            <tr>
                                <td><?php echo $m['month_name']; ?></td>
                                <td style="text-align:center;"><?php echo $m['total']; ?></td>
                                <td><?php echo number_format($m['revenue'], 2); ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="3" style="text-align:center;color:var(--text-light);">No data available.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Packages -->
            <div class="dash-section">
                <div class="dash-section-header"><h3>🏆 Top Performing Packages</h3></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Package</th><th>Bookings</th><th>Revenue (LKR)</th></tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($top_packages) > 0): while ($p = mysqli_fetch_assoc($top_packages)): ?>
                            <tr>
                                <td>
                                    <strong><?php echo clean($p['package_name']); ?></strong><br>
                                    <small style="color:var(--text-light);">📍 <?php echo clean($p['destination']); ?></small>
                                </td>
                                <td style="text-align:center;"><?php echo $p['booking_count']; ?></td>
                                <td><?php echo number_format($p['revenue'], 2); ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="3" style="text-align:center;color:var(--text-light);">No paid bookings yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:25px;">
            <!-- Revenue by Category -->
            <div class="dash-section">
                <div class="dash-section-header"><h3>📂 Revenue by Category</h3></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Category</th><th>Bookings</th><th>Revenue (LKR)</th></tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($cat_revenue) > 0): while ($c = mysqli_fetch_assoc($cat_revenue)): ?>
                            <tr>
                                <td><?php echo getCategoryIcon($c['category']); ?> <?php echo ucfirst(clean($c['category'])); ?></td>
                                <td style="text-align:center;"><?php echo $c['bookings']; ?></td>
                                <td><?php echo number_format($c['revenue'], 2); ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="3" style="text-align:center;color:var(--text-light);">No data.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="dash-section">
                <div class="dash-section-header"><h3>💳 Payment Methods</h3></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Method</th><th>Transactions</th><th>Total (LKR)</th></tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($payment_methods) > 0): while ($pm = mysqli_fetch_assoc($payment_methods)):
                                $icons = ['credit_card'=>'💳','debit_card'=>'💳','bank_transfer'=>'🏦','cash'=>'💵'];
                            ?>
                            <tr>
                                <td><?php echo $icons[$pm['payment_method']] ?? '💰'; ?> <?php echo ucwords(str_replace('_',' ', clean($pm['payment_method']))); ?></td>
                                <td style="text-align:center;"><?php echo $pm['cnt']; ?></td>
                                <td><?php echo number_format($pm['total'], 2); ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="3" style="text-align:center;color:var(--text-light);">No payments yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
