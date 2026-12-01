<?php
session_start();
require __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Prepared statement + password_verify against the bcrypt hash
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true); // prevent session fixation
        $_SESSION['user_id']  = $row['id'];
        $_SESSION['username'] = $row['username'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid credentials.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in · unina-php-lfi-privesc-lab</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <main class="login-wrap">
    <form class="login-card" method="post" action="login.php">
      <span class="brand">unina-php-lfi-privesc-lab</span>
      <p class="sub">Restricted area · sign-in required</p>

      <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" autocomplete="username"
               autofocus required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password"
               autocomplete="current-password" required>
      </div>
      <button class="btn" type="submit">Sign in</button>
    </form>
  </main>
</body>
</html>
