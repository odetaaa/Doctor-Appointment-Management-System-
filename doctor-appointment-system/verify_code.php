<?php
session_start();
require_once "connection.php";
require_once "mailer.php";

// duhet të vijë nga login_process.php
if (!isset($_SESSION['PENDING_2FA_USER_ID'])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION['PENDING_2FA_USER_ID'];
$email  = $_SESSION['PENDING_2FA_EMAIL'] ?? null;

// Helper: dërgo kod të ri + ruaj në DB
function createAndSendNewCode(mysqli $conn, int $userId, string $email): bool|string {
    $code = str_pad((string)random_int(0, 999999), 6, "0", STR_PAD_LEFT);
    $code_hash = hash('sha256', $code);
    $expires_at = date('Y-m-d H:i:s', time() + 10*60);

    $stmtV = $conn->prepare("INSERT INTO login_verifications (user_id, code_hash, expires_at) VALUES (?, ?, ?)");
    if (!$stmtV) return "DB error: " . $conn->error;
    $stmtV->bind_param("iss", $userId, $code_hash, $expires_at);
    $stmtV->execute();

    $subject = "Kodi i verifikimit";
    $body = "<p>Kodi yt i verifikimit është: <b>{$code}</b></p><p>Skadon pas 10 minutash.</p>";

    return sendMail($email, $subject, $body);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== RESEND CODE =====
    if (isset($_POST['resend'])) {
        // rate limit i thjeshtë: 60 sekonda nga sesioni (pa ndryshuar DB)
        $last = $_SESSION['LAST_RESEND_AT'] ?? 0;
        if (time() - (int)$last < 60) {
            $_SESSION['error'] = "Prit edhe " . (60 - (time() - (int)$last)) . " sekonda dhe provo prapë.";
            header("Location: verify_code.php");
            exit;
        }

        if (!$email) {
            $_SESSION['error'] = "Session expired. Bëj login prapë.";
            header("Location: login.php");
            exit;
        }

        $sendResult = createAndSendNewCode($conn, $userId, $email);
        if ($sendResult === true) {
            $_SESSION['LAST_RESEND_AT'] = time();
            $_SESSION['success'] = "Kodi u ridërgua në email.";
        } else {
            $_SESSION['error'] = "S’u dërgua kodi: " . $sendResult;
        }

        header("Location: verify_code.php");
        exit;
    }

    // ===== VERIFY CODE =====
    $code = trim($_POST['code'] ?? '');
    if ($code === '') {
        $_SESSION['error'] = "Shkruaj kodin.";
        header("Location: verify_code.php");
        exit;
    }

    // Merr kodin e fundit për këtë user
    $stmt = $conn->prepare("SELECT id, code_hash, expires_at FROM login_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1");
    if (!$stmt) {
        $_SESSION['error'] = "DB error: " . $conn->error;
        header("Location: verify_code.php");
        exit;
    }

    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        $_SESSION['error'] = "Nuk u gjet kod. Shtyp 'Resend code'.";
        header("Location: verify_code.php");
        exit;
    }

    // kontroll skadimin
    if (strtotime($row['expires_at']) < time()) {
        $_SESSION['error'] = "Kodi ka skaduar. Shtyp 'Resend code'.";
        header("Location: verify_code.php");
        exit;
    }

    // kontroll hash
    $input_hash = hash('sha256', $code);
    if (!hash_equals($row['code_hash'], $input_hash)) {
        $_SESSION['error'] = "Kodi gabim.";
        header("Location: verify_code.php");
        exit;
    }

    // ✅ SUKSES: vendos session-in FINAL (kjo e heq Access denied)
    $_SESSION['user_id']   = $userId;
    $_SESSION['email']     = $_SESSION['PENDING_2FA_EMAIL'] ?? '';
    $_SESSION['user_type'] = $_SESSION['PENDING_2FA_USER_TYPE'] ?? null; // doctor/patient
    $_SESSION['role']      = $_SESSION['PENDING_2FA_ROLE'] ?? null;      // admin/user

    // kompatibilitet me auto-logout
    $_SESSION['LAST_ACTIVITY'] = time();
    $_SESSION['last_activity'] = time();

    // pastro pending 2FA
    unset($_SESSION['PENDING_2FA_USER_ID'], $_SESSION['PENDING_2FA_EMAIL'], $_SESSION['PENDING_2FA_ROLE'], $_SESSION['PENDING_2FA_USER_TYPE']);

    // opsionale: pastro kodet e vjetra (jo e detyrueshme, por e pastër)
    $del = $conn->prepare("DELETE FROM login_verifications WHERE user_id=?");
    if ($del) {
        $del->bind_param("i", $userId);
        $del->execute();
    }

    // Redirect sipas rolit/llojit
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
    } elseif ($_SESSION['user_type'] === 'doctor') {
        header("Location: doctor/dashboard.php");
    } else {
        header("Location: patient/dashboard.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code</title>

    <!-- INLINE UI (pa ui.css) -->
    <style>
        :root{
            --radius:16px;
            --shadow: 0 12px 40px rgba(0,0,0,.25);
            --glass-bg: rgba(255,255,255,.14);
            --glass-border: rgba(255,255,255,.22);
            --text-invert: #f8fafc;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
        }
        *{ box-sizing:border-box; }
        body.ui-bg{
            min-height:100vh;
            background-image: var(--bg-image);
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            margin:0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            position: relative;
            color: var(--text-invert);
        }
        body.ui-bg::before{
            content:"";
            position: fixed;
            inset:0;
            background: linear-gradient(120deg, rgba(0,0,0,.55), rgba(0,0,0,.25));
            pointer-events:none;
        }
        .ui-wrap{
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding: 48px 16px;
        }
        .glass{
            width: min(460px, 92vw);
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 22px;
            color: var(--text-invert);
        }
        .title{ margin:0 0 10px; font-size: 28px; }
        .subtitle{ margin:0 0 18px; opacity:.9; }
        .center{ text-align:center; }
        .form-row{ display:flex; flex-direction:column; gap:8px; margin-top: 12px; }
        label{ font-size: 13px; opacity: .95; }
        input{
            width:100%;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.28);
            background: rgba(255,255,255,.9);
            outline:none;
            color:#0b1220;
            font: inherit;
        }
        .btn{
            width:100%;
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 12px;
            border:none;
            background: var(--primary);
            color:white;
            cursor:pointer;
            font: inherit;
        }
        .btn:hover{ background: var(--primary-dark); }
        .btn.secondary{
            background: rgba(255,255,255,.18);
            border: 1px solid rgba(255,255,255,.28);
        }
        .btn.secondary:hover{ background: rgba(255,255,255,.24); }

        .mtop{ margin-top: 14px; }

        .link{ color: rgba(255,255,255,.92); text-decoration:none; }
        .link:hover{ text-decoration: underline; }

        .msg{
            padding: 10px 12px;
            border-radius: 12px;
            margin: 10px 0 0;
            border: 1px solid rgba(255,255,255,.22);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .msg.error{ background: rgba(220,38,38,.22); }
        .msg.success{ background: rgba(16,185,129,.22); }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('assets/img/auth-bg.jpg');">

<div class="ui-wrap">
    <div class="glass">
        <h2 class="title center">Verifikimi me Kod</h2>
        <p class="subtitle center">Shkruaj kodin që të erdhi në email</p>

        <?php
        if (isset($_SESSION['error'])) { echo "<div class='msg error'>".htmlspecialchars($_SESSION['error'])."</div>"; unset($_SESSION['error']); }
        if (isset($_SESSION['success'])) { echo "<div class='msg success'>".htmlspecialchars($_SESSION['success'])."</div>"; unset($_SESSION['success']); }
        ?>

        <form method="post">
            <div class="form-row">
                <label>6-shifror</label>
                <input type="text" name="code" placeholder="000000" maxlength="6" required />
            </div>
            <button type="submit" name="verify" class="btn">Verifiko</button>
        </form>

        <form method="post" class="mtop">
            <button type="submit" name="resend" class="btn secondary">Resend code</button>
        </form>

        <div class="center mtop">
            <a class="link" href="login.php">Back</a>
        </div>
    </div>
</div>

</body>
</html>
