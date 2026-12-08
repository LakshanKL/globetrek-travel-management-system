<?php
function sanitize($conn, $input) {
    return mysqli_real_escape_string($conn, trim($input));
}

function clean($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function formatPrice($amount) {
    return 'LKR ' . number_format($amount, 2);
}

function formatDate($date) {
    return date('d M Y', strtotime($date));
}

function getStatusBadge($status) {
    $classes = [
        'pending'   => 'badge-warning',
        'confirmed' => 'badge-success',
        'cancelled' => 'badge-danger',
        'paid'      => 'badge-success',
        'failed'    => 'badge-danger',
        'open'      => 'badge-warning',
        'responded' => 'badge-info',
        'closed'    => 'badge-secondary',
        'active'    => 'badge-success',
        'inactive'  => 'badge-secondary',
    ];
    $class = $classes[$status] ?? 'badge-secondary';
    return "<span class='badge {$class}'>" . ucfirst($status) . "</span>";
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function showAlert($message, $type = 'success') {
    return "<div class='alert alert-{$type}'>{$message}</div>";
}

function generateTransactionId() {
    return 'TXN-' . date('Y') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
}

function getCategoryIcon($category) {
    $icons = [
        'cultural'  => '🏛️',
        'beach'     => '🏖️',
        'adventure' => '🏔️',
        'wellness'  => '🧘',
        'city'      => '🌆',
    ];
    return $icons[$category] ?? '✈️';
}

function getStarRating($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= $rating) ? '★' : '☆';
    }
    return $stars;
}
?>
