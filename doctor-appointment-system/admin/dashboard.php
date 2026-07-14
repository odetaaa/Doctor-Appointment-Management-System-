<?php
session_start();
if (($_SESSION['role'] ?? null) !== 'admin') die("Access denied");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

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
            background-image: var(--bg-image, url('../assets/img/admin-bg.jpg'));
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
                linear-gradient(120deg, rgba(0,0,0,.55), rgba(0,0,0,.22));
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

        /* ===== Layout: foto majtas, panel djathtas ===== */
        .split{
            width: min(1100px, 96vw);
            display:grid;
            grid-template-columns: 1.1fr .9fr; /* majtas foto, djathtas opsionet */
            gap: 18px;
        }
        @media (max-width: 900px){
            .split{ grid-template-columns: 1fr; }
        }

        .hero{
            border-radius: var(--radius);
            overflow:hidden;
            min-height: 520px;
            position: relative;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,.18);

            /* foto e brendshme (që të duket si login) */
            background-image: var(--bg-image, url('../assets/img/admin-bg.jpg'));
            background-size: cover;
            background-position: center;
        }
        .hero::after{
            content:"";
            position:absolute;
            inset:0;
            background:
                linear-gradient(120deg, rgba(0,0,0,.55), rgba(0,0,0,.20));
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
            font-size: 34px;
            letter-spacing:.2px;
        }
        .hero-content p{
            margin:0;
            opacity:.92;
        }

        /* ===== Panel djathtas ===== */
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
        .card h3{ margin:0 0 8px; font-size: 18px; }
        .card p{ margin: 0 0 12px; opacity: .92; }

        .card .actions a{
            background: var(--primary);
            border: none;
        }
        .card .actions a:hover{
            background: var(--primary-dark);
        }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('../assets/img/admin-bg.jpg');">

<div class="ui-wrap">
    <div class="split">

        <!-- FOTO MAJTAS -->
        <section class="hero">
            <div class="hero-content">
                <h2>Admin Panel</h2>
                <p>Menaxho përdoruesit dhe shiko logjet në një vend.</p>
            </div>
        </section>

        <!-- OPSIONET DJATHTAS -->
        <section class="panel">
            <div class="row between">
                <div>
                    <h2 class="title">Admin Dashboard</h2>
                    <p class="subtitle">Zgjidh nje veprim</p>
                </div>
                <div class="actions">
                    <a href="../profile.php">Edit Profile</a>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>

            <div class="grid">
                <div class="card">
                    <h3>Manage Users</h3>
                    <p>Shto / edito / fshi përdorues.</p>
                    <div class="actions">
                        <a href="manage_users.php">Open</a>
                    </div>
                </div>

                <div class="card">
                    <h3>Login / Logout Logs</h3>
                    <p>Shiko historikun e hyrjeve/daljeve.</p>
                    <div class="actions">
                        <a href="admin_logs.php">Open</a>
                    </div>
                </div>
            </div>
        </section>

    </div>
</div>

</body>
</html>
