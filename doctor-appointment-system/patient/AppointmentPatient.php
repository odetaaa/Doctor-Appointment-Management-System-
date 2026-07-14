<?php 
session_start();
require_once "../session_timeout.php";

if (!isset($_SESSION['user_id']) || trim(strtolower($_SESSION['user_type'] ?? '')) !== 'patient') {
    die("Access denied");
}

require_once "../connection.php";
require_once "../notifications.php";

$user_id = (int)$_SESSION['user_id'];

// Merr profilin e pacientit nga tabela patient (jo users)
$stmt = $conn->prepare("SELECT id, full_name, email FROM patient WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Patient profile not found. (Login once as patient so the profile is created.)");
}

$patient = $res->fetch_assoc();
$patient_id = (int)$patient['id'];
$patient_name = $patient['full_name'] ?? $_SESSION['email'];

// =====================
// Specializimet + Filter
// =====================
$selected_spec = isset($_GET['spec']) ? (int)$_GET['spec'] : 0;

// Listë specializimesh për dropdown
$spec_result = $conn->query("SELECT id, name FROM specializations ORDER BY name ASC");

// Listë doktorësh për dropdown (nëse zgjidhet specializimi, filtro doktorët)
if ($selected_spec > 0) {
    $stmtDocs = $conn->prepare("
        SELECT 
            d.id, d.name,
            GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', ') AS specialties
        FROM doctors d
        INNER JOIN doctor_specializations ds ON ds.doctor_id = d.id
        INNER JOIN specializations s ON s.id = ds.specialization_id
        WHERE ds.specialization_id = ?
        GROUP BY d.id, d.name
        ORDER BY d.name ASC
    ");
    $stmtDocs->bind_param("i", $selected_spec);
    $stmtDocs->execute();
    $doctors_result = $stmtDocs->get_result();
} else {
    // kur s'ka zgjedhur specializim, i shfaqim të gjithë (si më parë), por me specializime reale
    $doctors_result = $conn->query("
        SELECT 
            d.id, d.name,
            COALESCE(GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', '), d.specialty) AS specialties
        FROM doctors d
        LEFT JOIN doctor_specializations ds ON ds.doctor_id = d.id
        LEFT JOIN specializations s ON s.id = ds.specialization_id
        GROUP BY d.id, d.name, d.specialty
        ORDER BY d.name ASC
    ");
}

// =====================
// Krijo appointment
// =====================
if (isset($_POST['create'])) {
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];

    $stmtC = $conn->prepare("INSERT INTO appointment (patient_id, doctor_id, appointment_date, status) VALUES (?, ?, ?, 'pending')");
    $stmtC->bind_param("iis", $patient_id, $doctor_id, $appointment_date);

    if ($stmtC->execute()) {
        $_SESSION['success'] = "Appointment u krijua (pending).";
    } else {
        $_SESSION['error'] = "Nuk u krijua appointment.";
    }

    // ruaj filterin e zgjedhur në redirect (që të mos humbasë dropdown)
    $qs = ($selected_spec > 0) ? ("?spec=" . $selected_spec) : "";
    header("Location: AppointmentPatient.php" . $qs);
    exit;
}


// =====================
// Cancel appointment + njofto doktorin
// =====================
if (isset($_GET['cancel'])) {
    $app_id = (int)$_GET['cancel'];

    // gjej doctor_id per ate appointment (vetëm nëse është i këtij pacienti)
    $stmtFind = $conn->prepare("SELECT doctor_id, appointment_date FROM appointment WHERE id=? AND patient_id=?");
    $stmtFind->bind_param("ii", $app_id, $patient_id);
    $stmtFind->execute();
    $r = $stmtFind->get_result();

    if ($r->num_rows === 1) {
        $row = $r->fetch_assoc();
        $doctor_id = (int)$row['doctor_id'];
        $date = $row['appointment_date'];

        // mos e fshi - vendose si canceled
        $stmtU = $conn->prepare("UPDATE appointment SET status='canceled' WHERE id=? AND patient_id=?");
        $stmtU->bind_param("ii", $app_id, $patient_id);
        $stmtU->execute();

        // gjej user_id te doktorit (nga doctors.email -> users.id)
        $stmtDoc = $conn->prepare("SELECT email, name FROM doctors WHERE id=?");
        $stmtDoc->bind_param("i", $doctor_id);
        $stmtDoc->execute();
        $docRes = $stmtDoc->get_result();

        if ($docRes->num_rows === 1) {
            $doc = $docRes->fetch_assoc();
            $docEmail = $doc['email'];
            $docName = $doc['name'];

            $stmtUser = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $stmtUser->bind_param("s", $docEmail);
            $stmtUser->execute();
            $uRes = $stmtUser->get_result();

            if ($uRes->num_rows === 1) {
                $doctor_user_id = (int)$uRes->fetch_assoc()['id'];
                $msg = "Pacienti '" . ($patient_name ?? 'Unknown') . "' canceloi appointment-in (" . $date . ").";
                notify_user($conn, $doctor_user_id, $msg);
            }
        }

        $_SESSION['success'] = "Appointment u anulua dhe doktori u njoftua.";
    } else {
        $_SESSION['error'] = "Appointment nuk u gjet.";
    }

    // ruaj filterin në redirect
    $qs = ($selected_spec > 0) ? ("?spec=" . $selected_spec) : "";
    header("Location: AppointmentPatient.php" . $qs);
    exit;
}

