<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$page_title = 'Accommodation';

$where = '1=1';
if (!empty($_GET['type'])) {
    $t = sanitize($conn, $_GET['type']);
    $where .= " AND type='$t'";
}
if (!empty($_GET['search'])) {
    $s = sanitize($conn, $_GET['search']);
    $where .= " AND (name LIKE '%$s%' OR location LIKE '%$s%')";
}

$result = mysqli_query($conn, "SELECT * FROM accommodations WHERE $where ORDER BY rating DESC");

$acc_icons = ['hotel'=>'🏨','resort'=>'🏝','guesthouse'=>'🏡','villa'=>'🏰'];

include 'includes/header.php';
?>
<div class="page-header"><div class="page-header-bg" style="background-image:url('https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1400&q=80');"></div><div class="page-header-overlay"></div>
    <div class="container">
        <h1>🏨 Accommodation</h1>
        <p>Carefully selected stays for every budget and style</p>
        <div class="breadcrumb">
            <a href="/globetrek/index.php">Home</a> <span>›</span>
            <span>Accommodation</span>
        </div>
    </div>
</div>

<div class="section">
    <div class="container">
        <form method="GET" class="filter-bar">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Hotel name or location..."
                       value="<?php echo clean($_GET['search'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Type</label>
                <select name="type" class="form-control">
                    <option value="">All Types</option>
                    <option value="hotel"      <?php if(($_GET['type']??'')==='hotel')      echo 'selected'; ?>>Hotel</option>
                    <option value="resort"     <?php if(($_GET['type']??'')==='resort')     echo 'selected'; ?>>Resort</option>
                    <option value="guesthouse" <?php if(($_GET['type']??'')==='guesthouse') echo 'selected'; ?>>Guesthouse</option>
                    <option value="villa"      <?php if(($_GET['type']??'')==='villa')      echo 'selected'; ?>>Villa</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="accommodation.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
            </div>
        </form>

        <div class="accommodation-grid">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($acc = mysqli_fetch_assoc($result)): ?>
                    <div class="accommodation-card">
                        <div class="acc-image" style="position:relative; overflow:hidden;">
                            <?php if (!empty($acc['image_url'])): ?>
                                <img src="<?php echo strip_tags($acc['image_url']); ?>"
                                     alt="<?php echo clean($acc['name']); ?>"
                                     style="width:100%; height:100%; object-fit:cover; display:block;"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <span style="display:none; align-items:center; justify-content:center; height:100%; font-size:4rem; background:linear-gradient(135deg,var(--primary),var(--primary-light));">
                                    <?php echo $acc_icons[$acc['type']] ?? '🏨'; ?>
                                </span>
                            <?php else: ?>
                                <span style="font-size:4rem;"><?php echo $acc_icons[$acc['type']] ?? '🏨'; ?></span>
                            <?php endif; ?>
                            <div style="position:absolute; top:12px; left:12px;">
                                <span style="background:white; color:var(--primary); padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:700;">
                                    <?php echo ucfirst(clean($acc['type'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="acc-body">
                            <h3 style="color:var(--primary); margin-bottom:5px;"><?php echo clean($acc['name']); ?></h3>
                            <div style="color:var(--text-light); font-size:0.88rem; margin-bottom:8px;">📍 <?php echo clean($acc['location']); ?></div>
                            <div class="acc-rating">
                                <?php echo getStarRating((int)$acc['rating']); ?>
                                <span style="color:var(--text); font-size:0.85rem;">(<?php echo $acc['rating']; ?>)</span>
                            </div>
                            <p style="color:var(--text-light); font-size:0.88rem; margin:10px 0;"><?php echo clean($acc['description']); ?></p>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:15px;">
                                <div>
                                    <strong style="color:var(--primary); font-size:1.1rem;"><?php echo formatPrice($acc['price_per_night']); ?></strong>
                                    <div style="font-size:0.78rem; color:var(--text-light);">per night</div>
                                </div>
                                <a href="/globetrek/contact.php" class="btn btn-primary btn-sm">Enquire</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state" style="grid-column:1/-1;">
                    <div class="empty-icon">🏨</div>
                    <h3>No accommodations found</h3>
                    <p><a href="accommodation.php">Clear filters</a> to see all options.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
