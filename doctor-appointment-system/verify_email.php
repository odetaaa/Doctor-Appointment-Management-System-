<?php
session_start();

if (!isset($_SESSION['PENDING_EMAIL_VERIFY_USER_ID'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verify Email</title>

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
      background: rgba(255,255,255,.10);
    }
    .msg.error{ background: rgba(220,38,38,.22); }
  </style>
</head>

<body class="ui-bg" style="--bg-image:url('assets/img/auth-bg.jpg');">

<div class="ui-wrap">
  <div class="glass">
    <h2 class="title center">Verify your email</h2>
    <p class="subtitle center">Vendos kodin 6-shifror që të erdhi në email</p>

    <?php if (!empty($_SESSION['error'])): ?>
      <div class="msg error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="msg">
      We sent a 6-digit code to: <b><?= htmlspecialchars($_SESSION['PENDING_EMAIL_VERIFY_EMAIL'] ?? '') ?></b>
    </div>

    <form method="POST" action="verify_email_process.php">
      <div class="form-row">
        <label>Verification code</label>
        <input type="text" name="code" placeholder="Enter 6-digit code" maxlength="6" required>
      </div>
      <button type="submit" name="verify" class="btn">Verify</button>
    </form>

    <div class="center mtop">
      <a class="link" href="login.php">Back to login</a>
    </div>
  </div>
</div>

</body>
</html>
