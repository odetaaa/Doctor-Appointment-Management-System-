<?php
session_start();
require_once "connection.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// ✅ zgjedh dashboard sipas rolit / user_type (vetëm link, pa ndryshuar logjikë)
$role = strtolower(trim($_SESSION['role'] ?? ''));
$userType = strtolower(trim($_SESSION['user_type'] ?? ''));

if ($role === 'admin') {
    $dashUrl = "admin/dashboard.php";
} elseif ($userType === 'doctor') {
    $dashUrl = "doctor/dashboard.php";
} elseif ($userType === 'patient') {
    $dashUrl = "patient/dashboard.php";
} else {
    $dashUrl = "login.php";
}

// Merr profilin nëse ekziston
$stmt = $conn->prepare("SELECT full_name, profile_photo FROM user_profiles WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

$full_name = "";
$photo = null;

if ($res && $res->num_rows === 1) {
    $row = $res->fetch_assoc();
    $full_name = $row['full_name'] ?? "";
    $photo = $row['profile_photo'] ?? null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>

    <!-- INLINE CSS (pa ui.css) -->
    <style>
        :root{
            --radius:16px;
            --shadow: 0 12px 40px rgba(0,0,0,.25);
            --glass-bg: rgba(255,255,255,.14);
            --glass-border: rgba(255,255,255,.22);
            --text-invert: #f8fafc;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;

            --blue-surface: rgba(37,99,235,.14);
            --blue-border: rgba(147,197,253,.35);
        }

        *{ box-sizing:border-box; }
        body.ui-bg{
            min-height:100vh;
            background-image: var(--bg-image, url('assets/img/profile-bg.jpg'));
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
            background:
                linear-gradient(120deg, rgba(0,0,0,.45), rgba(0,0,0,.20)),
                radial-gradient(1200px 700px at 20% 10%, rgba(37,99,235,.40), transparent 55%),
                radial-gradient(900px 600px at 80% 90%, rgba(37,99,235,.25), transparent 55%);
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
            width: min(520px, 92vw);
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 22px;
            color: var(--text-invert);
        }

        .title{ margin:0 0 6px; font-size: 28px; }
        .center{ text-align:center; }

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

        .photo{
            width:140px;height:140px;
            object-fit:cover;
            border-radius:14px;
            border:1px solid rgba(255,255,255,.25);
            display:block;
            margin: 0 auto;
            box-shadow: 0 10px 26px rgba(0,0,0,.22);
        }
        .photo-empty{
            width:140px;height:140px;
            border-radius:14px;
            border:1px dashed rgba(255,255,255,.35);
            display:flex;
            align-items:center;
            justify-content:center;
            margin:0 auto;
            opacity:.9;
        }

        .blue-panel{
            background: var(--blue-surface);
            border: 1px solid var(--blue-border);
            border-radius: var(--radius);
            padding: 16px;
            box-shadow: 0 12px 40px rgba(0,0,0,.18);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            color: var(--text-invert);
        }

        .form-row{ display:flex; flex-direction:column; gap:8px; margin-top: 12px; }
        label{ font-size: 13px; opacity: .95; }

        input, button{ font: inherit; }

        input[type="text"], input[type="file"]{
            width:100%;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.28);
            background: rgba(255,255,255,.92);
            outline:none;
            color:#0b1220;
        }
        input[type="text"]:focus, input[type="file"]:focus{
            border-color: rgba(147,197,253,.85);
            box-shadow: 0 0 0 4px rgba(59,130,246,.25);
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
            transition: background .15s ease, transform .06s ease;
        }
        .btn:hover{ background: var(--primary-dark); }
        .btn:active{ transform: translateY(1px); }

        .row{ display:flex; gap:10px; align-items:center; }
        .row.between{ justify-content:space-between; }
        .mtop{ margin-top: 14px; }

        .link{
            color: rgba(255,255,255,.92);
            text-decoration:none;
        }
        .link:hover{ text-decoration: underline; }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('assets/img/profile-bg.jpg');">

<div class="ui-wrap">
    <div class="glass">
        <h2 class="title center">Edit Profile</h2>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="msg error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="msg success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <div class="center" style="margin-top:12px;">
            <?php if (!empty($photo) && file_exists(__DIR__ . "/" . $photo)): ?>
                <img class="photo" src="<?= htmlspecialchars($photo) ?>" alt="Profile Photo">
            <?php elseif (!empty($photo)): ?>
                <img class="photo" src="<?= htmlspecialchars($photo) ?>" alt="Profile Photo">
            <?php else: ?>
                <div class="photo-empty">No photo</div>
            <?php endif; ?>
        </div>

        <div class="blue-panel" style="margin-top:14px;">
            <!-- LOGJIKA E FORMËS NUK PREKET -->
            <form method="POST" action="profile_process.php" enctype="multipart/form-data">
                <div class="form-row">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required value="<?= htmlspecialchars($full_name) ?>">
                </div>

                <div class="form-row">
                    <label>Profile Photo (JPG/PNG max 2MB)</label>
                    <input type="file" name="photo" accept="image/jpeg,image/png">
                </div>

                <button type="submit" name="save_profile" class="btn">Save</button>
            </form>
        </div>

        <div class="row between mtop">
            <!-- ✅ Ketu ndryshimi -->
            <a class="link" href="<?= htmlspecialchars($dashUrl) ?>">Dashboard</a>
            <a class="link" href="logout.php">Logout</a>
        </div>
    </div>
</div>

</body>
</html>
