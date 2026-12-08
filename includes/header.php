<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/globetrek/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/globetrek/includes/functions.php';
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? clean($page_title).' - GlobeTrek Adventures' : 'GlobeTrek Adventures'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Open+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/globetrek/css/style.css">
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>

<!-- ── SITE HEADER ─────────────────────────────────────────── -->
<header class="site-header">
    <div class="container">
        <a href="/globetrek/index.php" class="logo">
            <span class="logo-icon">✈</span>
            <span>Globe<strong>Trek</strong></span>
        </a>

        <nav class="main-nav">
            <a href="/globetrek/index.php"         class="<?php echo $current_page==='index.php'?'active':''; ?>">Home</a>
            <a href="/globetrek/packages.php"      class="<?php echo $current_page==='packages.php'?'active':''; ?>">Packages</a>
            <a href="/globetrek/accommodation.php" class="<?php echo $current_page==='accommodation.php'?'active':''; ?>">Accommodation</a>
            <a href="/globetrek/about.php"         class="<?php echo $current_page==='about.php'?'active':''; ?>">About</a>
            <a href="/globetrek/contact.php"       class="<?php echo $current_page==='contact.php'?'active':''; ?>">Contact</a>
        </nav>

        <div class="header-actions">
            <?php if (isLoggedIn()): ?>
            <div class="user-menu-wrap" id="userMenuWrap">
                <button class="user-btn" id="userMenuBtn" type="button" onclick="gtDropdownToggle(event)">
                    <span class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'],0,1)); ?></span>
                    <span class="user-btn-name"><?php echo clean(explode(' ',$_SESSION['user_name'])[0]); ?></span>
                    <span class="user-btn-arrow" id="userBtnArrow">&#9660;</span>
                </button>
                <div class="user-dropdown" id="userDropdown">
                    <div class="dropdown-user-info">
                        <div class="dropdown-user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'],0,1)); ?></div>
                        <div>
                            <div class="dropdown-user-name"><?php echo clean($_SESSION['user_name']); ?></div>
                            <div class="dropdown-user-role"><?php echo ucfirst($_SESSION['user_type']); ?></div>
                        </div>
                    </div>

                    <?php if ($_SESSION['user_type']==='customer'): ?>
                        <a href="/globetrek/customer/dashboard.php">🏠 My Dashboard</a>
                        <a href="/globetrek/customer/browse-packages.php">✈ Browse Packages</a>
                        <a href="/globetrek/customer/my-bookings.php">📋 My Bookings</a>
                        <a href="/globetrek/customer/queries.php">💬 My Queries</a>
                        <a href="/globetrek/customer/profile.php">👤 My Profile</a>

                    <?php elseif ($_SESSION['user_type']==='staff'): ?>
                        <a href="/globetrek/staff/dashboard.php">🏠 Dashboard</a>
                        <a href="/globetrek/staff/manage-packages.php">✈ Manage Packages</a>
                        <a href="/globetrek/staff/manage-bookings.php">📋 Manage Bookings</a>
                        <a href="/globetrek/staff/respond-queries.php">💬 Respond Queries</a>
                        <a href="/globetrek/staff/accommodations.php">🏨 Accommodations</a>

                    <?php elseif ($_SESSION['user_type']==='admin'): ?>
                        <a href="/globetrek/admin/dashboard.php">🏠 Dashboard</a>
                        <a href="/globetrek/admin/manage-users.php">👥 Manage Users</a>
                        <a href="/globetrek/admin/manage-staff.php">👷 Manage Staff</a>
                        <a href="/globetrek/admin/reports.php">📊 Reports</a>
                        <div class="dropdown-divider"></div>
                        <a href="/globetrek/admin/manage-packages.php">✈ Manage Packages</a>
                        <a href="/globetrek/admin/manage-bookings.php">📋 Manage Bookings</a>
                        <a href="/globetrek/staff/respond-queries.php">💬 Queries</a>
                    <?php endif; ?>

                    <div class="dropdown-divider"></div>
                    <a href="/globetrek/logout.php" class="dropdown-logout">🚪 Logout</a>
                </div>
            </div>
            <?php else: ?>
                <a href="/globetrek/login.php"    class="btn btn-outline">Login</a>
                <a href="/globetrek/register.php" class="btn btn-primary">Register</a>
            <?php endif; ?>
        </div>

        <button class="mobile-toggle" id="mobileToggle" type="button" onclick="gtMobileToggle(event)">☰</button>
    </div>
