<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('customer');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect('/globetrek/customer/browse-packages.php');

$pkg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tour_packages WHERE id=$id AND status='active'"));
if (!$pkg) redirect('/globetrek/customer/browse-packages.php');

$page_title = 'Book: ' . $pkg['package_name'];
$uid = (int)$_SESSION['user_id'];
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $travel_date      = sanitize($conn, $_POST['travel_date'] ?? '');
    $return_date      = sanitize($conn, $_POST['return_date'] ?? '');
    $num_persons      = (int)($_POST['num_persons'] ?? 1);
    $special_requests = sanitize($conn, $_POST['special_requests'] ?? '');
    $booking_date     = date('Y-m-d');

    if (empty($travel_date) || empty($return_date)) {
        $error = 'Please select travel and return dates.';
    } elseif (strtotime($travel_date) <= strtotime('today')) {
        $error = 'Travel date must be in the future.';
    } elseif (strtotime($return_date) <= strtotime($travel_date)) {
        $error = 'Return date must be after travel date.';
    } elseif ($num_persons < 1) {
        $error = 'Number of persons must be at least 1.';
    } elseif ($num_persons > $pkg['max_persons']) {
        $error = 'Maximum ' . $pkg['max_persons'] . ' persons allowed for this package.';
    } else {
        $total_price = $num_persons * $pkg['price'];
        $sql = "INSERT INTO bookings (user_id, package_id, booking_date, travel_date, return_date, num_persons, total_price, special_requests)
                VALUES ($uid, $id, '$booking_date', '$travel_date', '$return_date', $num_persons, $total_price, '$special_requests')";
        if (mysqli_query($conn, $sql)) {
            $booking_id = mysqli_insert_id($conn);
            redirect("/globetrek/customer/payment.php?booking_id=$booking_id");
        } else {
            $error = 'Booking failed. Please try again.';
        }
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
            <li><a href="/globetrek/customer/browse-packages.php" class="active"><span class="nav-icon">✈</span> Browse Packages</a></li>
            <li><a href="/globetrek/customer/my-bookings.php"><span class="nav-icon">📋</span> My Bookings</a></li>
            <li><a href="/globetrek/customer/queries.php"><span class="nav-icon">💬</span> My Queries</a></li>
            <li><a href="/globetrek/customer/profile.php"><span class="nav-icon">👤</span> My Profile</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>

    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>📅 Book Package</h1>
            <p>Fill in your travel details below</p>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>

        <div style="display:grid; grid-template-columns:2fr 1fr; gap:25px;">
            <!-- Booking Form -->
            <div class="dash-section">
                <div class="dash-section-header">
                    <h3>Travel Details</h3>
                </div>
                <form method="POST" id="booking-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="travel_date">Travel Date *</label>
                            <input type="date" id="travel_date" name="travel_date" class="form-control"
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                   value="<?php echo clean($_POST['travel_date'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="return_date">Return Date *</label>
                            <input type="date" id="return_date" name="return_date" class="form-control"
                                   value="<?php echo clean($_POST['return_date'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="num_persons">Number of Persons * (Max: <?php echo (int)$pkg['max_persons']; ?>)</label>
                        <input type="number" id="num_persons" name="num_persons" class="form-control"
                               min="1" max="<?php echo (int)$pkg['max_persons']; ?>"
                               value="<?php echo (int)($_POST['num_persons'] ?? 1); ?>" required>
                        <div class="form-text">Price: <?php echo formatPrice($pkg['price']); ?> × persons =
                            <strong id="total_price_display">
                                <?php echo formatPrice((int)($_POST['num_persons'] ?? 1) * $pkg['price']); ?>
                            </strong>
                        </div>
                        <input type="hidden" id="price_per_person" value="<?php echo $pkg['price']; ?>">
                        <input type="hidden" id="calculated_total" name="calculated_total" value="<?php echo $pkg['price']; ?>">
                    </div>
                    <div class="form-group">
                        <label for="special_requests">Special Requests (Optional)</label>
                        <textarea id="special_requests" name="special_requests" class="form-control" rows="4"
                                  placeholder="Any dietary requirements, room preferences, accessibility needs..."><?php echo clean($_POST['special_requests'] ?? ''); ?></textarea>
                    </div>
                    <div style="display:flex; gap:12px;">
                        <button type="submit" class="btn btn-primary btn-lg">Proceed to Payment 💳</button>
                        <a href="/globetrek/customer/browse-packages.php" class="btn btn-secondary btn-lg">← Back</a>
                    </div>
                </form>
            </div>

            <!-- Package Summary -->
            <div>
                <div class="booking-sidebar">
                    <div style="font-size:3rem; text-align:center; margin-bottom:15px;"><?php echo getCategoryIcon($pkg['category']); ?></div>
                    <h3 style="color:var(--primary); margin-bottom:5px;"><?php echo clean($pkg['package_name']); ?></h3>
                    <p style="color:var(--text-light); font-size:0.88rem; margin-bottom:20px;">📍 <?php echo clean($pkg['destination']); ?></p>

                    <div class="package-highlights">
                        <div class="highlight-item">
                            <div class="highlight-icon">💰</div>
                            <div class="highlight-text">
                                <strong>Price per Person</strong>
                                <span><?php echo formatPrice($pkg['price']); ?></span>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <div class="highlight-icon">⏱</div>
                            <div class="highlight-text">
                                <strong>Duration</strong>
                                <span><?php echo (int)$pkg['duration_days']; ?> Days</span>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <div class="highlight-icon">👥</div>
                            <div class="highlight-text">
                                <strong>Max Group Size</strong>
                                <span><?php echo (int)$pkg['max_persons']; ?> persons</span>
                            </div>
                        </div>
                    </div>

                    <div style="background:var(--light); padding:15px; border-radius:8px; margin-top:20px; font-size:0.85rem; color:var(--text-light);">
                        ℹ You'll be redirected to the payment page after submitting this form.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
