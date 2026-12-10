<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }

$isAdmin  = ($_SESSION['role'] ?? 'user') === 'admin';
$hardened = getenv('HARDENED') === '1';

$otherId = $isAdmin ? (int)($_GET['user'] ?? 0) : 0;
if ($otherId === (int)($_SESSION['user_id'] ?? 0)) $otherId = 0;

if ($otherId) {
    require __DIR__ . '/../db.php';
    $stmt = $pdo->prepare(
        'SELECT u.id, u.username, u.role,
                (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id) AS assigned,
                (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id AND e.completed = 1) AS completed
           FROM users u
          WHERE u.id = ?'
    );
    $stmt->execute([$otherId]);
    $other = $stmt->fetch();

    $manageLink = 'app.php?page=' . urlencode($hardened ? 'dashboard' : 'pages/dashboard.php');
?>
<a class="back" href="<?= htmlspecialchars($manageLink) ?>">Back to Manage</a>
<?php if (!$other): ?>
  <h1>User not found</h1>
  <p class="muted">There is no user with this ID.</p>
<?php else: ?>
  <h1><?= htmlspecialchars($other['username']) ?></h1>
  <p class="muted">Employee account and training progress.</p>

  <table class="kv">
    <tr><th>Username</th><td><?= htmlspecialchars($other['username']) ?></td></tr>
    <tr><th>User ID</th><td><?= (int)$other['id'] ?></td></tr>
    <tr><th>Role</th><td><?= $other['role'] === 'admin' ? 'Administrator' : 'Employee' ?></td></tr>
    <tr><th>Assigned courses</th><td><?= (int)$other['assigned'] ?></td></tr>
    <tr><th>Completed courses</th><td><?= (int)$other['completed'] ?></td></tr>
  </table>
<?php endif; ?>
<?php
    return;
}

$u   = htmlspecialchars($_SESSION['username']);
$uid = htmlspecialchars((string)($_SESSION['user_id'] ?? '—'));
$sid = session_id();
$sid_mask = $sid !== '' ? htmlspecialchars(substr($sid, 0, 6)) . str_repeat('·', 10) : '—';
?>
<h1>Profile</h1>
<p class="muted">Your account details for this session.</p>

<table class="kv">
  <tr><th>Username</th><td><?= $u ?></td></tr>
  <tr><th>User ID</th><td><?= $uid ?></td></tr>
  <tr><th>Role</th><td><?= $isAdmin ? 'Administrator' : 'Employee' ?></td></tr>
  <tr><th>Session</th><td><?= $sid_mask ?></td></tr>
  <tr><th>Authentication</th><td>password + bcrypt hash (server-side verification)</td></tr>
</table>