// =====================
// Merr appointments
// =====================
$stmtA = $conn->prepare(
    "SELECT 
        a.id AS app_id, 
        a.appointment_date, 
        a.status, 
        d.name AS doctor_name,
        COALESCE(GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', '), d.specialty) AS specialty
     FROM appointment a
     INNER JOIN doctors d ON a.doctor_id = d.id
     LEFT JOIN doctor_specializations ds ON ds.doctor_id = d.id
     LEFT JOIN specializations s ON s.id = ds.specialization_id
     WHERE a.patient_id = ?
     GROUP BY a.id, a.appointment_date, a.status, d.name, d.specialty
     ORDER BY a.appointment_date ASC"
);
$stmtA->bind_param("i", $patient_id);
$stmtA->execute();
$appointments = $stmtA->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments</title>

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
                linear-gradient(120deg, rgba(0,0,0,.45), rgba(0,0,0,.18)),
                radial-gradient(1200px 700px at 20% 10%, rgba(37,99,235,.40), transparent 55%),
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
        .subtitle{ margin:6px 0 0; opacity:.9; }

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

        .msg{
            padding: 10px 12px;
            border-radius: 12px;
            margin: 12px 0 0;
            border: 1px solid rgba(255,255,255,.22);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .msg.error{ background: rgba(220,38,38,.22); }
        .msg.success{ background: rgba(16,185,129,.22); }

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

        .grid{
            display:grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        @media (max-width: 820px){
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
            min-width: 820px;
        }
        .table th, .table td{
            padding: 11px 12px;
            border-bottom: 1px solid rgba(255,255,255,.16);
            text-align:left;
            white-space: nowrap;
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
        .badge.approved, .badge.confirmed{ background: rgba(59,130,246,.22); }
        .badge.completed{ background: rgba(16,185,129,.22); }
        .badge.canceled{ background: rgba(220,38,38,.22); }

        .mtop{ margin-top: 14px; }
        .link{ color: rgba(255,255,255,.92); text-decoration:none; }
        .link:hover{ text-decoration: underline; }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('../assets/img/patient-bg.jpg');">

<div class="ui-wrap">
    <div class="glass">

        <div class="row between">
            <div>
                <h2 class="title">Appointments for <?= htmlspecialchars($patient_name) ?></h2>
                <p class="subtitle">Book & manage appointments</p>
            </div>
            <div class="actions">
                <a href="dashboard.php">Dashboard</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="msg success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="msg error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="blue-panel">
            <h3 style="margin:0 0 8px;">Book a New Appointment</h3>

            <!-- 1) Filter: Specializimi (GET) -->
            <form method="get" style="margin-bottom:12px;">
                <div class="form-row" style="margin-top:0;">
                    <label>Specializimi</label>
                    <select name="spec" onchange="this.form.submit()" required>
                        <option value="0">Zgjidh specializimin</option>
                        <?php while ($sp = $spec_result->fetch_assoc()): ?>
                            <option value="<?= (int)$sp['id'] ?>" <?= ((int)$sp['id'] === $selected_spec) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sp['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <noscript><button type="submit" class="btn" style="width:auto;">Filtro</button></noscript>
                </div>
            </form>

            <!-- 2) Booking (POST) si më parë -->
            <form method="post">
                <div class="grid">
                    <div class="form-row" style="margin-top:0;">
                        <label>Doctor</label>
                        <select name="doctor_id" required>
                            <option value="">Select Doctor</option>
                            <?php while ($doc = $doctors_result->fetch_assoc()): ?>
                                <option value="<?= (int)$doc['id'] ?>">
                                    <?= htmlspecialchars($doc['name']) ?>
                                    (<?= htmlspecialchars($doc['specialties'] ?? $doc['specialty'] ?? '') ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-row" style="margin-top:0;">
                        <label>Date</label>
                        <input type="date" name="appointment_date" required>
                    </div>
                </div>

                <button type="submit" name="create" class="btn" style="width:auto;">Book Appointment</button>
            </form>
        </div>

        <div style="height:14px;"></div>

        <div class="blue-panel">
            <h3 style="margin:0 0 8px;">My Appointments</h3>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Specialty</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th style="width:140px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($appointments->num_rows === 0): ?>
                            <tr><td colspan="5">No appointments yet</td></tr>
                        <?php else: ?>
                            <?php while ($row = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                                    <td><?= htmlspecialchars($row['specialty']) ?></td>
                                    <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                                    <td>
                                        <span class="badge <?= htmlspecialchars($row['status']) ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (in_array($row['status'], ['pending','approved'], true)): ?>
                                            <a class="btn danger"
                                               style="display:inline-block; width:auto; padding:8px 10px; text-decoration:none;"
                                               href="AppointmentPatient.php?cancel=<?= (int)$row['app_id'] ?><?= ($selected_spec > 0 ? '&spec=' . $selected_spec : '') ?>"
                                               onclick="return confirm('Cancel this appointment?');">Cancel</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row between mtop">
            <a class="link" href="dashboard.php">Back to Dashboard</a>
            <a class="link" href="../logout.php">Logout</a>
        </div>

    </div>
</div>

</body>
</html>
