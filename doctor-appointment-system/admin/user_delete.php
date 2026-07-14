<?php
require_once "../connection.php";
require_once "session_check.php";
if ($_SESSION['role'] !== 'admin') die("Access denied");

$id = $_GET['id'];
$stmt = $conn->prepare("DELETE FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: users.php");
exit;
