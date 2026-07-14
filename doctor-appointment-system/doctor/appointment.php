<?php
session_start();
require_once "../session_timeout.php";

if (!isset($_SESSION['user_id']) || trim(strtolower($_SESSION['user_type'] ?? '')) !== 'doctor') {
    die("Access denied");
}

require_once "../connection.php";
require_once "EditAppointment.php";
require_once "DeleteAppointment.php";
require_once "AddAppointment.php";

// Helpers for datetime-local <-> MySQL DATETIME
function normalize_datetime_local(string $dt): string {
    $dt = trim($dt);
    if ($dt === '') return $dt;

    $dt = str_replace('T', ' ', $dt);
    if (strlen($dt) === 16) { // YYYY-MM-DD HH:MM
        $dt .= ":00";
    }
    return $dt;
}

function to_datetime_local(string $dt): string {
    $dt = trim($dt);
    if ($dt === '') return '';
    $dt = str_replace(' ', 'T', $dt);
    return substr($dt, 0, 16);
}

// Gjej doctor_id nga email
$useremail = $_SESSION['email'];
$stmt = $conn->prepare("SELECT id, name FROM doctors WHERE email=?");
$stmt->bind_param("s", $useremail);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows !== 1) {
    die("Doctor profile not found");
}

$doctor = $res->fetch_assoc();
$doctor_id = (int)$doctor['id'];
$doctor_name = $doctor['name'];

/* =========================
   SHTESE (opsionale): Merr specializimet e doktorit
   (NUK prek logjiken e appointments, thjesht per shfaqje)
   ========================= */
$doctor_specs = '';
$stmtS = $conn->prepare("
    SELECT COALESCE(GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', '), '') AS specs
    FROM doctor_specializations ds
    JOIN specializations s ON s.id = ds.specialization_id
    WHERE ds.doctor_id = ?
");
$stmtS->bind_param("i", $doctor_id);
$stmtS->execute();
$specsRow = $stmtS->get_result()->fetch_assoc();
$doctor_specs = $specsRow['specs'] ?? '';
/* ========================= */

$editor = new EditAppointment($conn, $doctor_id);
$deleter = new DeleteAppointment($conn, $doctor_id);
$adder = new AddAppointment($conn, $doctor_id);

// ===== ADD (doctor creates) =====
if (isset($_POST['add_appointment'])) {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $date = normalize_datetime_local($_POST['appointment_date'] ?? '');
    $status = trim($_POST['status'] ?? 'pending');

    if ($patient_id > 0 && $date !== '') {
        $adder->create($patient_id, $date, $status);
    }
    header("Location: appointment.php");
    exit;
}

// ===== DELETE (hard delete) =====
if (isset($_GET['delete'])) {
    $app_id = (int)$_GET['delete'];
    $deleter->deleteById($app_id);
    header("Location: appointment.php");
    exit;
}

// ===== EDIT =====
if (isset($_POST['edit'])) {
    $app_id = (int)$_POST['app_id'];
    $new_date = normalize_datetime_local($_POST['appointment_date'] ?? '');
    $new_status = trim($_POST['status'] ?? 'pending');

    $editor->update($app_id, $new_date, $new_status);
    header("Location: appointment.php");
    exit;
}

$appointments = $editor->getAppointments();
$patients = $adder->getPatients();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Dr. <?= htmlspecialchars($doctor_name) ?></title>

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
            --danger:#dc2626;
            --danger-dark:#b91c1c;

            --blue-surface: rgba(37,99,235,.14);
            --blue-border: rgba(147,197,253,.35);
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
                linear-gradient(120deg, rgba(0,0,0,.45), rgba(0,0,0,.18)),
                radial-gradient(1200px 700px at 20% 10%, rgba(37,99,235,.40), transparent 55%),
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
            padding: 40px 16px;
        }

        .glass{
            width: min(1100px, 96vw);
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

        .title{ margin:0; font-size: 26px; }
        .subtitle{ margin:6px 0 0; opacity:.92; }

        .actions{ display:flex; gap:10px; flex-wrap:wrap; }
        .actions a{
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.22);
            color: rgba(255,255,255,.95);
            text-decoration:none;
            display:inline-flex;
            align-items:center;
            justify-content:center;
        }
        .actions a:hover{ background: rgba(255,255,255,.20); }

        .blue-panel{
            background: var(--blue-surface);
            border: 1px solid var(--blue-border);
            border-radius: var(--radius);
            padding: 16px;
            box-shadow: 0 12px 40px rgba(0,0,0,.18);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .grid{
            display:grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }
        @media (max-width: 980px){
            .grid{ grid-template-columns: 1fr; }
        }

        .form-row{ display:flex; flex-direction:column; gap:8px; margin-top: 12px; }
        label{ font-size: 13px; opacity: .95; }

        input, select, button{ font: inherit; }
        input, select{
            width:100%;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.28);
            background: rgba(255,255,255,.92);
            outline:none;
            color:#0b1220;
        }
        input:focus, select:focus{
            border-color: rgba(147,197,253,.85);
            box-shadow: 0 0 0 4px rgba(59,130,246,.25);
        }

        .btn{
            margin-top: 12px;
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

        .btn.danger{ background: var(--danger); }
        .btn.danger:hover{ background: var(--danger-dark); }

        .table-wrap{ overflow:auto; border-radius: 14px; margin-top: 10px; }
        .table{
            width:100%;
            border-collapse: collapse;
            min-width: 980px;
        }
        .table th, .table td{
            padding: 11px 12px;
            border-bottom: 1px solid rgba(255,255,255,.16);
            text-align:left;
            white-space: nowrap;
            vertical-align: middle;
        }
        .table th{
            position: sticky;
            top: 0;
            background: rgba(15,23,42,.35);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            font-weight: 650;
        }
        .table tr:hover td{ background: rgba(255,255,255,.06); }

        .badge{
            display:inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,.22);
            background: rgba(255,255,255,.14);
            font-size: 12px;
            text-transform: capitalize;
        }
        .badge.pending{ background: rgba(245,158,11,.22); }
        .badge.confirmed{ background: rgba(59,130,246,.22); }
        .badge.completed{ background: rgba(16,185,129,.22); }
        .badge.canceled{ background: rgba(220,38,38,.22); }

        /* ✅ Update form brenda tabeles me layout clean */
        .inline-edit{
            display:inline-flex;
            gap:8px;
            align-items:center;
            flex-wrap: wrap;
        }
        .inline-edit input[type="datetime-local"]{
            width:auto;
            min-width: 210px;
        }
        .inline-edit select{
            width:auto;
            min-width: 140px;
        }

        .mtop{ margin-top: 12px; }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('../assets/img/doctor-bg.jpg');">

