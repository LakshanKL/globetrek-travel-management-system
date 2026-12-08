<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$page_title = 'Login';

// Redirect if already logged in
if (isLoggedIn()) {
    $type = getUserType();
    if ($type === 'admin') redirect('/globetrek/admin/dashboard.php');
    if ($type === 'staff') redirect('/globetrek/staff/dashboard.php');
    redirect('/globetrek/customer/dashboard.php');
}

$error = '';
$success = isset($_GET['registered']) ? 'Registration successful! Please log in.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($conn, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $sql  = "SELECT * FROM users WHERE email='$email' AND status='active'";
        $res  = mysqli_query($conn, $sql);
        $user = mysqli_fetch_assoc($res);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email']= $user['email'];

            if ($user['user_type'] === 'admin')  redirect('/globetrek/admin/dashboard.php');
            if ($user['user_type'] === 'staff')  redirect('/globetrek/staff/dashboard.php');
            redirect('/globetrek/customer/dashboard.php');
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - GlobeTrek Adventures</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Open+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/globetrek/css/style.css">
    <script src="/globetrek/js/validation.js" defer></script>
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">✈</div>
            <h2>Welcome Back!</h2>
            <p>Sign in to your GlobeTrek account</p>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
            <?php echo showAlert('You do not have permission to access that page.', 'warning'); ?>
        <?php endif; ?>

        <form method="POST" id="login-form">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="you@example.com"
                       value="<?php echo isset($_POST['email']) ? clean($_POST['email']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:10px;">Sign In →</button>
        </form>

        <div class="auth-footer">
            <p>Don't have an account? <a href="/globetrek/register.php">Register here</a></p>
            <p style="margin-top:10px; font-size:0.82rem; color:#999;">
                Demo: admin@globetrek.com | password
            </p>
        </div>
    </div>
</div>
</body>
</html>
