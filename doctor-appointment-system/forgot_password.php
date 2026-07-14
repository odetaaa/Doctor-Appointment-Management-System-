<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Forgot Password</title>
</head>
<body>

<h2>Forgot Password</h2>

<?php if (!empty($_SESSION['error'])): ?>
  <p style="color:red;"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></p>
<?php endif; ?>

<?php if (!empty($_SESSION['success'])): ?>
  <p style="color:green;"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></p>
<?php endif; ?>

<form method="POST" action="forgot_password_process.php">
  <label>Email:</label>
  <input type="email" name="email" required>
  <button type="submit" name="send_reset">Send reset link</button>
</form>

<p><a href="login.php">Back to login</a></p>

</body>
</html>
