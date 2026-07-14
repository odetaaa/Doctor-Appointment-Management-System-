<?php
require_once "../connection.php";
require_once "session_check.php";

// Vetëm admin mund të hyjë
if ($_SESSION['role'] !== 'admin') {
    die("Access denied");
}

// Marr të gjithë user-at
$result = $conn->query("SELECT id, email, role FROM users ORDER BY id DESC");
?>

<h2>Admin Panel - Users</h2>

<a href="user_add.php">Add New User</a><br><br>

<table border="1" cellpadding="5" cellspacing="0">
<tr>
    <th>ID</th>
    <th>Email</th>
    <th>Role</th>
    <th>Actions</th>
</tr>

<?php while($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['email'] ?></td>
    <td><?= $row['role'] ?></td>
    <td>
        <a href="user_edit.php?id=<?= $row['id'] ?>">Edit</a> |
        <a href="user_delete.php?id=<?= $row['id'] ?>" onclick="return confirm('Delete user?')">Delete</a>
    </td>
</tr>
<?php endwhile; ?>
</table>
