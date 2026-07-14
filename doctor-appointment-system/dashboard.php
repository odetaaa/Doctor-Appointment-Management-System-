<?php
session_start();
require_once "connection.php";
require_once "Auth.php";

$auth = new Auth($conn);
$auth->checkSession();

// Merr user_type në mënyrë të sigurt
$user_type = $_SESSION['user_type'] ?? 'Not set';
?>

<h2>Dashboard</h2>

<p>Email: <?= htmlspecialchars($_SESSION['email']) ?></p>
<p>Role: <?= htmlspecialchars($_SESSION['role_name']) ?></p>
<p>User Type: <?= htmlspecialchars($user_type) ?></p>

<ul>
    <?php if ($_SESSION['role_name'] === 'admin'): ?>
        <li><a href="admin/manage_users.php">Manage Users</a></li>
        <li><a href="admin/admin_logs.php">Login Logs</a></li>

    <?php elseif ($_SESSION['role_name'] === 'user'): ?>
        <?php if ($user_type === 'doctor'): ?>
            <li><a href="doctor/dashboard.php">Doctor Dashboard</a></li>
        <?php elseif ($user_type === 'patient'): ?>
            <li><a href="patient/dashboard.php">Patient Dashboard</a></li>
        <?php else: ?>
            <li><a href="choose_type.php">Choose Role</a></li>
        <?php endif; ?>

    <?php endif; ?>

    <li><a href="logout.php">Logout</a></li>
</ul>
