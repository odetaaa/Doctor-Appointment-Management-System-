<?php
session_start();
require_once "connection.php";
require_once "Auth.php";

/**
 * ✅ REMEMBER ME CHECK (PA NDRYSHUAR STRUKTURËN)
 * - nëse s’ka session
 * - por ka remember_token cookie
 * - dhe token-i ekziston në DB (HASH)
 * -> vazhdojmë login flow me 2FA (verify_code.php)
 */
if (!isset($_SESSION['user_id']) && !empty($_COOKIE['remember_token'])) {

    $plainToken = $_COOKIE['remember_token'];
    $hashedToken = hash('sha256', $plainToken);

    $stmt = $conn->prepare("
        SELECT user_id, expires_at
        FROM remember_tokens
        WHERE token = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $hashedToken);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $row = $res->fetch_assoc();

        // kontrollo skadimin
        if (strtotime($row['expires_at']) > time()) {

            // merr user info
            $stmtU = $conn->prepare("
                SELECT users.id, users.email, users.role_id, users.user_type, users.is_email_verified, roles.role_name
                FROM users
                JOIN roles ON users.role_id = roles.id
                WHERE users.id = ?
                LIMIT 1
            ");
            $stmtU->bind_param("i", $row['user_id']);
            $stmtU->execute();
            $resU = $stmtU->get_result();

            if ($resU->num_rows === 1) {
                $user = $resU->fetch_assoc();

                // kontroll email verified (si login normal)
                if ((int)$user['is_email_verified'] === 1) {

                    // 🔁 ROTATE TOKEN (siguri)
                    $newToken = bin2hex(random_bytes(32));
                    $newHash  = hash('sha256', $newToken);
                    $newExpTs = time() + (30 * 24 * 60 * 60);
                    $newExpAt = date('Y-m-d H:i:s', $newExpTs);

                    $upd = $conn->prepare("
                        UPDATE remember_tokens
                        SET token=?, expires_at=?
                        WHERE user_id=?
                    ");
                    $upd->bind_param("ssi", $newHash, $newExpAt, $user['id']);
                    $upd->execute();

                    setcookie("remember_token", $newToken, [
                        "expires" => $newExpTs,
                        "path" => "/",
                        "httponly" => true,
                        "secure" => false,
                        "samesite" => "Lax"
                    ]);

                    // 👉 nis flow normal të login-it me 2FA
                    $_SESSION['PENDING_2FA_USER_ID']   = $user['id'];
                    $_SESSION['PENDING_2FA_EMAIL']     = $user['email'];
                    $_SESSION['PENDING_2FA_ROLE']      = $user['role_name'];
                    $_SESSION['PENDING_2FA_USER_TYPE'] = $user['user_type'];

                    header("Location: verify_code.php");
                    exit;
                }
            }
        }
    }
}

// ❌ nuk përdorim më remember_email
$prefill_email = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>

    <!-- INLINE CSS (si Register, pa ui.css) -->
    <style>
        body.ui-bg{
            min-height:100vh;
            /* ✅ fallback i sigurt: nëse --bg-image s’merret, prap del foto */
            background-image: var(--bg-image, url('assets/img/auth-bg.jpg'));
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            margin:0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            position: relative;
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
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.22);
            border-radius: 16px;
            box-shadow: 0 12px 40px rgba(0,0,0,.25);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 22px;
            color: #f8fafc;
        }
        .title{
            margin:0 0 10px;
            font-size: 28px;
        }
        .subtitle{
            margin:0 0 18px;
            opacity:.9;
        }
        .center{ text-align:center; }
        .form-row{
            display:flex;
            flex-direction:column;
            gap:8px;
            margin-top: 12px;
        }
        label{
            font-size: 13px;
            opacity:.95;
        }
        input, select{
            width:100%;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.28);
            background: rgba(255,255,255,.9);
            outline:none;
            color:#0b1220;
            font: inherit;
        }
        .help{
            font-size:12px;
            opacity:.85;
            margin-top:4px;
        }
        .btn{
            width:100%;
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 12px;
            border:none;
            background:#2563eb;
            color:white;
            cursor:pointer;
            font: inherit;
        }
        .btn:hover{ background:#1d4ed8; }

        .row{
            display:flex;
            gap: 10px;
            align-items:center;
        }
        .row.between{ justify-content:space-between; }

        .mtop{ margin-top: 14px; }

        .link{
            color: rgba(255,255,255,.92);
            text-decoration:none;
        }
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

<!-- ✅ identik si te Register -->
<body class="ui-bg" style="--bg-image:url('assets/img/auth-bg.jpg');">

<div class="ui-wrap">
    <div class="glass">
        <h2 class="title center">Login</h2>
        <p class="subtitle center">Welcome back. Please login to continue.</p>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="msg error"><?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="msg success"><?= htmlspecialchars($_SESSION['success']) ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <form method="POST" action="login_process.php">

            <div class="form-row">
                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    required
                    value="<?= htmlspecialchars($prefill_email) ?>"
                    placeholder="example@gmail.com"
                >
            </div>

            <div class="form-row">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Your password">
            </div>

            <div class="form-row">
                <label>Login as (vetëm nëse je hera e parë)</label>
                <select name="user_type">
                    <option value="">-- (leave empty if already set) --</option>
                    <option value="patient">Patient</option>
                    <option value="doctor">Doctor</option>
                </select>
                <div class="help">
                    Nëse je hera e parë si user “normal”, zgjidh Patient/Doctor. Nëse e ke zgjedhur më parë, lëre bosh.
                </div>
            </div>

            <div class="form-row">
                <div class="row">
                    <input type="checkbox" id="remember" name="remember" value="1" style="width:auto;">
                    <label for="remember" style="margin:0;">Remember me</label>
                </div>
            </div>

            <button type="submit" name="login" class="btn">Login</button>
        </form>

        <div class="row between mtop">
            <a class="link" href="forgot_password.php">Forgot password?</a>
            <a class="link" href="register.php">Create account</a>
        </div>
    </div>
</div>

</body>
</html>
