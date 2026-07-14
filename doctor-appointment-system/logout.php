<?php
session_start();
require_once "connection.php";
require_once "RememberMe.php";

$rm = new RememberMe($conn);
$rm->clearRememberCookie($_SESSION['user_id'] ?? null);

// nese ke edhe remember_email
setcookie("remember_email", "", time() - 3600, "/");

session_destroy();
header("Location: login.php");
exit;
