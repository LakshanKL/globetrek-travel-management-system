<?php
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /globetrek/login.php");
        exit();
    }
}

function checkRole($role) {
    checkLogin();
    if ($_SESSION['user_type'] !== $role) {
        header("Location: /globetrek/login.php?error=unauthorized");
        exit();
    }
}

function checkRoleMultiple($roles) {
    checkLogin();
    if (!in_array($_SESSION['user_type'], $roles)) {
        header("Location: /globetrek/login.php?error=unauthorized");
        exit();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserType() {
    return $_SESSION['user_type'] ?? '';
}
?>
