<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$page_title = 'Tour Packages';

$where = "status='active'";
if (!empty($_GET['category'])) { $cat=$conn?sanitize($conn,$_GET['category']):''; $where.=" AND category='$cat'"; }
if (!empty($_GET['search']))   { $s=sanitize($conn,$_GET['search']); $where.=" AND (package_name LIKE '%$s%' OR destination LIKE '%$s%')"; }
if (!empty($_GET['max_price'])){ $mp=(float)$_GET['max_price']; $where.=" AND price<=$mp"; }

$result = mysqli_query($conn,"SELECT * FROM tour_packages WHERE $where ORDER BY id ASC");
include 'includes/header.php';
?>
<div class="page-header">
    <div class="page-header-bg" style="background-image:url('https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1400&q=80');"></div>
    <div class="page-header-overlay"></div>
    <div class="container">
        <h1>✈ Tour Packages</h1>
        <p>Explore our handcrafted travel experiences</p>
        <div class="breadcrumb"><a href="/globetrek/index.php">Home</a><span>›</span><span>Packages</span></div>
    </div>
</div>
<div class="section">
    <div class="container">
        <form method="GET" class="filter-bar">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Destination or package name..." value="<?php echo clean($_GET['search']??''); ?>">
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach(['cultural'=>'🏛 Cultural','beach'=>'🏖 Beach','adventure'=>'🏔 Adventure','wellness'=>'🧘 Wellness','city'=>'🌆 City'] as $v=>$l): ?>
                    <option value="<?php echo $v; ?>" <?php echo ($_GET['category']??'')===$v?'selected':''; ?>><?php echo $l; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Max Price (LKR)</label>
                <input type="number" name="max_price" class="form-control" placeholder="e.g. 50000" value="<?php echo clean($_GET['max_price']??''); ?>">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="packages.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
            </div>
        </form>
        <?php if(mysqli_num_rows($result)>0): ?>
        <p style="color:var(--text-light);margin-bottom:20px;"><?php echo mysqli_num_rows($result); ?> package(s) found</p>
        <div class="packages-grid">
            <?php while($pkg=mysqli_fetch_assoc($result)): ?>
            <div class="package-card">
                <div class="card-image">
                    <span class="card-category"><?php echo clean($pkg['category']); ?></span>
                    <?php if(!empty($pkg['image_url'])): ?>
                        <img src="<?php echo strip_tags($pkg['image_url']); ?>" alt="<?php echo clean($pkg['package_name']); ?>"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <span class="card-emoji-fallback"><?php echo getCategoryIcon($pkg['category']); ?></span>
                    <?php else: ?>
                        <span><?php echo getCategoryIcon($pkg['category']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <h3><?php echo clean($pkg['package_name']); ?></h3>
                    <div class="card-meta">📍 <?php echo clean($pkg['destination']); ?> &nbsp;|&nbsp; 👥 Max <?php echo (int)$pkg['max_persons']; ?></div>
                    <p class="card-desc"><?php echo substr(clean($pkg['description']),0,110); ?>...</p>
                </div>
                <div class="card-footer">
                    <div>
                        <div class="price"><?php echo formatPrice($pkg['price']); ?> <span>/ person</span></div>
                        <div class="duration">⏱ <?php echo (int)$pkg['duration_days']; ?> Days</div>
                    </div>
                    <a href="package-detail.php?id=<?php echo (int)$pkg['id']; ?>" class="btn btn-primary btn-sm">View →</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state"><div class="empty-icon">✈</div><h3>No Packages Found</h3><p><a href="packages.php">Clear filters</a></p></div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
