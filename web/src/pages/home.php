<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }
$u = htmlspecialchars($_SESSION['username']);
?>
<h1>home</h1>
<p>Signed in as <b><?= $u ?></b>. Session active.</p>
<p class="muted">This is the restricted area of the sample app. Use the navigation above
to switch between sections. The app is a training target: it holds no real data.</p>

<div class="note">
  <b>Lab note.</b> Intentionally vulnerable environment, running locally only on an internal
  Docker network. Do not expose it on a LAN or the Internet.
</div>
