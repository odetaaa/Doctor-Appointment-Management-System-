<?php
require_once "../connection.php";
require_once "../Auth.php";

$auth = new Auth($conn);
$auth->checkSession();

if (($_SESSION['role'] ?? null) !== 'admin') die("Access denied");

$email = $_POST['email'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
$role_id = (int)$_POST['role_id'];

$stmt = $conn->prepare(
    "INSERT INTO users (email, password, role_id) VALUES (?, ?, ?)"
);
$stmt->bind_param("ssi", $email, $password, $role_id);
$stmt->execute();

header("Location: manage_users.php");
exit;
