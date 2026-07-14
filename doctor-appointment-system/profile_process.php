<?php
session_start();
require_once "connection.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_POST['save_profile'])) {
    header("Location: profile.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$full_name = trim($_POST['full_name'] ?? '');

if ($full_name === '') {
    $_SESSION['error'] = "Full name është i detyrueshëm.";
    header("Location: profile.php");
    exit;
}

// Kontrollo a ekziston user_profiles për user-in
$stmt = $conn->prepare("SELECT id, profile_photo FROM user_profiles WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

$hasProfile = ($res && $res->num_rows === 1);
$current = $hasProfile ? $res->fetch_assoc() : ['profile_photo' => null];

$photo_path = $current['profile_photo'] ?? null;

// ===== Upload foto (opsionale) =====
if (!empty($_FILES['photo']['name'])) {
    $file = $_FILES['photo'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Gabim gjatë upload-it të fotos.";
        header("Location: profile.php");
        exit;
    }

    // max 2MB
    if ($file['size'] > 2 * 1024 * 1024) {
        $_SESSION['error'] = "Foto shumë e madhe (max 2MB).";
        header("Location: profile.php");
        exit;
    }

    // kontrollo tipin real
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $ext = null;
    if ($mime === 'image/jpeg') $ext = 'jpg';
    if ($mime === 'image/png')  $ext = 'png';

    if ($ext === null) {
        $_SESSION['error'] = "Lejohen vetëm JPG ose PNG.";
        header("Location: profile.php");
        exit;
    }

    // krijo folder-at nëse s'ekzistojnë
    $dirAbs = __DIR__ . "/uploads/profile";
    if (!is_dir($dirAbs)) {
        mkdir($dirAbs, 0777, true);
    }

    $filename = "u{$user_id}_" . time() . "." . $ext;
    $destAbs = $dirAbs . "/" . $filename;
    $destRel = "uploads/profile/" . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
        $_SESSION['error'] = "Nuk u ruajt foto. Kontrollo folderin uploads/profile.";
        header("Location: profile.php");
        exit;
    }

    $photo_path = $destRel;
}

// ===== Ruaj në DB (INSERT ose UPDATE) =====
if ($hasProfile) {
    $up = $conn->prepare("UPDATE user_profiles SET full_name=?, profile_photo=? WHERE user_id=?");
    $up->bind_param("ssi", $full_name, $photo_path, $user_id);
    $up->execute();
} else {
    $ins = $conn->prepare("INSERT INTO user_profiles (user_id, full_name, profile_photo) VALUES (?, ?, ?)");
    $ins->bind_param("iss", $user_id, $full_name, $photo_path);
    $ins->execute();
}

// (opsionale) ruaje në session që ta përdorësh në dashboard
$_SESSION['full_name'] = $full_name;

$_SESSION['success'] = "Profili u ruajt me sukses.";
header("Location: profile.php");
exit;
