<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$page_title = 'Register';

if (isLoggedIn()) redirect('/globetrek/customer/dashboard.php');

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($conn, $_POST['full_name'] ?? '');
    $email     = sanitize($conn, $_POST['email'] ?? '');
    $phone     = sanitize($conn, $_POST['phone'] ?? '');
    $address   = sanitize($conn, $_POST['address'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($full_name) < 3) {
        $error = 'Full name must be at least 3 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check email exists
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (full_name, email, password, phone, address, user_type)
                    VALUES ('$full_name', '$email', '$hashed', '$phone', '$address', 'customer')";
            if (mysqli_query($conn, $sql)) {
                redirect('/globetrek/login.php?registered=1');
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - GlobeTrek Adventures</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Open+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/globetrek/css/style.css">
    <script src="/globetrek/js/validation.js" defer></script>
</head>
<body>
<div class="auth-page">
    <div class="auth-card" style="max-width:560px;">
        <div class="auth-header">
            <div class="auth-logo">✈</div>
            <h2>Create Account</h2>
            <p>Join GlobeTrek and start exploring!</p>
        </div>

        <?php if ($error): echo showAlert($error, 'danger'); endif; ?>

        <form method="POST" id="register-form">
            <div class="form-group">
                <label for="full_name">Full Name <span style="color:red;">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control"
                       placeholder="Your full name"
                       value="<?php echo isset($_POST['full_name']) ? clean($_POST['full_name']) : ''; ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address <span style="color:red;">*</span></label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="you@example.com"
                           value="<?php echo isset($_POST['email']) ? clean($_POST['email']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control"
                           placeholder="0771234567"
                           value="<?php echo isset($_POST['phone']) ? clean($_POST['phone']) : ''; ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" id="address" name="address" class="form-control"
                       placeholder="Your city or address"
                       value="<?php echo isset($_POST['address']) ? clean($_POST['address']) : ''; ?>">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password <span style="color:red;">*</span></label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Min 8 characters" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span style="color:red;">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                           placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account →</button>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="/globetrek/login.php">Sign in here</a></p>
        </div>
    </div>
</div>
</body>
</html>
