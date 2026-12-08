<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$page_title = 'Home';

$featured_result = mysqli_query($conn, "SELECT * FROM tour_packages WHERE status='active' ORDER BY id ASC LIMIT 4");
$total_packages  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM tour_packages WHERE status='active'"))['c'];
$total_bookings  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings"))['c'];
$total_customers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE user_type='customer'"))['c'];

include 'includes/header.php';
?>
<!-- HERO with Unsplash travel photo bg -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">✈ Sri Lanka's #1 Travel Company</div>
            <h1>Discover the World with <span>GlobeTrek</span> Adventures</h1>
            <p>From the ancient wonders of Sri Lanka to exotic international destinations — we craft unforgettable journeys tailored just for you.</p>
            <div class="hero-btns">
                <a href="packages.php" class="btn btn-primary btn-lg">🗺 Explore Packages</a>
                <a href="contact.php"  class="btn btn-outline btn-lg">📞 Talk to an Expert</a>
            </div>
            <div class="hero-stats">
                <div class="stat-item"><div class="stat-number"><?php echo $total_packages; ?>+</div><div class="stat-label">Tour Packages</div></div>
                <div class="stat-item"><div class="stat-number"><?php echo $total_customers; ?>+</div><div class="stat-label">Happy Travelers</div></div>
                <div class="stat-item"><div class="stat-number"><?php echo $total_bookings; ?>+</div><div class="stat-label">Trips Completed</div></div>
                <div class="stat-item"><div class="stat-number">15+</div><div class="stat-label">Destinations</div></div>
            </div>
        </div>
    </div>
</section>

<!-- FEATURED PACKAGES -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Featured Tour Packages</h2>
            <p>Handpicked experiences for every type of traveler.</p>
            <div class="section-title-line"></div>
        </div>
        <div class="packages-grid">
            <?php while ($pkg = mysqli_fetch_assoc($featured_result)): ?>
            <div class="package-card">
                <div class="card-image">
                    <span class="card-category"><?php echo clean($pkg['category']); ?></span>
                    <?php if (!empty($pkg['image_url'])): ?>
                        <img src="<?php echo strip_tags($pkg['image_url']); ?>" alt="<?php echo clean($pkg['package_name']); ?>"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <span class="card-emoji-fallback"><?php echo getCategoryIcon($pkg['category']); ?></span>
                    <?php else: ?>
                        <span><?php echo getCategoryIcon($pkg['category']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <h3><?php echo clean($pkg['package_name']); ?></h3>
                    <div class="card-meta">📍 <?php echo clean($pkg['destination']); ?></div>
                    <p class="card-desc"><?php echo substr(clean($pkg['description']),0,100); ?>...</p>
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
        <div style="text-align:center;margin-top:40px;">
            <a href="packages.php" class="btn btn-secondary btn-lg">View All Packages →</a>
        </div>
    </div>
</section>

<!-- WHY CHOOSE US with travel bg strip -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <h2>Why Choose GlobeTrek?</h2>
            <p>We go beyond booking — we craft meaningful travel experiences.</p>
            <div class="section-title-line"></div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:30px;">
            <?php
            $whys = [
                ['🛡','Trusted & Licensed','Licensed by Sri Lanka Tourism Development Authority.'],
                ['💰','Best Price Guarantee','Transparent pricing — no hidden fees, ever.'],
                ['🎯','Tailored Experiences','Every itinerary customized to your style.'],
                ['📞','24/7 Support','Our experts are always available during your trip.'],
            ];
            foreach ($whys as $w): ?>
            <div style="text-align:center;padding:35px 20px;background:white;border-radius:var(--radius);box-shadow:var(--shadow);">
                <div style="font-size:3rem;margin-bottom:15px;"><?php echo $w[0]; ?></div>
                <h4 style="color:var(--primary);margin-bottom:10px;"><?php echo $w[1]; ?></h4>
                <p style="color:var(--text-light);font-size:0.9rem;margin:0;"><?php echo $w[2]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- DESTINATIONS STRIP with real photos -->
<section style="padding:0;overflow:hidden;">
    <div style="display:grid;grid-template-columns:repeat(4,1fr);height:280px;">
        <?php
        $dest_imgs = [
            ['Sigiriya','https://images.unsplash.com/photo-1711797750174-c3750dd9d7c9?w=600&q=80'],
            ['Maldives','https://images.unsplash.com/photo-1573843981267-be1999ff37cd?w=600&q=80'],
            ['Bali','https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=600&q=80'],
            ['Singapore','https://images.unsplash.com/photo-1525625293386-3f8f99389edd?w=600&q=80'],
        ];
        foreach ($dest_imgs as $d): ?>
        <div style="position:relative;overflow:hidden;cursor:pointer;" onclick="window.location='packages.php'">
            <img src="<?php echo $d[1]; ?>" alt="<?php echo $d[0]; ?>"
                 style="width:100%;height:100%;object-fit:cover;transition:transform 0.5s;"
                 onmouseover="this.style.transform='scale(1.08)'"
                 onmouseout="this.style.transform='scale(1)'">
            <div style="position:absolute;inset:0;background:linear-gradient(transparent 40%,rgba(0,0,0,0.65));"></div>
            <div style="position:absolute;bottom:20px;left:20px;color:white;">
                <div style="font-size:1.2rem;font-weight:700;font-family:var(--font-main);"><?php echo $d[0]; ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- CTA -->
<section class="section" style="background:linear-gradient(135deg,rgba(18,45,71,0.95),rgba(26,92,142,0.95)),url('https://images.unsplash.com/photo-1501854140801-50d01698950b?w=1200&q=80') center/cover;color:white;">
    <div class="container" style="text-align:center;">
        <h2 style="color:white;margin-bottom:15px;">Ready to Start Your Adventure?</h2>
        <p style="opacity:0.9;font-size:1.1rem;margin-bottom:35px;max-width:600px;margin-left:auto;margin-right:auto;">
            Join thousands of happy travelers and let us take you to the destination of your dreams.
        </p>
        <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
            <a href="register.php" class="btn btn-primary btn-lg">Create Free Account</a>
            <a href="packages.php" class="btn btn-outline btn-lg">Browse Packages</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
