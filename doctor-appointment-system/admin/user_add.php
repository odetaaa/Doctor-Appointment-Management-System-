<?php
require_once "../connection.php";
require_once "../Auth.php";

$auth = new Auth($conn);
$auth->checkSession();

if (($_SESSION['role'] ?? null) !== 'admin') die("Access denied");
?>

<h2>Add User</h2>

<form method="POST" action="user_add_process.php">
    Email: <input type="email" name="email" required><br><br>
    Password: <input type="password" name="password" required><br><br>

    Role:
    <select name="role_id" required>
        <?php
        $roles = $conn->query("SELECT id, role_name FROM roles ORDER BY id ASC");
        while ($r = $roles->fetch_assoc()):
        ?>
            <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['role_name']) ?></option>
        <?php endwhile; ?>
    </select>
    <br><br>

    <button type="submit">Create</button>
</form>
