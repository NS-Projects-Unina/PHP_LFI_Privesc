<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }

// Simple check to see if the DB is reachable
$db_up = false;
try {
    require __DIR__ . '/../db.php';
    $pdo->query('SELECT 1');
    $db_up = true;
} catch (Throwable $e) {
    $db_up = false;
}
$hard = (getenv('HARDENED') === '1');
?>
<h1>dashboard</h1>
<p class="muted">Status of the lab environment services.</p>

<div class="status">
  <div class="status-line">
    <span class="dot up"></span>
    <span class="svc">web — Apache + PHP 8.5</span>
    <span class="meta">up</span>
  </div>
  <div class="status-line">
    <span class="dot <?= $db_up ? 'up' : 'warn' ?>"></span>
    <span class="svc">db — MySQL</span>
    <span class="meta"><?= $db_up ? 'connected' : 'unreachable' ?></span>
  </div>
  <div class="status-line">
    <span class="dot <?= $hard ? 'up' : 'warn' ?>"></span>
    <span class="svc">app mode</span>
    <span class="meta"><?= $hard ? 'hardened' : 'vulnerable' ?></span>
  </div>
</div>

<div class="note">
  <b>Lab note.</b> In vulnerable mode the router includes files with no checks (LFI) and
  a cron script run by root is writable by www-data (privilege escalation).
  In hardened mode both flaws are closed.
</div>
