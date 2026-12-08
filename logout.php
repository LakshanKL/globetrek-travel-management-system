<?php
session_start();
session_destroy();
header("Location: /globetrek/login.php");
exit();
?>
