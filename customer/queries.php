<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('customer');
$page_title = 'My Queries';
$uid = (int)$_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$uid"));
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = sanitize($conn, $_POST['subject'] ?? '');
    $message = sanitize($conn, $_POST['message'] ?? '');
    $name    = sanitize($conn, $user['full_name']);
    $email   = sanitize($conn, $user['email']);

    if (empty($subject) || empty($message)) {
        $error = 'Please fill in subject and message.';
    } else {
        $sql = "INSERT INTO queries (user_id, name, email, subject, message)
                VALUES ($uid, '$name', '$email', '$subject', '$message')";
        if (mysqli_query($conn, $sql)) {
            $success = 'Your query has been submitted. We will respond within 24 hours.';
        } else {
            $error = 'Failed to submit query. Please try again.';
        }
    }
}

$queries = mysqli_query($conn, "SELECT * FROM queries WHERE user_id=$uid ORDER BY created_at DESC");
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
            <li><a href="/globetrek/customer/my-bookings.php"><span class="nav-icon">📋</span> My Bookings</a></li>
            <li><a href="/globetrek/customer/queries.php" class="active"><span class="nav-icon">💬</span> My Queries</a></li>
            <li><a href="/globetrek/customer/profile.php"><span class="nav-icon">👤</span> My Profile</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="dashboard-header">
            <h1>💬 My Queries</h1>
            <p>Ask questions and track responses from our team</p>
        </div>

        <!-- New Query Form -->
        <div class="dash-section">
            <div class="dash-section-header">
                <h3>Submit New Query</h3>
            </div>
            <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
            <?php if ($success): echo showAlert($success, 'success'); endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Subject *</label>
                    <input type="text" name="subject" class="form-control" placeholder="What is your query about?"
                           value="<?php echo clean($_POST['subject'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Message *</label>
                    <textarea name="message" class="form-control" rows="4"
                              placeholder="Describe your question in detail..."
                              required><?php echo clean($_POST['message'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Submit Query ✉</button>
            </form>
        </div>

        <!-- Query History -->
        <div class="dash-section">
            <div class="dash-section-header"><h3>Query History</h3></div>
            <?php if (mysqli_num_rows($queries) > 0): ?>
                <?php while ($q = mysqli_fetch_assoc($queries)): ?>
                <div style="border:1px solid var(--border); border-radius:8px; padding:20px; margin-bottom:15px;">
                    <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:12px;">
                        <div>
                            <strong style="color:var(--primary); font-size:1rem;"><?php echo clean($q['subject']); ?></strong>
                            <div style="color:var(--text-light); font-size:0.82rem; margin-top:3px;"><?php echo formatDate($q['created_at']); ?></div>
                        </div>
                        <?php echo getStatusBadge($q['status']); ?>
                    </div>
                    <p style="color:var(--text); font-size:0.92rem; margin-bottom:0; background:var(--light); padding:12px; border-radius:6px;">
                        <?php echo clean($q['message']); ?>
                    </p>
                    <?php if (!empty($q['response'])): ?>
                    <div style="margin-top:12px; background:rgba(26,60,94,0.05); border-left:3px solid var(--primary); padding:12px 15px; border-radius:0 6px 6px 0;">
                        <strong style="color:var(--primary); font-size:0.85rem;">📩 Staff Response:</strong>
                        <p style="margin:5px 0 0; font-size:0.92rem; color:var(--text);"><?php echo clean($q['response']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">💬</div>
                    <h3>No queries yet</h3>
                    <p>Submit your first query above!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
