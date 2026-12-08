<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('staff');
$page_title = 'Manage Accommodations';
$error = $success = '';
$edit_acc = null;

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM accommodations WHERE id=$did");
    $success = 'Accommodation deleted.';
}

// Edit load
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_acc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM accommodations WHERE id=" . (int)$_GET['edit']));
}

// Add/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($conn, $_POST['name'] ?? '');
    $location = sanitize($conn, $_POST['location'] ?? '');
    $type     = sanitize($conn, $_POST['type'] ?? 'hotel');
    $price    = (float)($_POST['price_per_night'] ?? 0);
    $rating   = (float)($_POST['rating'] ?? 4.0);
    $desc     = sanitize($conn, $_POST['description'] ?? '');
    $edit_id  = (int)($_POST['edit_id'] ?? 0);

    if (empty($name) || empty($location) || $price <= 0) {
        $error = 'Name, location, and price are required.';
    } else {
        if ($edit_id > 0) {
            $sql = "UPDATE accommodations SET name='$name', location='$location', type='$type',
                    price_per_night=$price, rating=$rating, description='$desc' WHERE id=$edit_id";
            $success = 'Accommodation updated.';
        } else {
            $sql = "INSERT INTO accommodations (name, location, type, price_per_night, rating, description)
                    VALUES ('$name', '$location', '$type', $price, $rating, '$desc')";
            $success = 'Accommodation added.';
        }
        if (mysqli_query($conn, $sql)) {
            $edit_acc = null;
        } else {
            $error = 'Database error: ' . mysqli_error($conn);
            $success = '';
        }
    }
}

$accommodations = mysqli_query($conn, "SELECT * FROM accommodations ORDER BY id DESC");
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
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Respond Queries</a></li>
            <li><a href="/globetrek/staff/accommodations.php" class="active"><span class="nav-icon">🏨</span> Accommodations</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>
    <div class="dashboard-main">
        <div class="page-toolbar">
            <h2>🏨 Manage Accommodations</h2>
            <button onclick="toggleForm('acc-form')" class="btn btn-primary">+ Add Accommodation</button>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <!-- Add/Edit Form -->
        <div id="acc-form" class="dash-section" style="<?php echo ($edit_acc || $error) ? '' : 'display:none;'; ?>">
            <div class="dash-section-header">
                <h3><?php echo $edit_acc ? '✏ Edit Accommodation' : '+ Add Accommodation'; ?></h3>
                <?php if (!$edit_acc): ?>
                <button onclick="toggleForm('acc-form')" class="btn btn-secondary btn-sm">✕ Cancel</button>
                <?php endif; ?>
            </div>
            <form method="POST">
                <?php if ($edit_acc): ?><input type="hidden" name="edit_id" value="<?php echo $edit_acc['id']; ?>"><?php endif; ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?php echo $edit_acc ? clean($edit_acc['name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Location *</label>
                        <input type="text" name="location" class="form-control" required
                               value="<?php echo $edit_acc ? clean($edit_acc['location']) : ''; ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" class="form-control">
                            <?php foreach(['hotel','resort','guesthouse','villa'] as $t): ?>
                            <option value="<?php echo $t; ?>" <?php echo ($edit_acc && $edit_acc['type']===$t) ? 'selected':''; ?>><?php echo ucfirst($t); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price per Night (LKR) *</label>
                        <input type="number" name="price_per_night" class="form-control" min="1" step="0.01" required
                               value="<?php echo $edit_acc ? $edit_acc['price_per_night'] : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Rating (0-5)</label>
                        <input type="number" name="rating" class="form-control" min="0" max="5" step="0.1"
                               value="<?php echo $edit_acc ? $edit_acc['rating'] : '4.0'; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo $edit_acc ? clean($edit_acc['description']) : ''; ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo $edit_acc ? 'Update' : 'Add'; ?> Accommodation</button>
                <?php if ($edit_acc): ?>
                    <a href="accommodations.php" class="btn btn-secondary" style="margin-left:8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Table -->
        <div class="dash-section">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>#</th><th>Name</th><th>Location</th><th>Type</th><th>Price/Night</th><th>Rating</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php mysqli_data_seek($accommodations, 0); while ($a = mysqli_fetch_assoc($accommodations)): ?>
                        <tr>
                            <td><?php echo $a['id']; ?></td>
                            <td><strong><?php echo clean($a['name']); ?></strong></td>
                            <td><?php echo clean($a['location']); ?></td>
                            <td><?php echo ucfirst(clean($a['type'])); ?></td>
                            <td><?php echo formatPrice($a['price_per_night']); ?></td>
                            <td><span style="color:var(--gold);"><?php echo $a['rating']; ?> ★</span></td>
                            <td>
                                <a href="?edit=<?php echo $a['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="?delete=<?php echo $a['id']; ?>" class="btn btn-danger btn-sm confirm-delete">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
