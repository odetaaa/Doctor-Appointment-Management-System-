<?php
session_start();
$token = trim($_GET['token'] ?? '');
$email = trim($_GET['email'] ?? '');

if ($token === '' || $email === '') {
  die("Invalid reset link.");
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Reset Password</title>
</head>
<body>

<h2>Reset Password</h2>

<?php if (!empty($_SESSION['error'])): ?>
  <p style="color:red;"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></p>
<?php endif; ?>

<form method="POST" action="reset_password_process.php">
  <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
  <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">

  <label>New Password:</label>
  <input type="password" name="password" required minlength="6"><br><br>

  <label>Confirm Password:</label>
  <input type="password" name="password2" required minlength="6"><br><br>

  <button type="submit" name="reset">Reset</button>
</form>

</body>
</html>
