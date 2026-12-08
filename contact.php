<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$page_title = 'Contact Us';

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($conn, $_POST['name'] ?? '');
    $email   = sanitize($conn, $_POST['email'] ?? '');
    $subject = sanitize($conn, $_POST['subject'] ?? '');
    $message = sanitize($conn, $_POST['message'] ?? '');
    $user_id = isLoggedIn() ? (int)$_SESSION['user_id'] : 'NULL';

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($message) < 10) {
        $error = 'Message must be at least 10 characters.';
    } else {
        $sql = "INSERT INTO queries (user_id, name, email, subject, message)
                VALUES ($user_id, '$name', '$email', '$subject', '$message')";
        if (mysqli_query($conn, $sql)) {
            $success = 'Your message has been sent! We will get back to you within 24 hours.';
        } else {
            $error = 'Failed to send message. Please try again.';
        }
    }
}

include 'includes/header.php';
?>
<div class="page-header"><div class="page-header-bg" style="background-image:url('https://images.unsplash.com/photo-1517048676732-d65bc937f952?w=1400&q=80');"></div><div class="page-header-overlay"></div>
    <div class="container">
        <h1>Contact Us</h1>
        <p>We're here to help plan your perfect trip</p>
        <div class="breadcrumb">
            <a href="/globetrek/index.php">Home</a> <span>›</span>
            <span>Contact</span>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="contact-grid">
            <!-- Contact Info -->
            <div class="contact-info-card">
                <h3>Get In Touch</h3>
                <div class="contact-detail">
                    <div class="contact-detail-icon">📍</div>
                    <div class="contact-detail-text">
                        <strong>Office Address</strong>
                        <p>42 Galle Road, Colombo 03<br>Sri Lanka</p>
                    </div>
                </div>
                <div class="contact-detail">
                    <div class="contact-detail-icon">📞</div>
                    <div class="contact-detail-text">
                        <strong>Phone Numbers</strong>
                        <p>+94 11 234 5678<br>+94 77 123 4567</p>
                    </div>
                </div>
                <div class="contact-detail">
                    <div class="contact-detail-icon">✉</div>
                    <div class="contact-detail-text">
                        <strong>Email Addresses</strong>
                        <p>info@globetrek.com<br>bookings@globetrek.com</p>
                    </div>
                </div>
                <div class="contact-detail">
                    <div class="contact-detail-icon">🕒</div>
                    <div class="contact-detail-text">
                        <strong>Working Hours</strong>
                        <p>Mon – Sat: 9:00 AM – 6:00 PM<br>Sunday: 10:00 AM – 2:00 PM</p>
                    </div>
                </div>
                <div style="margin-top:30px; padding:20px; background:rgba(255,255,255,0.1); border-radius:8px;">
                    <p style="margin:0; font-size:0.88rem; opacity:0.9;">
                        💡 For urgent travel assistance during your trip, please call our 24/7 helpline: <strong>+94 71 999 8888</strong>
                    </p>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form-card">
                <h3 style="color:var(--primary); margin-bottom:25px;">Send Us a Message</h3>

                <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
                <?php if ($success): echo showAlert($success, 'success'); endif; ?>

                <?php if (!$success): ?>
                <form method="POST" id="contact-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Your Name *</label>
                            <input type="text" id="name" name="name" class="form-control"
                                   placeholder="Full name"
                                   value="<?php echo isLoggedIn() ? clean($_SESSION['user_name']) : clean($_POST['name'] ?? ''); ?>"
                                   required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control"
                                   placeholder="you@example.com"
                                   value="<?php echo isLoggedIn() ? clean($_SESSION['user_email']) : clean($_POST['email'] ?? ''); ?>"
                                   required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" class="form-control"
                               placeholder="How can we help you?"
                               value="<?php echo clean($_POST['subject'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" class="form-control" rows="6"
                                  placeholder="Tell us about your travel plans or questions..."
                                  required><?php echo clean($_POST['message'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">Send Message ✉</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <h2>Frequently Asked Questions</h2>
            <div class="section-title-line"></div>
        </div>
        <div style="max-width:800px; margin:0 auto;">
            <?php $faqs = [
                ['q'=>'How do I book a tour package?','a'=>'Simply browse our packages, click "View Details", and click "Book This Package". You\'ll need to create a free account, then fill in your travel dates and personal details.'],
                ['q'=>'Can I customize a package?','a'=>'Absolutely! Contact us via this form or call us, and our travel consultants will create a customized itinerary based on your preferences and budget.'],
                ['q'=>'What is your cancellation policy?','a'=>'Cancellations made 14+ days before travel date receive a full refund minus processing fees. Cancellations within 7–13 days receive 50% refund. Less than 7 days are non-refundable.'],
                ['q'=>'Do you assist with visa applications?','a'=>'Yes, we provide guidance on visa requirements and can assist with documentation for most international destinations.'],
                ['q'=>'Is travel insurance included?','a'=>'Travel insurance is not included by default but can be added to any package. We strongly recommend it for international travel.'],
            ];
            foreach ($faqs as $i => $faq): ?>
                <div style="background:var(--white); border-radius:var(--radius-sm); margin-bottom:12px; overflow:hidden; border:1px solid var(--border);">
                    <button onclick="this.nextElementSibling.style.display = this.nextElementSibling.style.display==='none'?'block':'none'; this.querySelector('.faq-arrow').textContent = this.nextElementSibling.style.display==='none'?'▼':'▲';"
                        style="width:100%; background:none; border:none; padding:18px 20px; text-align:left; font-family:var(--font-main); font-weight:600; font-size:0.95rem; color:var(--primary); cursor:pointer; display:flex; justify-content:space-between; align-items:center;">
                        <?php echo $faq['q']; ?>
                        <span class="faq-arrow" style="font-size:0.75rem; flex-shrink:0; margin-left:10px;">▼</span>
                    </button>
                    <div style="display:none; padding:0 20px 18px; color:var(--text-light); font-size:0.92rem; line-height:1.7;">
                        <?php echo $faq['a']; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script src="/globetrek/js/validation.js" defer></script>
<?php include 'includes/footer.php'; ?>
