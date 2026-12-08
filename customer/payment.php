<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('customer');

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$uid = (int)$_SESSION['user_id'];

if (!$booking_id) redirect('/globetrek/customer/my-bookings.php');

// Get booking with package info
$booking = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT b.*, p.package_name, p.destination, p.duration_days, p.category
     FROM bookings b JOIN tour_packages p ON b.package_id=p.id
     WHERE b.id=$booking_id AND b.user_id=$uid"));

if (!$booking) redirect('/globetrek/customer/my-bookings.php');
if ($booking['payment_status'] === 'paid') redirect('/globetrek/customer/my-bookings.php');

$page_title = 'Payment';
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = sanitize($conn, $_POST['payment_method'] ?? '');
    $valid_methods  = ['credit_card','debit_card','bank_transfer','cash'];

    if (!in_array($payment_method, $valid_methods)) {
        $error = 'Please select a valid payment method.';
    } else {
        $transaction_id = generateTransactionId();
        $amount = (float)$booking['total_price'];

        // Insert payment
        $sql = "INSERT INTO payments (booking_id, user_id, amount, payment_method, transaction_id, status)
                VALUES ($booking_id, $uid, $amount, '$payment_method', '$transaction_id', 'success')";
        mysqli_query($conn, $sql);

        // Update booking
        mysqli_query($conn, "UPDATE bookings SET payment_status='paid', booking_status='confirmed'
                              WHERE id=$booking_id");

        $success = "Payment successful! Transaction ID: <strong>$transaction_id</strong>";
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
            <h1>💳 Payment</h1>
            <p>Complete your booking payment securely</p>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
        <?php if ($success): ?>
            <?php echo showAlert($success, 'success'); ?>
            <div class="dash-section" style="text-align:center; padding:40px;">
                <div style="font-size:4rem; margin-bottom:20px;">🎉</div>
                <h2 style="color:var(--primary);">Booking Confirmed!</h2>
                <p style="color:var(--text-light); margin-bottom:25px;">Your booking has been confirmed. Have a wonderful trip!</p>
                <div style="display:flex; gap:12px; justify-content:center;">
                    <a href="/globetrek/customer/my-bookings.php" class="btn btn-primary btn-lg">View My Bookings</a>
                    <a href="/globetrek/customer/browse-packages.php" class="btn btn-secondary btn-lg">Browse More</a>
                </div>
            </div>
        <?php else: ?>
        <div style="display:grid; grid-template-columns:2fr 1fr; gap:25px;">
            <!-- Payment Form -->
            <div class="dash-section">
                <div class="dash-section-header"><h3>💳 Payment Details</h3></div>
                <form method="POST" id="payment-form">
                    <div class="form-group">
                        <label for="payment_method">Payment Method *</label>
                        <select id="payment_method" name="payment_method" class="form-control" onchange="togglePaymentFields()" required>
                            <option value="">-- Select Payment Method --</option>
                            <option value="credit_card">💳 Credit Card</option>
                            <option value="debit_card">💳 Debit Card</option>
                            <option value="bank_transfer">🏦 Bank Transfer</option>
                            <option value="cash">💵 Cash (Pay at Office)</option>
                        </select>
                    </div>

                    <!-- Card Details (shown for credit/debit) -->
                    <div id="card-section" style="display:none;">
                        <div style="background:linear-gradient(135deg, var(--primary), var(--primary-light)); border-radius:12px; padding:25px; color:white; margin-bottom:20px;">
                            <div style="font-size:0.8rem; opacity:0.7; margin-bottom:20px;">SECURE PAYMENT</div>
                            <div id="card-display" style="font-size:1.4rem; letter-spacing:3px; margin-bottom:20px;">•••• •••• •••• ••••</div>
                            <div style="display:flex; justify-content:space-between;">
                                <div><div style="font-size:0.7rem; opacity:0.7;">CARD HOLDER</div><div id="name-display">YOUR NAME</div></div>
                                <div><div style="font-size:0.7rem; opacity:0.7;">EXPIRES</div><div id="expiry-display">MM/YY</div></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="card_number">Card Number *</label>
                            <input type="text" id="card_number" name="card_number" class="form-control"
                                   placeholder="1234 5678 9012 3456" maxlength="19">
                        </div>
                        <div class="form-group">
                            <label for="card_name">Card Holder Name *</label>
                            <input type="text" id="card_name" name="card_name" class="form-control"
                                   placeholder="Name as on card">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="expiry_date">Expiry Date *</label>
                                <input type="text" id="expiry_date" name="expiry_date" class="form-control"
                                       placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="form-group">
                                <label for="cvv">CVV *</label>
                                <input type="text" id="cvv" name="cvv" class="form-control"
                                       placeholder="123" maxlength="4">
                            </div>
                        </div>
                    </div>

                    <!-- Bank Transfer details -->
                    <div id="bank-section" style="display:none;">
                        <div style="background:var(--light); padding:20px; border-radius:8px; margin-bottom:20px;">
                            <h4 style="color:var(--primary); margin-bottom:15px;">Bank Transfer Details</h4>
                            <p><strong>Bank:</strong> Commercial Bank of Ceylon</p>
                            <p><strong>Account Name:</strong> GlobeTrek Adventures Pvt Ltd</p>
                            <p><strong>Account Number:</strong> 8012345678</p>
                            <p><strong>Branch:</strong> Colombo 03</p>
                            <p style="margin:0;"><strong>Reference:</strong> Booking #<?php echo $booking_id; ?></p>
                        </div>
                    </div>

                    <div style="display:flex; align-items:center; gap:10px; padding:15px; background:rgba(40,167,69,0.08); border-radius:8px; margin-bottom:20px;">
                        <span style="font-size:1.5rem;">🔒</span>
                        <span style="font-size:0.88rem; color:var(--text-light);">Your payment is secured with 256-bit SSL encryption.</span>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg btn-block">
                        🔒 Confirm Payment — <?php echo formatPrice($booking['total_price']); ?>
                    </button>
                </form>
            </div>

            <!-- Order Summary -->
            <div>
                <div class="booking-sidebar">
                    <h3 style="color:var(--primary); margin-bottom:20px;">Order Summary</h3>
                    <div style="font-size:2.5rem; text-align:center; margin-bottom:15px;"><?php echo getCategoryIcon($booking['category']); ?></div>
                    <h4 style="color:var(--primary);"><?php echo clean($booking['package_name']); ?></h4>
                    <p style="color:var(--text-light); font-size:0.88rem; margin-bottom:20px;">📍 <?php echo clean($booking['destination']); ?></p>

                    <div class="price-breakdown">
                        <div class="price-row">
                            <span>Travel Date</span>
                            <span><?php echo formatDate($booking['travel_date']); ?></span>
                        </div>
                        <div class="price-row">
                            <span>Return Date</span>
                            <span><?php echo formatDate($booking['return_date']); ?></span>
                        </div>
                        <div class="price-row">
                            <span>Persons</span>
                            <span><?php echo $booking['num_persons']; ?></span>
                        </div>
                        <div class="price-row total">
                            <span>Total Amount</span>
                            <span><?php echo formatPrice($booking['total_price']); ?></span>
                        </div>
                    </div>

                    <div style="margin-top:15px; padding:12px; background:var(--light); border-radius:8px; font-size:0.82rem; color:var(--text-light);">
                        Booking ID: <strong>#<?php echo $booking_id; ?></strong>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
// Live card preview
document.getElementById('card_number')?.addEventListener('input', function() {
    document.getElementById('card-display').textContent = this.value || '•••• •••• •••• ••••';
});
document.getElementById('card_name')?.addEventListener('input', function() {
    document.getElementById('name-display').textContent = this.value.toUpperCase() || 'YOUR NAME';
});
document.getElementById('expiry_date')?.addEventListener('input', function() {
    document.getElementById('expiry-display').textContent = this.value || 'MM/YY';
});
</script>
<?php include '../includes/footer.php'; ?>
