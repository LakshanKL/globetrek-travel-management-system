<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "globetrek_db";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("<h3 style='color:red;'>Database Connection Failed: " . mysqli_connect_error() . "</h3>");
}
mysqli_set_charset($conn, "utf8");
?>
