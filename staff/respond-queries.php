<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('staff');
$page_title = 'Respond to Queries';
$sid = (int)$_SESSION['user_id'];
$error = $success = '';

// Handle response
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qid      = (int)($_POST['query_id'] ?? 0);
    $response = sanitize($conn, $_POST['response'] ?? '');
    $status   = sanitize($conn, $_POST['status'] ?? 'responded');

    if ($qid && !empty($response)) {
        mysqli_query($conn, "UPDATE queries SET response='$response', status='$status', responded_by=$sid WHERE id=$qid");
        $success = 'Response submitted successfully.';
    } else {
        $error = 'Query ID and response are required.';
    }
}

$queries = mysqli_query($conn,
    "SELECT q.*, u.full_name as responder_name FROM queries q
     LEFT JOIN users u ON q.responded_by=u.id
     ORDER BY FIELD(q.status,'open','responded','closed'), q.created_at DESC");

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
            <li><a href="/globetrek/staff/manage-bookings.php"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php" class="active"><span class="nav-icon">💬</span> Respond Queries</a></li>
            <li><a href="/globetrek/staff/accommodations.php"><span class="nav-icon">🏨</span> Accommodations</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="page-toolbar">
            <h2>💬 Customer Queries</h2>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <?php if (mysqli_num_rows($queries) > 0): while ($q = mysqli_fetch_assoc($queries)): ?>
        <div class="dash-section" style="margin-bottom:20px;">
            <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:15px;">
                <div>
                    <h4 style="color:var(--primary);"><?php echo clean($q['subject']); ?></h4>
                    <small style="color:var(--text-light);">
                        From: <strong><?php echo clean($q['name']); ?></strong> (<?php echo clean($q['email']); ?>)
                        &nbsp;|&nbsp; <?php echo formatDate($q['created_at']); ?>
                    </small>
                </div>
                <?php echo getStatusBadge($q['status']); ?>
            </div>

            <div style="background:var(--light); padding:15px; border-radius:8px; margin-bottom:15px;">
                <p style="margin:0; color:var(--text);"><?php echo nl2br(clean($q['message'])); ?></p>
            </div>

            <?php if (!empty($q['response'])): ?>
            <div style="background:rgba(26,60,94,0.05); border-left:3px solid var(--primary); padding:12px 15px; border-radius:0 6px 6px 0; margin-bottom:15px;">
                <strong style="color:var(--primary); font-size:0.85rem;">📩 Response by <?php echo clean($q['responder_name'] ?? 'Staff'); ?>:</strong>
                <p style="margin:5px 0 0; color:var(--text);"><?php echo nl2br(clean($q['response'])); ?></p>
            </div>
            <?php endif; ?>

            <?php if ($q['status'] !== 'closed'): ?>
            <form method="POST">
                <input type="hidden" name="query_id" value="<?php echo $q['id']; ?>">
                <div class="form-group">
                    <label><?php echo empty($q['response']) ? 'Write Response' : 'Update Response'; ?> *</label>
                    <textarea name="response" class="form-control" rows="3"
                              placeholder="Type your response to the customer..."
                              required><?php echo clean($q['response'] ?? ''); ?></textarea>
                </div>
                <div style="display:flex; gap:10px; align-items:center;">
                    <select name="status" class="form-control" style="width:auto;">
                        <option value="responded" <?php echo $q['status']==='responded' ? 'selected':''; ?>>Responded</option>
                        <option value="closed"    <?php echo $q['status']==='closed'    ? 'selected':''; ?>>Closed</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Submit Response</button>
                </div>
            </form>
            <?php else: ?>
            <div style="color:var(--text-light); font-size:0.85rem; font-style:italic;">This query is closed.</div>
            <?php endif; ?>
        </div>
        <?php endwhile; else: ?>
        <div class="dash-section">
            <div class="empty-state">
                <div class="empty-icon">💬</div>
                <h3>No queries found</h3>
                <p>All queries have been handled!</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
