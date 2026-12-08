<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { redirect('/globetrek/packages.php'); }

$pkg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tour_packages WHERE id=$id AND status='active'"));
if (!$pkg) { redirect('/globetrek/packages.php'); }

$page_title = $pkg['package_name'];

// Fetch reviews
$reviews_res = mysqli_query($conn,
    "SELECT r.*, u.full_name FROM reviews r JOIN users u ON r.user_id=u.id WHERE r.package_id=$id ORDER BY r.created_at DESC");

// Average rating
$avg_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM reviews WHERE package_id=$id"));

include 'includes/header.php';
?>
<div class="page-header"><div class="page-header-bg" style="background-image:url('https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1400&q=80');"></div><div class="page-header-overlay"></div>
    <div class="container">
        <h1><?php echo clean($pkg['package_name']); ?></h1>
        <p>📍 <?php echo clean($pkg['destination']); ?></p>
        <div class="breadcrumb">
            <a href="/globetrek/index.php">Home</a> <span>›</span>
            <a href="/globetrek/packages.php">Packages</a> <span>›</span>
            <span><?php echo clean($pkg['package_name']); ?></span>
        </div>
    </div>
</div>

<div class="section">
    <div class="container">
        <div class="package-detail-grid">
            <!-- Left: Details -->
            <div>
                <div style="height:360px; border-radius:var(--radius); overflow:hidden; margin-bottom:30px; position:relative; background:linear-gradient(135deg, var(--primary), var(--primary-light));">
                    <?php if (!empty($pkg['image_url'])): ?>
                        <img src="<?php echo strip_tags($pkg['image_url']); ?>"
                             alt="<?php echo clean($pkg['package_name']); ?>"
                             style="width:100%; height:100%; object-fit:cover; display:block;"
                             onerror="this.style.display='none';">
                    <?php else: ?>
                        <div style="display:flex; align-items:center; justify-content:center; height:100%; font-size:8rem;">
                            <?php echo getCategoryIcon($pkg['category']); ?>
                        </div>
                    <?php endif; ?>
                    <div style="position:absolute; bottom:0; left:0; right:0; height:120px; background:linear-gradient(transparent, rgba(0,0,0,0.65));"></div>
                    <div style="position:absolute; bottom:20px; left:20px; color:white;">
                        <span style="background:var(--gold); color:var(--primary); padding:4px 14px; border-radius:20px; font-size:0.8rem; font-weight:700; text-transform:uppercase; font-family:var(--font-main);">
                            <?php echo getCategoryIcon($pkg['category']); ?> <?php echo clean($pkg['category']); ?>
                        </span>
                        <h2 style="margin:8px 0 0; font-size:1.6rem; text-shadow:0 2px 8px rgba(0,0,0,0.5);">
                            <?php echo clean($pkg['package_name']); ?>
                        </h2>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3>📋 Package Overview</h3></div>
                    <div class="card-content">
                        <p style="font-size:1.05rem; line-height:1.8; color:var(--text);"><?php echo nl2br(clean($pkg['description'])); ?></p>
                        <div style="display:flex; gap:20px; flex-wrap:wrap; margin-top:20px;">
                            <div style="background:var(--light); padding:15px 20px; border-radius:8px; text-align:center; flex:1; min-width:120px;">
                                <div style="font-size:1.5rem;">📅</div>
                                <div style="font-weight:700; color:var(--primary);"><?php echo (int)$pkg['duration_days']; ?> Days</div>
                                <div style="font-size:0.8rem; color:var(--text-light);">Duration</div>
                            </div>
                            <div style="background:var(--light); padding:15px 20px; border-radius:8px; text-align:center; flex:1; min-width:120px;">
                                <div style="font-size:1.5rem;">👥</div>
                                <div style="font-weight:700; color:var(--primary);"><?php echo (int)$pkg['max_persons']; ?> Max</div>
                                <div style="font-size:0.8rem; color:var(--text-light);">Group Size</div>
                            </div>
                            <div style="background:var(--light); padding:15px 20px; border-radius:8px; text-align:center; flex:1; min-width:120px;">
                                <div style="font-size:1.5rem;"><?php echo getCategoryIcon($pkg['category']); ?></div>
                                <div style="font-weight:700; color:var(--primary); text-transform:capitalize;"><?php echo clean($pkg['category']); ?></div>
                                <div style="font-size:0.8rem; color:var(--text-light);">Category</div>
                            </div>
                            <div style="background:var(--light); padding:15px 20px; border-radius:8px; text-align:center; flex:1; min-width:120px;">
                                <div style="font-size:1.5rem;">⭐</div>
                                <div style="font-weight:700; color:var(--primary);"><?php echo $avg_row['cnt'] > 0 ? round($avg_row['avg_r'],1) : 'N/A'; ?></div>
                                <div style="font-size:0.8rem; color:var(--text-light);"><?php echo $avg_row['cnt']; ?> Reviews</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reviews -->
                <div class="card" style="margin-top:25px;">
                    <div class="card-header"><h3>⭐ Customer Reviews</h3></div>
                    <div class="card-content">
                        <?php if (mysqli_num_rows($reviews_res) > 0): ?>
                            <?php while ($review = mysqli_fetch_assoc($reviews_res)): ?>
                                <div style="padding:15px 0; border-bottom:1px solid var(--border);">
                                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                                        <strong style="color:var(--primary);"><?php echo clean($review['full_name']); ?></strong>
                                        <span style="color:var(--gold);"><?php echo getStarRating($review['rating']); ?></span>
                                    </div>
                                    <p style="margin:0; color:var(--text-light); font-size:0.92rem;"><?php echo clean($review['comment']); ?></p>
                                    <small style="color:#aaa;"><?php echo formatDate($review['created_at']); ?></small>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="color:var(--text-light);">No reviews yet. Be the first to review!</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Booking Sidebar -->
            <div>
                <div class="booking-sidebar">
                    <div class="price-big"><?php echo formatPrice($pkg['price']); ?></div>
                    <div class="price-note">per person</div>

                    <hr style="margin:20px 0; border-color:var(--border);">

                    <div class="package-highlights">
                        <div class="highlight-item">
                            <div class="highlight-icon">📍</div>
                            <div class="highlight-text">
                                <strong>Destination</strong>
                                <span><?php echo clean($pkg['destination']); ?></span>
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
                                <strong>Group Size</strong>
                                <span>Up to <?php echo (int)$pkg['max_persons']; ?> persons</span>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <div class="highlight-icon">🏷</div>
                            <div class="highlight-text">
                                <strong>Category</strong>
                                <span style="text-transform:capitalize;"><?php echo clean($pkg['category']); ?></span>
                            </div>
                        </div>
                    </div>

                    <hr style="margin:20px 0; border-color:var(--border);">

                    <?php if (isLoggedIn() && getUserType() === 'customer'): ?>
                        <a href="/globetrek/customer/book-package.php?id=<?php echo (int)$pkg['id']; ?>" class="btn btn-primary btn-block btn-lg">
                            📅 Book This Package
                        </a>
                    <?php elseif (!isLoggedIn()): ?>
                        <a href="/globetrek/login.php" class="btn btn-primary btn-block btn-lg">Login to Book</a>
                        <p style="text-align:center; margin-top:12px; font-size:0.85rem; color:var(--text-light);">
                            <a href="/globetrek/register.php">Create a free account</a> to book
                        </p>
                    <?php endif; ?>

                    <div style="margin-top:20px; padding:15px; background:var(--light); border-radius:8px; text-align:center;">
                        <p style="font-size:0.82rem; color:var(--text-light); margin:0;">
                            📞 Need help? Call us at<br><strong style="color:var(--primary);">+94 11 234 5678</strong>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
