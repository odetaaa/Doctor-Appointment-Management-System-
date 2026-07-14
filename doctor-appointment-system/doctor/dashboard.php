<?php
session_start();
require_once "../session_timeout.php";

if (!isset($_SESSION['user_id']) || trim(strtolower($_SESSION['user_type'] ?? '')) !== 'doctor') {
    die("Access denied");
}

require_once "../connection.php";
require_once "../notifications.php";

$username = $_SESSION['email'] ?? 'Doctor';
$doctor_user_id = (int)($_SESSION['user_id'] ?? 0);

$notif = fetch_notifications($conn, $doctor_user_id, 10, true); // 10 unread
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>

    <!-- INLINE CSS (pa ui.css) -->
    <style>
        :root{
            --radius:16px;
            --shadow: 0 12px 40px rgba(0,0,0,.25);
            --glass-bg: rgba(255,255,255,.14);
            --glass-border: rgba(255,255,255,.22);
            --text-invert:#f8fafc;

            --primary:#2563eb;
            --primary-dark:#1d4ed8;

            --blue-surface: rgba(37,99,235,.14);
            --blue-border: rgba(147,197,253,.35);

            --ok: rgba(16,185,129,.22);
            --warn: rgba(245,158,11,.22);
        }

        *{ box-sizing:border-box; }

        body.ui-bg{
            min-height:100vh;
            background-image: var(--bg-image, url('../assets/img/doctor-bg.jpg'));
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            margin:0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            color: var(--text-invert);
            position:relative;
        }
        body.ui-bg::before{
            content:"";
            position:fixed;
            inset:0;
            background:
                linear-gradient(120deg, rgba(0,0,0,.48), rgba(0,0,0,.18)),
                radial-gradient(1200px 700px at 20% 10%, rgba(37,99,235,.38), transparent 55%),
                radial-gradient(900px 600px at 80% 90%, rgba(16,185,129,.20), transparent 55%);
            pointer-events:none;
        }

        .ui-wrap{
            position:relative;
            z-index:1;
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding: 36px 16px;
        }

        /* ✅ Split: MAJTE foto, DJATHTE funksione */
        .split{
            width: min(1100px, 96vw);
            display:grid;
            grid-template-columns: 1.15fr .95fr; /* majtas hero, djathtas panel */
            gap: 18px;
        }
        @media (max-width: 900px){
            .split{ grid-template-columns: 1fr; }
        }

        /* HERO MAJTE */
        .hero{
            border-radius: var(--radius);
            overflow:hidden;
            min-height: 560px;
            position: relative;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,.18);
            background-image: var(--bg-image, url('../assets/img/doctor-bg.jpg'));
            background-size: cover;
            background-position: center;
        }
        .hero::after{
            content:"";
            position:absolute;
            inset:0;
            background: linear-gradient(120deg, rgba(0,0,0,.55), rgba(0,0,0,.16));
        }
        .hero-content{
            position:absolute;
            inset:0;
            z-index:1;
            padding: 22px;
            display:flex;
            flex-direction:column;
            justify-content:flex-end;
            gap: 10px;
        }
        .hero-content h2{
            margin:0;
            font-size: 34px;
            letter-spacing:.2px;
        }
        .hero-content p{
            margin:0;
            opacity:.92;
            max-width: 52ch;
        }
        .hero-pill{
            display:inline-flex;
            align-items:center;
            gap:10px;
            width: fit-content;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.22);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .dot{
            width:10px;height:10px;border-radius:999px;background: rgba(16,185,129,.9);
            box-shadow: 0 0 0 4px rgba(16,185,129,.18);
        }

        /* PANEL DJATHTE */
        .panel{
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 18px;
        }

        .row{ display:flex; gap:10px; align-items:center; }
        .row.between{ justify-content:space-between; flex-wrap:wrap; }

        .title{ margin:0; font-size: 22px; }
        .subtitle{ margin:6px 0 0; opacity:.9; }

        .actions{ display:flex; flex-wrap:wrap; gap:10px; }
        .actions a{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.22);
            color: rgba(255,255,255,.95);
            text-decoration:none;
        }
        .actions a:hover{ background: rgba(255,255,255,.20); }

        .grid{
            display:grid;
            grid-template-columns: 1fr;
            gap: 14px;
            margin-top: 14px;
        }

        .card{
            background: var(--blue-surface);
            border: 1px solid var(--blue-border);
            border-radius: var(--radius);
            padding: 16px;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
        }
        .card h3{ margin:0 0 8px; font-size:18px; }
        .card p{ margin:0 0 12px; opacity:.92; }

        .btn{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            padding: 10px 12px;
            border-radius: 12px;
            border: none;
            background: var(--primary);
            color: #fff;
            text-decoration:none;
            cursor:pointer;
        }
        .btn:hover{ background: var(--primary-dark); }
        .btn.secondary{
            background: rgba(255,255,255,.18);
            border: 1px solid rgba(255,255,255,.22);
        }
        .btn.secondary:hover{ background: rgba(255,255,255,.24); }

        .msg{
            padding: 10px 12px;
            border-radius: 12px;
            margin: 10px 0 0;
            border: 1px solid rgba(255,255,255,.22);
            background: rgba(255,255,255,.10);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        /* Notifications */
        .notif-list{ list-style:none; padding:0; margin: 10px 0 0; display:flex; flex-direction:column; gap:10px; }
        .notif-item{
            border-left: 4px solid rgba(245,158,11,.95);
            background: var(--warn);
            border: 1px solid rgba(245,158,11,.35);
            border-radius: 14px;
            padding: 10px 12px;
        }
        .notif-item small{ display:block; opacity:.85; margin-top: 4px; }
        .mtop{ margin-top: 12px; }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('../assets/img/doctor-bg.jpg');">

<div class="ui-wrap">
    <div class="split">

        <!-- ✅ FOTO/ILACI (MAJTE) -->
        <section class="hero">
            <div class="hero-content">
                <div class="hero-pill">
                    <span class="dot"></span>
                    <span>Doctor online</span>
                </div>
                <h2>Doctor Area</h2>
                <p>Kontrollo njoftimet dhe menaxho appointment-et e pacientëve me një pamje të pastër.</p>
            </div>
        </section>

        <!-- ✅ FUNKSIONET (DJATHTE) -->
        <section class="panel">
            <div class="row between">
                <div>
                    <h2 class="title">Doctor Dashboard</h2>
                    <p class="subtitle">Welcome Dr. <?= htmlspecialchars($username) ?></p>
                </div>
                <div class="actions">
                    <a href="../profile.php">Edit Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>

            <div class="grid">

                <div class="card">
                    <h3>Notifications</h3>
                    <p>Mesazhet e reja (unread) duken me ngjyre qe te dallohen.</p>

                    <?php if ($notif->num_rows === 0): ?>
                        <div class="msg">No new notifications.</div>
                    <?php else: ?>
                        <ul class="notif-list">
                            <?php while ($n = $notif->fetch_assoc()): ?>
                                <li class="notif-item">
                                    <?= htmlspecialchars($n['message']) ?>
                                    <small><?= htmlspecialchars($n['created_at']) ?></small>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                        <div class="mtop">
                            <a class="btn secondary" href="mark_notifications_read.php">Mark all as read</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3>Appointments</h3>
                    <p>Menaxho appointment-et (background blu e hapur + tabelë më e rregullt).</p>
                    <div class="actions">
                        <a class="btn" href="appointment.php">Open</a>
                    </div>
                </div>

            </div>
        </section>

    </div>
</div>

</body>
</html>
