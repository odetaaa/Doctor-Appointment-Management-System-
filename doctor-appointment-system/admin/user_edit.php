<?php
require_once "../connection.php";
require_once "../Auth.php";
require_once "../Specialization.php";

$auth = new Auth($conn);
$auth->checkSession();

if (($_SESSION['role'] ?? null) !== 'admin') die("Access denied");
if (!isset($_GET['id'])) die("User ID nuk u dërgua!");

$id = (int)$_GET['id'];

$spec = new Specialization($conn);

/* Merr user + role + profile */
$stmt = $conn->prepare("
    SELECT 
        users.id, users.email, users.role_id, users.user_type,
        user_profiles.full_name,
        roles.role_name
    FROM users
    LEFT JOIN roles ON users.role_id = roles.id
    LEFT JOIN user_profiles ON users.id = user_profiles.user_id
    WHERE users.id=?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows !== 1) die("Përdoruesi nuk u gjet!");
$user = $res->fetch_assoc();

/* roles list */
$roles_result = $conn->query("SELECT * FROM roles");
$roles = [];
while ($r = $roles_result->fetch_assoc()) {
    $roles[(int)$r['id']] = $r['role_name'];
}

/* specializations për doktorin (nëse është doctor) */
$selectedSpecIds = [];
$doctor_id = null;

$isUserRole = (strtolower(trim($user['role_name'] ?? '')) === 'user');
$isDoctor = ($isUserRole && strtolower(trim($user['user_type'] ?? '')) === 'doctor');

$allSpecs = $spec->getAll();

if ($isDoctor) {
    $stmtD = $conn->prepare("SELECT id FROM doctors WHERE email=? LIMIT 1");
    $stmtD->bind_param("s", $user['email']);
    $stmtD->execute();
    $dRes = $stmtD->get_result();

    if ($dRes->num_rows === 1) {
        $doctor_id = (int)$dRes->fetch_assoc()['id'];
        $selectedSpecIds = $spec->getForDoctor($doctor_id);
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <title>Edit User</title>
  <style>
    body { font-family: Arial, sans-serif; }
    .card { border:1px solid #ddd; border-radius:8px; padding:16px; max-width:720px; }
    input, select, button { padding:8px; width:100%; margin:6px 0; }
    .box { border:1px solid #ddd; padding:10px; border-radius:6px; max-width:420px; }
    .btn { padding:10px; border:0; border-radius:6px; cursor:pointer; }
    .btn-primary { background:#0d6efd; color:white; }
  </style>
</head>
<body>

<div class="card">
  <h2>Edit User</h2>

  <form method="POST" action="user_edit_process.php" id="editForm">
      <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">

      <label>Full Name:</label>
      <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>

      <label>Email:</label>
      <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>

      <label>Role:</label>
      <select name="role_id" id="roleSelect">
          <?php foreach($roles as $rid => $rname): ?>
              <option value="<?= (int)$rid ?>" <?= ((int)$rid === (int)$user['role_id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($rname) ?>
              </option>
          <?php endforeach; ?>
      </select>

      <div id="userTypeWrap" style="display:none;">
          <label>User Type:</label>
          <select name="user_type" id="userTypeSelect">
              <option value="">-- Zgjidh --</option>
              <option value="patient" <?= (strtolower($user['user_type'] ?? '') === 'patient') ? 'selected' : '' ?>>patient</option>
              <option value="doctor"  <?= (strtolower($user['user_type'] ?? '') === 'doctor') ? 'selected' : '' ?>>doctor</option>
          </select>
      </div>

      <div id="specWrap" style="display:none; margin-top:10px;">
          <label>Specializimet (për doktorin):</label>

          <?php if ($doctor_id === null): ?>
              <p style="color:#b00; margin:6px 0;">
                  Ky user është doktor, por nuk u gjet te tabela <b>doctors</b>.
                  Kur ta ruash, do krijohet automatikisht.
              </p>
          <?php endif; ?>

          <div class="box">
              <?php while ($s = $allSpecs->fetch_assoc()): ?>
                  <?php $sid = (int)$s['id']; ?>
                  <label style="display:block; margin:4px 0;">
                      <input
                          type="checkbox"
                          name="specializations[]"
                          value="<?= $sid ?>"
                          <?= in_array($sid, $selectedSpecIds, true) ? 'checked' : '' ?>
                      >
                      <?= htmlspecialchars($s['name']) ?>
                  </label>
              <?php endwhile; ?>
          </div>
      </div>

      <button class="btn btn-primary" type="submit" name="update_user">Update User</button>
  </form>

  <br>
  <a href="manage_users.php">Back to List</a>
</div>

<script>
(function(){
    const roleSelect = document.getElementById('roleSelect');
    const userTypeWrap = document.getElementById('userTypeWrap');
    const userTypeSelect = document.getElementById('userTypeSelect');
    const specWrap = document.getElementById('specWrap');

    function roleText(){
        const opt = roleSelect.options[roleSelect.selectedIndex];
        return (opt ? opt.text : '').toLowerCase().trim();
    }

    function refresh(){
        const r = roleText();
        if (r === 'user') {
            userTypeWrap.style.display = 'block';
        } else {
            userTypeWrap.style.display = 'none';
            userTypeSelect.value = '';
            specWrap.style.display = 'none';
            return;
        }

        if (userTypeSelect.value === 'doctor') {
            specWrap.style.display = 'block';
        } else {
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
