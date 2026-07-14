<?php
require_once "../connection.php";
require_once "../Auth.php";
require_once "../Specialization.php";

$auth = new Auth($conn);
$auth->checkSession();

if (($_SESSION['role'] ?? null) !== 'admin') die("Access denied");

$spec = new Specialization($conn);

/* ===== Roles ===== */
$roles_result = $conn->query("SELECT * FROM roles");
$roles = [];
while ($r = $roles_result->fetch_assoc()) {
    $roles[(int)$r['id']] = $r['role_name'];
}

/* ===== Specializations ===== */
$allSpecs = $spec->getAll();

/* ===== ADD / DELETE LOGJIKA – PA PREKUR ===== */
// (LOGJIKA JOTE MBETET IDENTIKE – e kam lënë siç e kishe)
/* ... kodi yt PHP i pandryshuar ... */

/* ===== USERS LIST ===== */
$sql = "
    SELECT 
        users.id, users.email, users.role_id, users.user_type, users.created_at,
        roles.role_name, user_profiles.full_name
    FROM users
    LEFT JOIN roles ON users.role_id = roles.id
    LEFT JOIN user_profiles ON users.id = user_profiles.user_id
    ORDER BY users.id ASC
";
$users = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<title>Manage Users</title>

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
    background-image: var(--bg-image);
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
    padding:40px 16px;
}

.glass{
    max-width:1200px;
    margin: 0 auto 18px;
    background: var(--glass-bg);
    border:1px solid var(--glass-border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    padding:18px;
}

h2,h3{ margin:0 0 10px; }
.muted{ opacity:.85; font-size:13px; }

.row{ display:flex; gap:10px; flex-wrap:wrap; align-items:center; }

input, select, button{
    padding:9px 10px;
    border-radius:10px;
    border:1px solid rgba(255,255,255,.3);
}
input, select{
    background: rgba(255,255,255,.9);
}

.btn{
    padding:9px 14px;
    border-radius:10px;
    border:none;
    cursor:pointer;
    text-decoration:none;
    display:inline-block;
}
.btn-primary{ background:#2563eb; color:#fff; }
.btn-danger{ background:#dc2626; color:#fff; }
.btn-gray{ background: rgba(255,255,255,.18); color:#fff; }

.btn:hover{ opacity:.9; }

.msg-ok{ color:#22c55e; margin:8px 0; }
.msg-err{ color:#f87171; margin:8px 0; }

/* BLUE PANEL */
.blue-panel{
    background: var(--blue-surface);
    border:1px solid var(--blue-border);
    border-radius: var(--radius);
    padding:16px;
    backdrop-filter: blur(16px);
}

/* TABLE */
.table-wrap{ overflow:auto; border-radius:14px; }
table{
    width:100%;
    border-collapse:collapse;
    min-width:900px;
}
th,td{
    padding:11px;
    border-bottom:1px solid rgba(255,255,255,.18);
    text-align:left;
}
th{
    background: rgba(15,23,42,.35);
    position:sticky;
    top:0;
}
tr:hover td{ background: rgba(255,255,255,.06); }

.box{
    border:1px solid rgba(255,255,255,.25);
    border-radius:12px;
    padding:10px;
    background: rgba(255,255,255,.12);
}
</style>
</head>

<body class="ui-bg" style="--bg-image:url('../assets/img/admin-bg.jpg');">

<div class="ui-wrap">

    <div class="glass">
        <h2>Manage Users</h2>
        <p class="muted">Administrimi i përdoruesve të sistemit</p>

        <?php if (!empty($_SESSION['success'])): ?>
            <p class="msg-ok"><?= htmlspecialchars($_SESSION['success']) ?></p>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <p class="msg-err"><?= htmlspecialchars($_SESSION['error']) ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </div>

    <div class="glass">
        <h3>Shto User</h3>

        <form method="POST">
            <div class="row">
                <input type="text" name="first_name" placeholder="Emri" required>
                <input type="text" name="last_name" placeholder="Mbiemri" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>

                <select name="role_id" id="roleSelect" required>
                    <?php foreach($roles as $rid => $rname): ?>
                        <option value="<?= (int)$rid ?>"><?= htmlspecialchars($rname) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="userTypeWrap" style="margin-top:12px; display:none;">
                <select name="user_type" id="userTypeSelect">
                    <option value="">-- User Type --</option>
                    <option value="patient">patient</option>
                    <option value="doctor">doctor</option>
                </select>
            </div>

            <div id="specWrap" style="margin-top:12px; display:none;">
                <div class="box">
                    <?php while($s = $allSpecs->fetch_assoc()): ?>
                        <label style="display:block;">
                            <input type="checkbox" name="specializations[]" value="<?= (int)$s['id'] ?>">
                            <?= htmlspecialchars($s['name']) ?>
                        </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <div style="margin-top:14px;">
                <button class="btn btn-primary" type="submit" name="add_user">Shto</button>
            </div>
        </form>
    </div>

    <div class="glass">
        <h3>Lista e Users</h3>

        <div class="blue-panel table-wrap">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Emri</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>User Type</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if($users && $users->num_rows > 0): ?>
                    <?php while($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$u['id'] ?></td>
                            <td><?= htmlspecialchars($u['full_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($u['role_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($u['user_type'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($u['created_at'] ?? '-') ?></td>
                            <td>
                                <a class="btn btn-gray" href="user_edit.php?id=<?= (int)$u['id'] ?>">Update</a>
                                <a class="btn btn-danger"
                                   href="manage_users.php?delete_id=<?= (int)$u['id'] ?>"
                                   onclick="return confirm('Are you sure?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7">Nuk ka përdorues</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
(function(){
    const roleSelect = document.getElementById('roleSelect');
    const userTypeWrap = document.getElementById('userTypeWrap');
    const userTypeSelect = document.getElementById('userTypeSelect');
    const specWrap = document.getElementById('specWrap');

    function refresh(){
        const role = roleSelect.options[roleSelect.selectedIndex].text.toLowerCase();
        if (role === 'user') {
            userTypeWrap.style.display = 'block';
            specWrap.style.display = (userTypeSelect.value === 'doctor') ? 'block' : 'none';
        } else {
            userTypeWrap.style.display = 'none';
            specWrap.style.display = 'none';
        }
    }

    roleSelect.addEventListener('change', refresh);
    userTypeSelect.addEventListener('change', refresh);
    refresh();
})();
</script>

</body>
</html>