</header>

<!-- ── MOBILE NAV ───────────────────────────────────────────── -->
<div class="mobile-nav" id="mobileNav">
    <a href="/globetrek/index.php">Home</a>
    <a href="/globetrek/packages.php">Packages</a>
    <a href="/globetrek/accommodation.php">Accommodation</a>
    <a href="/globetrek/about.php">About</a>
    <a href="/globetrek/contact.php">Contact</a>
    <?php if (isLoggedIn()): ?>
        <?php if ($_SESSION['user_type']==='customer'): ?>
            <a href="/globetrek/customer/dashboard.php">My Dashboard</a>
            <a href="/globetrek/customer/browse-packages.php">Browse Packages</a>
            <a href="/globetrek/customer/my-bookings.php">My Bookings</a>
            <a href="/globetrek/customer/queries.php">My Queries</a>
            <a href="/globetrek/customer/profile.php">My Profile</a>
        <?php elseif ($_SESSION['user_type']==='staff'): ?>
            <a href="/globetrek/staff/dashboard.php">Staff Dashboard</a>
            <a href="/globetrek/staff/manage-packages.php">Manage Packages</a>
            <a href="/globetrek/staff/manage-bookings.php">Manage Bookings</a>
            <a href="/globetrek/staff/respond-queries.php">Respond Queries</a>
        <?php elseif ($_SESSION['user_type']==='admin'): ?>
            <a href="/globetrek/admin/dashboard.php">Admin Dashboard</a>
            <a href="/globetrek/admin/manage-packages.php">Manage Packages</a>
            <a href="/globetrek/admin/manage-bookings.php">Manage Bookings</a>
            <a href="/globetrek/admin/manage-users.php">Manage Users</a>
            <a href="/globetrek/admin/reports.php">Reports</a>
        <?php endif; ?>
        <a href="/globetrek/logout.php">Logout</a>
    <?php else: ?>
        <a href="/globetrek/login.php">Login</a>
        <a href="/globetrek/register.php">Register</a>
    <?php endif; ?>
</div>

<!-- ── INLINE JS — runs immediately, no dependency on external JS ── -->
<script>
// Dropdown toggle — self-contained, works on ALL pages
var _gtDropOpen = false;

function gtDropdownToggle(e) {
    e.preventDefault();
    e.stopPropagation();
    _gtDropOpen ? gtDropdownClose() : gtDropdownOpen();
}

function gtDropdownOpen() {
    var d = document.getElementById('userDropdown');
    var a = document.getElementById('userBtnArrow');
    var b = document.getElementById('userMenuBtn');
    if (!d) return;
    d.classList.add('open');
    if (b) b.classList.add('active');
    if (a) a.style.transform = 'rotate(180deg)';
    _gtDropOpen = true;
}

function gtDropdownClose() {
    var d = document.getElementById('userDropdown');
    var a = document.getElementById('userBtnArrow');
    var b = document.getElementById('userMenuBtn');
    if (!d) return;
    d.classList.remove('open');
    if (b) b.classList.remove('active');
    if (a) a.style.transform = 'rotate(0deg)';
    _gtDropOpen = false;
}

// Close when clicking outside
document.addEventListener('click', function(e) {
    var wrap = document.getElementById('userMenuWrap');
    if (wrap && !wrap.contains(e.target)) {
        gtDropdownClose();
    }
});

// Close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') gtDropdownClose();
});

// Mobile nav toggle
function gtMobileToggle(e) {
    e.stopPropagation();
    var nav = document.getElementById('mobileNav');
    if (nav) nav.classList.toggle('open');
}

// Close mobile nav on outside click
document.addEventListener('click', function(e) {
    var nav    = document.getElementById('mobileNav');
    var toggle = document.getElementById('mobileToggle');
    if (nav && nav.classList.contains('open')) {
        if (!nav.contains(e.target) && toggle && !toggle.contains(e.target)) {
            nav.classList.remove('open');
        }
    }
});
</script>

<main>
