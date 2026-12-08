<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('customer');
$page_title = 'My Bookings';
$uid = (int)$_SESSION['user_id'];

// Handle cancellation
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $bid = (int)$_GET['cancel'];
    mysqli_query($conn, "UPDATE bookings SET booking_status='cancelled', payment_status='cancelled'
                         WHERE id=$bid AND user_id=$uid AND booking_status='pending'");
    redirect('/globetrek/customer/my-bookings.php?msg=cancelled');
}

$msg = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled') {
    $msg = showAlert('Booking cancelled successfully.', 'warning');
}

$bookings = mysqli_query($conn,
    "SELECT b.*, p.package_name, p.destination, p.category, p.duration_days
     FROM bookings b JOIN tour_packages p ON b.package_id=p.id
     WHERE b.user_id=$uid ORDER BY b.created_at DESC");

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
            <li><a href="/globetrek/customer/my-bookings.php" class="active"><span class="nav-icon">📋</span> My Bookings</a></li>
            <li><a href="/globetrek/customer/queries.php"><span class="nav-icon">💬</span> My Queries</a></li>
            <li><a href="/globetrek/customer/profile.php"><span class="nav-icon">👤</span> My Profile</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>📋 My Bookings</h1>
            <p>Track and manage all your travel bookings</p>
        </div>

        <?php echo $msg; ?>

        <?php if (mysqli_num_rows($bookings) > 0): ?>
        <div class="dash-section">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Package</th>
                            <th>Travel Date</th>
                            <th>Return Date</th>
                            <th>Persons</th>
                            <th>Total</th>
                            <th>Booking</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                        <tr>
                            <td><strong>#<?php echo $b['id']; ?></strong></td>
                            <td>
                                <strong><?php echo clean($b['package_name']); ?></strong><br>
                                <small style="color:var(--text-light);">📍 <?php echo clean($b['destination']); ?> | ⏱ <?php echo $b['duration_days']; ?> days</small>
                            </td>
                            <td><?php echo formatDate($b['travel_date']); ?></td>
                            <td><?php echo formatDate($b['return_date']); ?></td>
                            <td style="text-align:center;"><?php echo $b['num_persons']; ?></td>
                            <td><?php echo formatPrice($b['total_price']); ?></td>
                            <td><?php echo getStatusBadge($b['booking_status']); ?></td>
                            <td><?php echo getStatusBadge($b['payment_status']); ?></td>
                            <td>
                                <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                    <?php if ($b['payment_status'] === 'pending' && $b['booking_status'] !== 'cancelled'): ?>
                                        <a href="/globetrek/customer/payment.php?booking_id=<?php echo $b['id']; ?>" class="btn btn-success btn-sm">Pay</a>
                                        <a href="?cancel=<?php echo $b['id']; ?>" class="btn btn-danger btn-sm confirm-delete">Cancel</a>
                                    <?php else: ?>
                                        <span style="font-size:0.8rem; color:var(--text-light);">
                                            Booked: <?php echo formatDate($b['created_at']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php if (!empty($b['special_requests'])): ?>
                        <tr style="background:#fafafa;">
                            <td colspan="9" style="padding:8px 16px; font-size:0.82rem; color:var(--text-light);">
                                💬 Special Requests: <?php echo clean($b['special_requests']); ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="dash-section">
            <div class="empty-state">
                <div class="empty-icon">✈</div>
                <h3>No Bookings Yet</h3>
                <p>You haven't made any bookings. Start exploring our packages!</p>
                <a href="/globetrek/customer/browse-packages.php" class="btn btn-primary">Browse Packages</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
