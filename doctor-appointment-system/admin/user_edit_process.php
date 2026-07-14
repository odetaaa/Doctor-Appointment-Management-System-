<?php
require_once "../connection.php";
require_once "../Auth.php";
require_once "../Specialization.php";

$auth = new Auth($conn);
$auth->checkSession();

if (($_SESSION['role'] ?? null) !== 'admin') die("Access denied");
if (!isset($_POST['update_user'])) die("Invalid request");

$id = (int)($_POST['id'] ?? 0);
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$role_id = (int)($_POST['role_id'] ?? 0);

if ($id <= 0 || $email === '' || $role_id <= 0) die("Invalid data");

/* Merr email e vjetër + user_type i vjetër */
$stmtOld = $conn->prepare("SELECT email, user_type FROM users WHERE id=? LIMIT 1");
$stmtOld->bind_param("i", $id);
$stmtOld->execute();
$oldRow = $stmtOld->get_result()->fetch_assoc();
$old_email = $oldRow['email'] ?? '';
$old_user_type = strtolower(trim($oldRow['user_type'] ?? ''));

/* gjej role_name */
$stmtRole = $conn->prepare("SELECT role_name FROM roles WHERE id=? LIMIT 1");
$stmtRole->bind_param("i", $role_id);
$stmtRole->execute();
$roleRow = $stmtRole->get_result()->fetch_assoc();
$role_name = strtolower(trim($roleRow['role_name'] ?? ''));

/* user_type vetëm kur role = user */
$user_type = null;
if ($role_name === 'user') {
    $ut = strtolower(trim($_POST['user_type'] ?? ''));
    if (in_array($ut, ['doctor','patient'], true)) $user_type = $ut;
}

/* Update users + user_profiles (logjika bazë) */
$stmt1 = $conn->prepare("UPDATE users SET email=?, role_id=?, user_type=? WHERE id=?");
$stmt1->bind_param("sisi", $email, $role_id, $user_type, $id);
$stmt1->execute();

$stmt2 = $conn->prepare("UPDATE user_profiles SET full_name=? WHERE user_id=?");
$stmt2->bind_param("si", $full_name, $id);
$stmt2->execute();

/* Nëse është patient: siguro patient row + update */
if ($user_type === 'patient') {
    $chkP = $conn->prepare("SELECT id FROM patient WHERE user_id=? LIMIT 1");
    $chkP->bind_param("i", $id);
    $chkP->execute();
    $pRes = $chkP->get_result();

    if ($pRes->num_rows === 1) {
        $pid = (int)$pRes->fetch_assoc()['id'];
        $upP = $conn->prepare("UPDATE patient SET full_name=?, email=? WHERE id=?");
        $upP->bind_param("ssi", $full_name, $email, $pid);
        $upP->execute();
    } else {
        $insP = $conn->prepare("INSERT INTO patient (user_id, full_name, email) VALUES (?, ?, ?)");
        $insP->bind_param("iss", $id, $full_name, $email);
        $insP->execute();
    }
}

/* Nëse është doctor: siguro doctors row + ruaj specializimet */
if ($user_type === 'doctor') {
    $doctor_id = null;

    // provo me email të vjetër (nëse u ndryshua)
    if ($old_email !== '') {
        $stmtD = $conn->prepare("SELECT id FROM doctors WHERE email=? LIMIT 1");
        $stmtD->bind_param("s", $old_email);
        $stmtD->execute();
        $dRes = $stmtD->get_result();
        if ($dRes->num_rows === 1) {
            $doctor_id = (int)$dRes->fetch_assoc()['id'];
            $updDoc = $conn->prepare("UPDATE doctors SET name=?, email=? WHERE id=?");
            $updDoc->bind_param("ssi", $full_name, $email, $doctor_id);
            $updDoc->execute();
        }
    }

    // provo me email të ri
    if ($doctor_id === null) {
        $stmtD2 = $conn->prepare("SELECT id FROM doctors WHERE email=? LIMIT 1");
        $stmtD2->bind_param("s", $email);
        $stmtD2->execute();
        $dRes2 = $stmtD2->get_result();
        if ($dRes2->num_rows === 1) {
            $doctor_id = (int)$dRes2->fetch_assoc()['id'];
            $updDoc2 = $conn->prepare("UPDATE doctors SET name=?, email=? WHERE id=?");
            $updDoc2->bind_param("ssi", $full_name, $email, $doctor_id);
            $updDoc2->execute();
        }
    }

    // nëse s’ka doktor fare, krijoje
    if ($doctor_id === null) {
        $insDoc = $conn->prepare("INSERT INTO doctors (name, email, specialty) VALUES (?, ?, 'General')");
        $insDoc->bind_param("ss", $full_name, $email);
        $insDoc->execute();
        $doctor_id = (int)$conn->insert_id;
    }

    $spec_ids = $_POST['specializations'] ?? [];
    $spec = new Specialization($conn);
    $spec->setForDoctor($doctor_id, $spec_ids);
}

header("Location: manage_users.php");
exit;
