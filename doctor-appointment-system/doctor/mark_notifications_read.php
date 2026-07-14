<?php
session_start();
require_once "../session_timeout.php";

if (!isset($_SESSION['user_id']) || trim(strtolower($_SESSION['user_type'] ?? '')) !== 'doctor') {
    die("Access denied");
}

require_once "../connection.php";
require_once "../notifications.php";

mark_notifications_read($conn, (int)$_SESSION['user_id']);

header("Location: dashboard.php");
exit;
?>
