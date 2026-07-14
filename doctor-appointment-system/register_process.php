<?php
session_start();
require_once "connection.php";
require_once "mailer.php";

if (!isset($_POST['register'])) {
    header("Location: register.php");
    exit;
}

$first_name = trim($_POST['first_name'] ?? '');
$last_name  = trim($_POST['last_name'] ?? '');
$email      = trim($_POST['email'] ?? '');
$password   = $_POST['password'] ?? '';
$confirm    = $_POST['password_confirm'] ?? '';

if ($first_name === '' || $last_name === '' || $email === '' || $password === '') {
    die("Missing fields");
}

if ($password !== $confirm) {
    die("Passwords do not match");
}

// kontroll email unik
$stmt = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    die("Email already exists");
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

// role_id: 2 = user (siç e ke)
$role_id = 2;

// ✅ Krijo user me is_email_verified = 0
$stmt = $conn->prepare("
    INSERT INTO users (email, password, role_id, user_type, is_email_verified)
    VALUES (?, ?, ?, NULL, 0)
");
$stmt->bind_param("ssi", $email, $hashed, $role_id);
$stmt->execute();

$user_id = $stmt->insert_id;

// krijo profil
$full_name = $first_name . " " . $last_name;
$stmt2 = $conn->prepare("INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?)");
$stmt2->bind_param("is", $user_id, $full_name);
$stmt2->execute();

// ====== Dërgo kod verifikimi në email ======
$code = str_pad((string)random_int(0, 999999), 6, "0", STR_PAD_LEFT);
$code_hash = hash('sha256', $code);
$expires_at = date('Y-m-d H:i:s', time() + 10 * 60); // 10 min

// fshi kodet e vjetra
$del = $conn->prepare("DELETE FROM email_verifications WHERE user_id=?");
$del->bind_param("i", $user_id);
$del->execute();

// ruaj kodin e ri
$ins = $conn->prepare("INSERT INTO email_verifications (user_id, code_hash, expires_at) VALUES (?, ?, ?)");
$ins->bind_param("iss", $user_id, $code_hash, $expires_at);
$ins->execute();

// dergo email
$subject = "Verifiko Email-in";
$body = "<p>Ky është kodi yt për verifikim:</p>
         <h2 style='letter-spacing:2px;'>{$code}</h2>
         <p>Skadon pas 10 minutash.</p>";

$sent = sendMail($email, $subject, $body);
if ($sent !== true) {
    die("Emaili s’u dërgua: " . $sent);
}

// ruaj session për verify page
$_SESSION['PENDING_EMAIL_VERIFY_USER_ID'] = $user_id;
$_SESSION['PENDING_EMAIL_VERIFY_EMAIL'] = $email;

header("Location: verify_email.php");
exit;
