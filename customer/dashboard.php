<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('customer');
$page_title = 'My Dashboard';

$uid = (int)$_SESSION['user_id'];

// Stats
$total_bookings  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE user_id=$uid"))['c'];
$confirmed       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE user_id=$uid AND booking_status='confirmed'"))['c'];
$pending         = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE user_id=$uid AND booking_status='pending'"))['c'];
$total_spent     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) as s FROM bookings WHERE user_id=$uid AND payment_status='paid'"))['s'];

// Recent bookings
$bookings = mysqli_query($conn,
    "SELECT b.*, p.package_name, p.destination, p.category FROM bookings b
     JOIN tour_packages p ON b.package_id=p.id
     WHERE b.user_id=$uid ORDER BY b.created_at DESC LIMIT 5");

$extra_css = '<link rel="stylesheet" href="/globetrek/css/dashboard.css">';
include '../includes/header.php';
?>
<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">👤</div>
            <h4><?php echo clean($_SESSION['user_name']); ?></h4>
            <span>Customer</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="/globetrek/customer/dashboard.php" class="active"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <li><a href="/globetrek/customer/browse-packages.php"><span class="nav-icon">✈</span> Browse Packages</a></li>
            <li><a href="/globetrek/customer/my-bookings.php"><span class="nav-icon">📋</span> My Bookings</a></li>
            <li><a href="/globetrek/customer/queries.php"><span class="nav-icon">💬</span> My Queries</a></li>
            <li><a href="/globetrek/customer/profile.php"><span class="nav-icon">👤</span> My Profile</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>

    <!-- Main -->
    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>Welcome back, <?php echo clean(explode(' ', $_SESSION['user_name'])[0]); ?>! 👋</h1>
            <p>Here's an overview of your travel activity.</p>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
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
                    <div class="stat-value"><?php echo $confirmed; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">⏳</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $pending; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">💰</div>
                <div class="stat-info">
                    <div class="stat-value" style="font-size:1.2rem;"><?php echo number_format($total_spent); ?></div>
                    <div class="stat-label">LKR Spent</div>
                </div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="dash-section">
            <div class="dash-section-header">
                <h3>📋 Recent Bookings</h3>
                <a href="/globetrek/customer/my-bookings.php" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <?php if (mysqli_num_rows($bookings) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Package</th>
                            <th>Travel Date</th>
                            <th>Persons</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                        <tr>
                            <td>#<?php echo $b['id']; ?></td>
                            <td>
                                <strong><?php echo clean($b['package_name']); ?></strong><br>
                                <small style="color:var(--text-light);">📍 <?php echo clean($b['destination']); ?></small>
                            </td>
                            <td><?php echo formatDate($b['travel_date']); ?></td>
                            <td><?php echo $b['num_persons']; ?></td>
                            <td><?php echo formatPrice($b['total_price']); ?></td>
                            <td><?php echo getStatusBadge($b['booking_status']); ?></td>
                            <td><?php echo getStatusBadge($b['payment_status']); ?></td>
                            <td>
                                <?php if ($b['payment_status'] === 'pending' && $b['booking_status'] !== 'cancelled'): ?>
                                    <a href="/globetrek/customer/payment.php?booking_id=<?php echo $b['id']; ?>" class="btn btn-success btn-sm">Pay Now</a>
                                <?php else: ?>
                                    <a href="/globetrek/customer/my-bookings.php" class="btn btn-secondary btn-sm">Details</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">✈</div>
                <h3>No bookings yet</h3>
                <p>Ready for your next adventure?</p>
                <a href="/globetrek/customer/browse-packages.php" class="btn btn-primary">Browse Packages</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Links -->
        <div class="dash-section">
            <div class="dash-section-header"><h3>🚀 Quick Actions</h3></div>
            <div style="display:flex; gap:15px; flex-wrap:wrap;">
                <a href="/globetrek/customer/browse-packages.php" class="btn btn-primary">✈ Browse Packages</a>
                <a href="/globetrek/customer/queries.php" class="btn btn-secondary">💬 Ask a Question</a>
                <a href="/globetrek/customer/profile.php" class="btn btn-secondary">👤 Update Profile</a>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
