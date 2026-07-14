<?php
require_once "../connection.php";
require_once "../Auth.php";
require_once "../Logger.php";

// Kontrollo sesionin
$auth = new Auth($conn);
$auth->checkSession();

// Vetëm admin mund të hyjë
if (($_SESSION['role'] ?? null) !== 'admin') {
    die("Access denied");
}

$logger = new Logger($conn);

// ===== MERR LOG-ET =====
$sql = "SELECT logs.id, logs.user_id, logs.action, logs.ip_address, logs.created_at, users.email
        FROM logs
        LEFT JOIN users ON logs.user_id = users.id
        ORDER BY logs.created_at DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login / Logout Logs</title>

<style>
:root{
    --radius:16px;
    --shadow: 0 12px 40px rgba(0,0,0,.25);
    --glass-bg: rgba(255,255,255,.14);
    --glass-border: rgba(255,255,255,.22);
    --text-invert:#f8fafc;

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
    color: var(--text-invert);
    position:relative;
}
body.ui-bg::before{
    content:"";
    position:fixed;
    inset:0;
    background:
        linear-gradient(120deg, rgba(0,0,0,.45), rgba(0,0,0,.2)),
        radial-gradient(1200px 700px at 20% 10%, rgba(37,99,235,.4), transparent 55%),
        radial-gradient(900px 600px at 80% 90%, rgba(37,99,235,.25), transparent 55%);
    pointer-events:none;
}

.ui-wrap{
    position:relative;
    z-index:1;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:40px 16px;
}

.glass{
    width:min(1200px, 96vw);
    background: var(--glass-bg);
    border:1px solid var(--glass-border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    padding:20px;
}

.row{ display:flex; gap:10px; align-items:center; }
.row.between{ justify-content:space-between; flex-wrap:wrap; }

.title{ margin:0; font-size:28px; }
.subtitle{ margin:6px 0 0; opacity:.9; }

.actions{ display:flex; gap:10px; }
.actions a{
    padding:10px 12px;
    border-radius:12px;
    background: rgba(255,255,255,.14);
    border:1px solid rgba(255,255,255,.22);
    color:#fff;
    text-decoration:none;
}
.actions a:hover{ background: rgba(255,255,255,.22); }

/* PANEL BLU */
.blue-panel{
    margin-top:16px;
    background: var(--blue-surface);
    border:1px solid var(--blue-border);
    border-radius: var(--radius);
    padding:16px;
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
}

/* TABLE */
.table-wrap{ overflow:auto; border-radius:14px; }
.table{
    width:100%;
    border-collapse:collapse;
    min-width:900px;
}
.table th, .table td{
    padding:11px 12px;
    border-bottom:1px solid rgba(255,255,255,.16);
    text-align:left;
    white-space:nowrap;
}
.table th{
    position:sticky;
    top:0;
    background: rgba(15,23,42,.35);
    backdrop-filter: blur(10px);
    font-weight:600;
}
.table tr:hover td{
    background: rgba(255,255,255,.06);
}

/* BADGES */
.badge{
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    border:1px solid rgba(255,255,255,.25);
}
.badge.login{ background: rgba(16,185,129,.22); }
.badge.logout{ background: rgba(59,130,246,.22); }
.badge.fail{ background: rgba(220,38,38,.22); }

.muted{ opacity:.85; }
</style>
</head>

<body class="ui-bg" style="--bg-image:url('../assets/img/admin-bg.jpg');">

<div class="ui-wrap">
<div class="glass">

    <div class="row between">
        <div>
            <h2 class="title">All Login / Logout Logs</h2>
            <p class="subtitle">Historiku i plotë i veprimeve të user-ave</p>
        </div>
        <div class="actions">
            <a href="dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="blue-panel">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User ID</th>
                        <th>Email</th>
                        <th>Action</th>
                        <th>IP Address</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$row['id'] ?></td>
                            <td><?= (int)$row['user_id'] ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? 'Deleted User') ?></td>
                            <td>
                                <?php
                                $action = strtolower($row['action']);
                                if ($action === 'login') {
                                    echo '<span class="badge login">LOGIN</span>';
                                } elseif ($action === 'logout') {
                                    echo '<span class="badge logout">LOGOUT</span>';
                                } else {
                                    echo '<span class="badge fail">'.htmlspecialchars($row['action']).'</span>';
                                }
                                ?>
                            </td>
                            <td><?= htmlspecialchars($row['ip_address']) ?></td>
                            <td class="muted"><?= htmlspecialchars($row['created_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="muted">Nuk ka log-e</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

</body>
</html>
