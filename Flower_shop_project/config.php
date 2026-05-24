<?php

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'flower_shop_db';

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die("მონაცემთა ბაზასთან კავშირი ვერ დამყარდა: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
?>
