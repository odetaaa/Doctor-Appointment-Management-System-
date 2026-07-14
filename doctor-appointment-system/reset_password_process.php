<?php
session_start();
require_once "connection.php";

if (!isset($_POST['reset'])) {
  header("Location: login.php");
  exit;
}

$email = trim($_POST['email'] ?? '');
$token = trim($_POST['token'] ?? '');
$pass1 = $_POST['password'] ?? '';
$pass2 = $_POST['password2'] ?? '';

if ($email === '' || $token === '') {
  $_SESSION['error'] = "Invalid request.";
  header("Location: login.php");
  exit;
}

if ($pass1 === '' || strlen($pass1) < 6) {
  $_SESSION['error'] = "Password duhet të ketë të paktën 6 karaktere.";
  header("Location: reset_password.php?token=" . urlencode($token) . "&email=" . urlencode($email));
  exit;
}

if ($pass1 !== $pass2) {
  $_SESSION['error'] = "Password nuk përputhen.";
  header("Location: reset_password.php?token=" . urlencode($token) . "&email=" . urlencode($email));
  exit;
}

$token_hash = hash('sha256', $token);

// gjej token-in në DB
$stmt = $conn->prepare("SELECT id, user_id, reset_token, expires_at FROM reset_password WHERE email=? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows !== 1) {
  $_SESSION['error'] = "Reset link invalid/expired.";
  header("Location: login.php");
  exit;
}

$row = $res->fetch_assoc();
if (strtotime($row['expires_at']) < time()) {
  $_SESSION['error'] = "Reset link ka skaduar.";
  header("Location: login.php");
  exit;
}

if (!hash_equals($row['reset_token'], $token_hash)) {
  $_SESSION['error'] = "Reset link invalid.";
  header("Location: login.php");
  exit;
}

$user_id = (int)$row['user_id'];
$new_hash = password_hash($pass1, PASSWORD_DEFAULT);

$up = $conn->prepare("UPDATE users SET password=? WHERE id=?");
$up->bind_param("si", $new_hash, $user_id);
$up->execute();

// Fshi token
$del = $conn->prepare("DELETE FROM reset_password WHERE email=?");
$del->bind_param("s", $email);
$del->execute();

$_SESSION['success'] = "Password u ndryshua. Tani logoju.";
header("Location: login.php");
exit;
