<?php
session_start();
require_once "../session_timeout.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
?>
