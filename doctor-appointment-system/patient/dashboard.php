<?php
session_start();
require_once "../session_timeout.php";

if (!isset($_SESSION['user_id']) || trim(strtolower($_SESSION['user_type'] ?? '')) !== 'patient') {
    die("Access denied");
}

$patient_name = $_SESSION['full_name'] ?? ($_SESSION['email'] ?? 'Patient');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard</title>

    <!-- INLINE CSS -->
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
        }

        *{ box-sizing:border-box; }
        body.ui-bg{
            min-height:100vh;
            background-image: var(--bg-image, url('../assets/img/patient-bg.jpg'));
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
            position: fixed;
            inset:0;
            background:
                linear-gradient(120deg, rgba(0,0,0,.50), rgba(0,0,0,.18)),
                radial-gradient(1200px 700px at 20% 10%, rgba(37,99,235,.35), transparent 55%),
                radial-gradient(900px 600px at 80% 90%, rgba(16,185,129,.22), transparent 55%);
            pointer-events:none;
        }

        .ui-wrap{
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding: 36px 16px;
        }

        /* Split layout */
        .split{
            width: min(1100px, 96vw);
            display:grid;
            grid-template-columns: .95fr 1.15fr;
            gap: 18px;
        }
        @media (max-width: 900px){
            .split{ grid-template-columns: 1fr; }
        }

        /* Panel majtas */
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

        .title{ margin:0; font-size: 24px; }
        .subtitle{ margin:6px 0 0; opacity:.9; }

        .actions{
            display:flex;
            flex-wrap:wrap;
            gap:10px;
        }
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

        /* Cards */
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
        .card h3{ margin: 0 0 8px; font-size: 18px; }
        .card p{ margin: 0 0 12px; opacity: .92; }

        .card .actions a{
            background: var(--primary);
            border: none;
        }
        .card .actions a:hover{ background: var(--primary-dark); }

        /* Hero djathtas */
        .hero{
            border-radius: var(--radius);
            overflow:hidden;
            min-height: 520px;
            position: relative;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,.18);
            background-image: var(--bg-image, url('../assets/img/patient-bg.jpg'));
            background-size: cover;
            background-position: center;
        }
        .hero::after{
            content:"";
            position:absolute;
            inset:0;
            background: linear-gradient(120deg, rgba(0,0,0,.55), rgba(0,0,0,.18));
        }
        .hero-content{
            position:absolute;
            inset:0;
            z-index:1;
            padding: 22px;
            display:flex;
            flex-direction:column;
            justify-content:flex-end;
            gap: 8px;
        }
        .hero-content h2{
            margin:0;
            font-size: 32px;
        }
        .hero-content p{
            margin:0;
            opacity:.92;
        }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('../assets/img/patient-bg.jpg');">

<div class="ui-wrap">
    <div class="split">

        <!-- MAJTAS: FUNKSIONET -->
        <section class="panel">
            <div class="row between">
                <div>
                    <h2 class="title">Patient Dashboard</h2>
                    <p class="subtitle">Welcome <?= htmlspecialchars($patient_name) ?></p>
                </div>
                <div class="actions">
                    <a href="../profile.php">Edit Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>

            <div class="grid">
                <div class="card">
                    <h3>My Appointments</h3>
                    <p>Shiko dhe menaxho takimet e tua.</p>
                    <div class="actions">
                        <a href="AppointmentPatient.php">Open</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- DJATHTAS: FOTO -->
        <section class="hero">
            <div class="hero-content">
                <h2>Patient Area</h2>
                <p>Qasje e thjeshtë në shërbimet shëndetësore.</p>
            </div>
        </section>

    </div>
</div>

</body>
</html>
