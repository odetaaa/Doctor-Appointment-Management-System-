<?php
session_start();
require_once "connection.php";
require_once "mailer.php";

if (!isset($_POST['send_reset'])) {
  header("Location: forgot_password.php");
  exit;
}

$email = trim($_POST['email'] ?? '');
if ($email === '') {
  $_SESSION['error'] = "Shkruaj email.";
  header("Location: forgot_password.php");
  exit;
}

// Kontrollo user-in
$stmt = $conn->prepare("SELECT id, email FROM users WHERE email=? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

// Për siguri: mos e zbulo nëse ekziston ose jo.
// Por ne prap e trajtojmë në backend.
if ($res->num_rows !== 1) {
  $_SESSION['success'] = "Nëse email ekziston, do të marrësh një link reset.";
  header("Location: forgot_password.php");
  exit;
}

$user = $res->fetch_assoc();
$user_id = (int)$user['id'];

// Gjenero token
$token = bin2hex(random_bytes(32)); // 64 chars
$token_hash = hash('sha256', $token);
$expires_at = date('Y-m-d H:i:s', time() + 60*30); // 30 min

// Fshi token-at e vjetër për këtë email (opsionale)
$del = $conn->prepare("DELETE FROM reset_password WHERE email=?");
$del->bind_param("s", $email);
$del->execute();

// Ruaj token hash
$ins = $conn->prepare("INSERT INTO reset_password (user_id, reset_token, expires_at, email) VALUES (?, ?, ?, ?)");
$ins->bind_param("isss", $user_id, $token_hash, $expires_at, $email);
$ins->execute();

// Link (lokal). Nëse je në localhost, vendose sipas projektit:
$base = "http://localhost"; // 🔧 nese projekti është në http://localhost/projekti, bëje http://localhost/projekti
$link = $base . "/reset_password.php?token=" . urlencode($token) . "&email=" . urlencode($email);

$subject = "Reset Password";
$body = "<p>Kliko link-un për të ndryshuar password-in:</p>
         <p><a href='{$link}'>{$link}</a></p>
         <p>Skadon pas 30 minutash.</p>";

$sent = sendMail($email, $subject, $body);
if ($sent !== true) {
  $_SESSION['error'] = "Emaili s’u dërgua: " . $sent;
  header("Location: forgot_password.php");
  exit;
}

$_SESSION['success'] = "Nëse email ekziston, do të marrësh një link reset.";
header("Location: forgot_password.php");
exit;
