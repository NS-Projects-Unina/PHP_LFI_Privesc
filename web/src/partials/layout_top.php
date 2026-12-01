<?php
$user = $_SESSION['username'] ?? '';

$items = ['home' => 'home', 'profile' => 'profile', 'dashboard' => 'dashboard'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars(ucfirst($current ?? 'home')) ?> · unina-php-lfi-privesc-lab</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header class="app-header">
    <span class="brand">unina-php-lfi-privesc-lab</span>
    <span class="spacer"></span>
    <span class="user-chip">user: <b><?= htmlspecialchars($user) ?></b></span>
    <a class="logout" href="logout.php">Log out</a>
  </header>

  <nav class="app-nav" aria-label="Sections">
    <?php foreach ($items as $key => $label): ?>
      <a href="index.php?page=<?= urlencode($nav[$key]) ?>"
         <?= ($current === $key) ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($label) ?></a>
    <?php endforeach; ?>
  </nav>

  <main>
