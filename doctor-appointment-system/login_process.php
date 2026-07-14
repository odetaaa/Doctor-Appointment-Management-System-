<?php
session_start();
require_once "connection.php";
require_once "Auth.php";
require_once "LoginAttempt.php";

if (!isset($_POST['login'])) {
    header("Location: login.php");
    exit;
}

$email     = trim($_POST['email']);
$password  = $_POST['password'];

// ✅ FIX: merre user_type nga POST, por trajto bosh si null
$user_type = trim($_POST['user_type'] ?? '');
if ($user_type === '') $user_type = null;

$loginAttempt = new LoginAttempt($conn);

if ($loginAttempt->isLocked($email)) {
    die("Email i bllokuar për 30 minuta.");
}

$auth = new Auth($conn);
$user = $auth->login($email, $password);

if (!$user) {
    $loginAttempt->addAttempt($email);
    $_SESSION['error'] = "Email ose password gabim";
    header("Location: login.php");
    exit;
}

// Login i suksesshëm
$loginAttempt->reset($email);

//
// ✅ EMAIL VERIFIED CHECK
//
if ((int)($user['is_email_verified'] ?? 0) !== 1) {
    $_SESSION['error'] = "Duhet të verifikosh email-in para se të logohesh.";
    header("Location: login.php");
    exit;
}

/**
 * ✅ REMEMBER ME (SIPAS KERKESES):
 * - cookie ruan token (plain)
 * - DB ruan token të koduar (hash sha256) te remember_tokens.token
 * - në çdo login (kur remember është checked), token përditësohet (rotate)
 */
function remember_generate_token(): string {
    return bin2hex(random_bytes(32)); // 64 chars
}
function remember_hash_token(string $token): string {
    return hash('sha256', $token);
}

if (!empty($_POST['remember'])) {
    $plainToken = remember_generate_token();
    $hashedToken = remember_hash_token($plainToken);
    $expiresUnix = time() + (30 * 24 * 60 * 60); // 30 ditë
    $expiresAt = date('Y-m-d H:i:s', $expiresUnix);

    // ✅ rotate: fshi tokenat e vjetër të user-it dhe krijo të ri
    $del = $conn->prepare("DELETE FROM remember_tokens WHERE user_id=?");
    $del->bind_param("i", $user['id']);
    $del->execute();

    // ✅ ruaj token HASHED në DB (në kolonën token)
    $ins = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
    $ins->bind_param("iss", $user['id'], $hashedToken, $expiresAt);
    $ins->execute();

    // ✅ cookie ruan token plain (jo hashed)
    setcookie("remember_token", $plainToken, [
        "expires" => $expiresUnix,
        "path" => "/",
        "httponly" => true,
        "secure" => false,     // localhost pa https
        "samesite" => "Lax"
    ]);
} else {
    // nëse user s’e do remember, fshi cookie (opsionale)
    setcookie("remember_token", "", time() - 3600, "/");
}

// Vetëm për user, ruaj zgjedhjen doctor/patient në DB dhe session
if ($user['role_name'] === 'user' && $user_type !== null) {
    $stmt = $conn->prepare("UPDATE users SET user_type=? WHERE id=?");
    $stmt->bind_param("si", $user_type, $user['id']);
    $stmt->execute();
    $user['user_type'] = $user_type;

    // -------------------------------
    // Vetëm pacienti: fut në tabelën patient
    // -------------------------------
    if ($user_type === 'patient') {
        $stmtCheck = $conn->prepare("SELECT id FROM patient WHERE user_id=?");
        $stmtCheck->bind_param("i", $user['id']);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();

        if ($resCheck->num_rows === 0) {
            // Merr emrin nga user_profiles (ose përdor email nëse nuk ka)
            $stmtName = $conn->prepare("SELECT full_name FROM user_profiles WHERE user_id=?");
            $stmtName->bind_param("i", $user['id']);
            $stmtName->execute();
            $resName = $stmtName->get_result();
            $nameRow = $resName->fetch_assoc();
            $full_name = $nameRow['full_name'] ?? $email;

            // Fut pacientin
            $stmtInsert = $conn->prepare("INSERT INTO patient (user_id, full_name, email) VALUES (?, ?, ?)");
            $stmtInsert->bind_param("iss", $user['id'], $full_name, $email);
            $stmtInsert->execute();
        }
    }

    // Doktori mbetet si më parë (përdoret tabela doctors)
    if ($user_type === 'doctor') {
        $stmtCheck = $conn->prepare("SELECT id FROM doctors WHERE email=?");
        $stmtCheck->bind_param("s", $email);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();

        if ($resCheck->num_rows === 0) {
            // Merr emrin nga user_profiles
            $stmtName = $conn->prepare("SELECT full_name FROM user_profiles WHERE user_id=?");
            $stmtName->bind_param("i", $user['id']);
            $stmtName->execute();
            $resName = $stmtName->get_result();
            $nameRow = $resName->fetch_assoc();
            $full_name = $nameRow['full_name'] ?? $email;

            $specialty = "General";
            $stmtInsert = $conn->prepare("INSERT INTO doctors (name, email, specialty) VALUES (?, ?, ?)");
            $stmtInsert->bind_param("sss", $full_name, $email, $specialty);
            $stmtInsert->execute();
        }
    }
}

/**
 * ✅ FIX KRYESOR:
 * cakto user_type final që do ruhet në session për 2FA.
 */
$effective_user_type = $user['user_type'] ?? null;

if (in_array($user['role_name'], ['doctor', 'patient'], true)) {
    $effective_user_type = $user['role_name'];
} elseif ($user['role_name'] === 'user' && $user_type !== null) {
    $effective_user_type = $user_type;
}

// ===== 2FA EMAIL CODE =====
require_once "mailer.php";

// krijo kod 6-shifror
$code = str_pad((string)random_int(0, 999999), 6, "0", STR_PAD_LEFT);
$code_hash = hash('sha256', $code);
$expires_at = date('Y-m-d H:i:s', time() + (10*60)); // 10 minuta

$stmtV = $conn->prepare("INSERT INTO login_verifications (user_id, code_hash, expires_at) VALUES (?, ?, ?)");
$stmtV->bind_param("iss", $user['id'], $code_hash, $expires_at);
$stmtV->execute();

// ruaj login si pending (pa e aktivizuar sessionin final)
$_SESSION['PENDING_2FA_USER_ID'] = $user['id'];
$_SESSION['PENDING_2FA_EMAIL'] = $user['email'];
$_SESSION['PENDING_2FA_ROLE'] = $user['role_name'];
$_SESSION['PENDING_2FA_USER_TYPE'] = $effective_user_type;

// dergo email
$subject = "Kodi i verifikimit";
$body = "<p>Kodi yt i verifikimit është: <b>{$code}</b></p><p>Skadon pas 10 minutash.</p>";
$sent = sendMail($user['email'], $subject, $body);
if ($sent !== true) {
    $_SESSION['error'] = "Emaili s’u dërgua: " . $sent;
    header("Location: login.php");
    exit;
}

// shko te faqja e verifikimit
header("Location: verify_code.php");
exit;
?>
