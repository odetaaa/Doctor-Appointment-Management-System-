<?php
session_start();
require_once "connection.php";

if (!isset($_SESSION['PENDING_EMAIL_VERIFY_USER_ID'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_POST['verify'])) {
    header("Location: verify_email.php");
    exit;
}

$user_id = (int)$_SESSION['PENDING_EMAIL_VERIFY_USER_ID'];
$code = trim($_POST['code'] ?? '');

if ($code === '') {
    $_SESSION['error'] = "Shkruaj kodin.";
    header("Location: verify_email.php");
    exit;
}

$code_hash = hash('sha256', $code);

// merr kodin e fundit për user
$stmt = $conn->prepare("
    SELECT id, code_hash, expires_at
    FROM email_verifications
    WHERE user_id=?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows !== 1) {
    $_SESSION['error'] = "Kodi nuk u gjet. Regjistrohu përsëri.";
    header("Location: register.php");
    exit;
}

$row = $res->fetch_assoc();

if (strtotime($row['expires_at']) < time()) {
    $_SESSION['error'] = "Kodi ka skaduar. Regjistrohu përsëri.";
    header("Location: register.php");
    exit;
}

if (!hash_equals($row['code_hash'], $code_hash)) {
    $_SESSION['error'] = "Kodi është gabim.";
    header("Location: verify_email.php");
    exit;
}

// ✅ shëno si verified
$up = $conn->prepare("UPDATE users SET is_email_verified=1 WHERE id=?");
$up->bind_param("i", $user_id);
$up->execute();

// fshi kodet
$del = $conn->prepare("DELETE FROM email_verifications WHERE user_id=?");
$del->bind_param("i", $user_id);
$del->execute();

// pastro session
unset($_SESSION['PENDING_EMAIL_VERIFY_USER_ID']);
unset($_SESSION['PENDING_EMAIL_VERIFY_EMAIL']);

$_SESSION['success'] = "Email u verifikua me sukses. Tani logoju.";
header("Location: login.php");
exit;
