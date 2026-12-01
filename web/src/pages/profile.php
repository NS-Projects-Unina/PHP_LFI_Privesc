<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }

$u   = htmlspecialchars($_SESSION['username']);
$uid = htmlspecialchars((string)($_SESSION['user_id'] ?? '—'));
// Only show the first chars of the session id, never the full value
$sid = session_id();
$sid_mask = $sid !== '' ? htmlspecialchars(substr($sid, 0, 6)) . str_repeat('·', 10) : '—';
?>
<h1>profile</h1>
<p class="muted">Details of the user authenticated in this session.</p>

<table class="kv">
  <tr><th>Username</th><td><?= $u ?></td></tr>
  <tr><th>User ID</th><td><?= $uid ?></td></tr>
  <tr><th>Role</th><td>user</td></tr>
  <tr><th>Session</th><td><?= $sid_mask ?></td></tr>
  <tr><th>Authentication</th><td>password + bcrypt hash (server-side verification)</td></tr>
</table>
