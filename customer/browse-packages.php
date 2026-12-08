<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
checkRole('customer');
$page_title = 'Browse Packages';

$where = "status='active'";
if (!empty($_GET['category'])) {
    $cat = sanitize($conn, $_GET['category']);
    $where .= " AND category='$cat'";
}
if (!empty($_GET['search'])) {
    $s = sanitize($conn, $_GET['search']);
    $where .= " AND (package_name LIKE '%$s%' OR destination LIKE '%$s%')";
}
if (!empty($_GET['max_price'])) {
    $mp = (float)$_GET['max_price'];
    $where .= " AND price <= $mp";
}

$result = mysqli_query($conn, "SELECT * FROM tour_packages WHERE $where ORDER BY id ASC");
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
            <h1>✈ Browse Packages</h1>
            <p>Find your perfect adventure — check availability before booking!</p>
        </div>

        <!-- Filters -->
        <form method="GET" class="filter-bar" style="background:white; margin-bottom:25px;">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Destination or name..."
                       value="<?php echo clean($_GET['search'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <option value="cultural"  <?php if(($_GET['category']??'')==='cultural')  echo 'selected'; ?>>🏛 Cultural</option>
                    <option value="beach"     <?php if(($_GET['category']??'')==='beach')     echo 'selected'; ?>>🏖 Beach</option>
                    <option value="adventure" <?php if(($_GET['category']??'')==='adventure') echo 'selected'; ?>>🏔 Adventure</option>
                    <option value="wellness"  <?php if(($_GET['category']??'')==='wellness')  echo 'selected'; ?>>🧘 Wellness</option>
                    <option value="city"      <?php if(($_GET['category']??'')==='city')      echo 'selected'; ?>>🌆 City</option>
                </select>
            </div>
            <div class="form-group">
                <label>Max Price (LKR)</label>
                <input type="number" name="max_price" class="form-control" placeholder="e.g. 50000"
                       value="<?php echo clean($_GET['max_price'] ?? ''); ?>">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">🔍 Search</button>
                <a href="browse-packages.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
            </div>
        </form>

        <?php if (mysqli_num_rows($result) > 0): ?>
        <p style="color:var(--text-light); margin-bottom:20px;"><?php echo mysqli_num_rows($result); ?> package(s) found</p>
        <div class="packages-grid">
            <?php while ($pkg = mysqli_fetch_assoc($result)):

                // Availability check — confirmed bookings on upcoming dates
                $pkg_id = (int)$pkg['id'];
                $today = date('Y-m-d');
                $booked_count = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT COALESCE(SUM(num_persons),0) as total FROM bookings
                     WHERE package_id=$pkg_id
                     AND booking_status IN ('pending','confirmed')
                     AND travel_date >= '$today'"))['total'];

                $available_spots = (int)$pkg['max_persons'] - (int)$booked_count;
                $is_available = $available_spots > 0;
            ?>
            <div class="package-card" style="<?php echo !$is_available ? 'opacity:0.75;' : ''; ?>">
                <div class="card-image" style="position:relative; overflow:hidden;">
                    <span class="card-category"><?php echo clean($pkg['category']); ?></span>
                    <?php if (!empty($pkg['image_url'])): ?>
                        <img src="<?php echo strip_tags($pkg['image_url']); ?>"
                             alt="<?php echo clean($pkg['package_name']); ?>"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <span class="card-emoji-fallback" style="display:none; font-size:5rem; align-items:center; justify-content:center; height:100%; position:absolute; inset:0; background:linear-gradient(135deg,var(--primary),var(--primary-light));">
                            <?php echo getCategoryIcon($pkg['category']); ?>
                        </span>
                    <?php else: ?>
                        <span style="font-size:5rem;"><?php echo getCategoryIcon($pkg['category']); ?></span>
                    <?php endif; ?>

                    <!-- Availability Badge on image -->
                    <div style="position:absolute; top:40px; right:10px;">
                        <?php if ($is_available): ?>
                            <span style="background:#28a745; color:white; padding:4px 10px; border-radius:20px; font-size:0.72rem; font-weight:700;">
                                ✅ Available
                            </span>
                        <?php else: ?>
                            <span style="background:#dc3545; color:white; padding:4px 10px; border-radius:20px; font-size:0.72rem; font-weight:700;">
                                🔴 Fully Booked
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-body">
                    <h3><?php echo clean($pkg['package_name']); ?></h3>
                    <div class="card-meta">📍 <?php echo clean($pkg['destination']); ?> &nbsp;|&nbsp; 👥 Max <?php echo (int)$pkg['max_persons']; ?></div>
                    <p class="card-desc"><?php echo substr(clean($pkg['description']), 0, 100); ?>...</p>

                    <!-- Availability Bar -->
                    <div style="margin-top:10px;">
                        <div style="display:flex; justify-content:space-between; font-size:0.78rem; color:var(--text-light); margin-bottom:4px;">
                            <span>Spots Available</span>
                            <span><strong style="color:<?php echo $is_available ? 'var(--success)' : 'var(--danger)'; ?>">
                                <?php echo max(0, $available_spots); ?></strong> / <?php echo (int)$pkg['max_persons']; ?>
                            </span>
                        </div>
                        <div style="background:var(--border); border-radius:10px; height:6px; overflow:hidden;">
                            <?php
                            $pct = $pkg['max_persons'] > 0
                                ? min(100, ($booked_count / $pkg['max_persons']) * 100)
                                : 100;
                            $bar_color = $pct >= 100 ? '#dc3545' : ($pct >= 70 ? '#ffc107' : '#28a745');
                            ?>
                            <div style="width:<?php echo $pct; ?>%; background:<?php echo $bar_color; ?>; height:100%; border-radius:10px; transition:width 0.3s;"></div>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <div>
                        <div class="price"><?php echo formatPrice($pkg['price']); ?> <span>/ person</span></div>
                        <div class="duration">⏱ <?php echo (int)$pkg['duration_days']; ?> Days</div>
                    </div>
                    <?php if ($is_available): ?>
                        <a href="/globetrek/customer/book-package.php?id=<?php echo $pkg_id; ?>" class="btn btn-primary btn-sm">Book Now →</a>
                    <?php else: ?>
                        <button class="btn btn-sm" disabled
                            style="background:var(--border); color:var(--text-light); cursor:not-allowed;">
                            Fully Booked
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">✈</div>
            <h3>No packages found</h3>
            <p><a href="browse-packages.php">Clear filters</a> to see all packages.</p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
