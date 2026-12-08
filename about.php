<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$page_title = 'About Us';
include 'includes/header.php';
?>

<!-- PAGE HEADER with travel photo -->
<div class="page-header">
    <div class="page-header-bg" style="background-image:url('https://images.unsplash.com/photo-1488085061387-422e29b40080?w=1400&q=80');"></div>
    <div class="page-header-overlay"></div>
    <div class="container">
        <h1>About GlobeTrek Adventures</h1>
        <p>Passionate about travel, dedicated to you</p>
        <div class="breadcrumb">
            <a href="/globetrek/index.php">Home</a><span>›</span><span>About</span>
        </div>
    </div>
</div>

<!-- WHO WE ARE -->
<section class="section">
    <div class="container">
        <div class="about-grid">
            <!-- Real travel image -->
            <div class="about-image">
                <img src="https://images.unsplash.com/photo-1501854140801-50d01698950b?w=900&q=80"
                     alt="GlobeTrek Adventures - Beautiful travel destination"
                     onerror="this.parentElement.innerHTML='<div class=\'about-image-placeholder\'>🌍</div>'">
            </div>
            <div>
                <h2 style="color:var(--primary);margin-bottom:20px;">Your Journey Begins With Us</h2>
                <p style="color:var(--text-light);line-height:1.8;">GlobeTrek Adventures was founded in 2010 with a simple mission: to make extraordinary travel accessible to everyone. Based in Colombo, Sri Lanka, we have grown from a small local tour operator to a full-service travel management company serving thousands of travelers annually.</p>
                <p style="color:var(--text-light);line-height:1.8;">We specialize in both domestic Sri Lanka experiences and international destinations across Asia. Whether you're seeking cultural immersion, beach relaxation, thrilling adventures, or wellness retreats — our expert team crafts the perfect journey for you.</p>
                <div class="feature-list">
                    <div class="feature-item">
                        <div class="feature-icon">🏆</div>
                        <div class="feature-content">
                            <h4>Award-Winning Service</h4>
                            <p>Recognized by Sri Lanka Tourism Board for excellence in visitor experience.</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">🌐</div>
                        <div class="feature-content">
                            <h4>Global Network</h4>
                            <p>Partners across 20+ countries ensuring seamless international travel.</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">💚</div>
                        <div class="feature-content">
                            <h4>Sustainable Tourism</h4>
                            <p>Committed to responsible travel that benefits local communities.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- DESTINATIONS PHOTO GALLERY -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <h2>Our Favourite Destinations</h2>
            <p>Places we love — and know inside out</p>
            <div class="section-title-line"></div>
        </div>
        <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:20px;">
            <?php
            $gallery = [
                ['Sigiriya, Sri Lanka',  'https://images.unsplash.com/photo-1711797750174-c3750dd9d7c9?w=600&q=80'],
                ['Ella, Sri Lanka',      'https://images.unsplash.com/photo-1566296314736-6eaac1ca0cb9?w=600&q=80'],
                ['Maldives',             'https://images.unsplash.com/photo-1573843981267-be1999ff37cd?w=600&q=80'],
                ['Bangkok, Thailand',    'https://images.unsplash.com/photo-1563492065599-3520f775eeed?w=600&q=80'],
                ['Bali, Indonesia',      'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=600&q=80'],
                ['Singapore',            'https://images.unsplash.com/photo-1525625293386-3f8f99389edd?w=600&q=80'],
            ];
            foreach ($gallery as $g): ?>
            <div style="position:relative; border-radius:var(--radius); overflow:hidden; height:220px; box-shadow:var(--shadow);">
                <img src="<?php echo $g[1]; ?>" alt="<?php echo $g[0]; ?>"
                     style="width:100%; height:100%; object-fit:cover; transition:transform 0.4s ease; display:block;"
                     onmouseover="this.style.transform='scale(1.07)'"
                     onmouseout="this.style.transform='scale(1)'">
                <div style="position:absolute; inset:0; background:linear-gradient(transparent 50%, rgba(0,0,0,0.6));"></div>
                <div style="position:absolute; bottom:16px; left:16px; color:white; font-family:var(--font-main); font-weight:600; font-size:0.95rem; text-shadow:0 1px 4px rgba(0,0,0,0.5);">
                    📍 <?php echo $g[0]; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- TEAM -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Meet Our Team</h2>
            <p>Passionate travel experts behind your dream vacations</p>
            <div class="section-title-line"></div>
        </div>
        <div class="team-grid">
            <?php
            $team = [
                ['👨‍💼','Rajith Perera',    'Managing Director',      '15 years in travel & tourism'],
                ['👩‍💼','Nimasha Fernando', 'Head of Operations',     'Expert in Sri Lanka destinations'],
                ['👨‍✈️','Kamal Bandara',   'Senior Travel Consultant','International travel specialist'],
            ];
            foreach ($team as $t): ?>
            <div class="team-card">
                <div class="team-avatar"><?php echo $t[0]; ?></div>
                <h4 style="color:var(--primary);"><?php echo $t[1]; ?></h4>
                <p style="color:var(--gold); font-weight:600; font-size:0.88rem;"><?php echo $t[2]; ?></p>
                <p style="color:var(--text-light); font-size:0.82rem; margin-top:5px;"><?php echo $t[3]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- STATS -->
<section class="section" style="background:linear-gradient(135deg,rgba(10,28,50,0.90),rgba(20,70,120,0.85)),
    url('https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1200&q=80') center/cover fixed; color:white;">
    <div class="container">
        <div class="section-header">
            <h2 style="color:white;">Our Numbers Speak</h2>
            <p style="opacity:0.85;">A decade of creating unforgettable memories</p>
            <div class="section-title-line"></div>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:30px; margin-top:20px;">
            <?php
            $stats = [
                ['😊','5000+','Happy Travelers'],
                ['🗺','50+','Tour Packages'],
                ['🌍','15+','Destinations'],
                ['🏆','12+','Years Experience'],
            ];
            foreach ($stats as $s): ?>
            <div style="text-align:center; padding:35px 20px; background:rgba(255,255,255,0.1); border-radius:var(--radius); border:1px solid rgba(255,255,255,0.15); backdrop-filter:blur(4px);">
                <div style="font-size:2.5rem; margin-bottom:12px;"><?php echo $s[0]; ?></div>
                <div style="font-size:2rem; font-weight:800; color:var(--gold); font-family:var(--font-main);"><?php echo $s[1]; ?></div>
                <div style="font-size:0.88rem; opacity:0.85; margin-top:5px;"><?php echo $s[2]; ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