<div class="ui-wrap">
    <div class="glass">

        <div class="row between">
            <div>
                <h2 class="title">Appointments - Dr. <?= htmlspecialchars($doctor_name) ?></h2>
                <?php if (!empty($doctor_specs)): ?>
                    <p class="subtitle"><b>Specializimet:</b> <?= htmlspecialchars($doctor_specs) ?></p>
                <?php else: ?>
                    <p class="subtitle">Menaxho appointment-et</p>
                <?php endif; ?>
            </div>
            <div class="actions">
                <a href="dashboard.php">Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>

        <div class="blue-panel">
            <h3 style="margin:0 0 8px;">Shto Appointment</h3>

            <form method="post">
                <input type="hidden" name="add_appointment" value="1" />

                <div class="grid">
                    <div class="form-row" style="margin-top:0;">
                        <label>Pacienti</label>
                        <select name="patient_id" required>
                            <option value="">-- Zgjidh pacientin --</option>
                            <?php while($p = $patients->fetch_assoc()): ?>
                                <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['full_name']) ?> (<?= htmlspecialchars($p['email']) ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-row" style="margin-top:0;">
                        <label>Data/Koha</label>
                        <input type="datetime-local" name="appointment_date" required />
                    </div>

                    <div class="form-row" style="margin-top:0;">
                        <label>Status</label>
                        <select name="status">
                            <option value="pending">pending</option>
                            <option value="confirmed">confirmed</option>
                            <option value="completed">completed</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn" style="width:auto;">Shto</button>
            </form>
        </div>

        <div style="height:14px;"></div>

        <div class="blue-panel">
            <h3 style="margin:0 0 8px;">Lista e Appointments</h3>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pacienti</th>
                            <th>Email</th>
                            <th>Data/Koha</th>
                            <th>Status</th>
                            <th style="width:520px;">Veprime</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td><?= (int)$row['app_id'] ?></td>
                                <td><?= htmlspecialchars($row['patient_name']) ?></td>
                                <td><?= htmlspecialchars($row['patient_email']) ?></td>
                                <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                                <td>
                                    <span class="badge <?= htmlspecialchars($row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" class="inline-edit">
                                        <input type="hidden" name="edit" value="1">
                                        <input type="hidden" name="app_id" value="<?= (int)$row['app_id'] ?>">
                                        <input type="datetime-local" name="appointment_date" required value="<?= htmlspecialchars(to_datetime_local($row['appointment_date'])) ?>">
                                        <select name="status">
                                            <option value="pending"   <?= ($row['status']==='pending') ? 'selected' : '' ?>>pending</option>
                                            <option value="confirmed" <?= ($row['status']==='confirmed') ? 'selected' : '' ?>>confirmed</option>
                                            <option value="completed" <?= ($row['status']==='completed') ? 'selected' : '' ?>>completed</option>
                                            <option value="canceled"  <?= ($row['status']==='canceled') ? 'selected' : '' ?>>canceled</option>
                                        </select>
                                        <button type="submit" class="btn" style="width:auto; padding:8px 10px;">Update</button>
                                    </form>
                                    <a class="btn danger"
                                       style="display:inline-block; width:auto; padding:8px 10px; text-decoration:none; margin-left:8px;"
                                       href="appointment.php?delete=<?= (int)$row['app_id'] ?>"
                                       onclick="return confirm('Fshije appointment?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>
</div>

</body>
</html>
