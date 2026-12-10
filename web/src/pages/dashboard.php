<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }
require __DIR__ . '/../db.php';
require_once __DIR__ . '/../partials/csrf.php';

if (($_SESSION['role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    echo '<h1>Access denied</h1><p class="muted">This page is for administrators only.</p>';
    return;
}

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $u      = (int)($_POST['user_id']   ?? 0);
    $c      = (int)($_POST['course_id'] ?? 0);
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $err = 'Your session expired. Reload the page and try again.';
    } elseif ($u && $c && $action === 'assign') {
        $pdo->prepare('INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?, ?)')->execute([$u, $c]);
        $msg = 'Course assigned.';
    } elseif ($u && $c && $action === 'remove') {
        $pdo->prepare('DELETE FROM enrollments WHERE user_id = ? AND course_id = ?')->execute([$u, $c]);
        $msg = 'Course removed.';
    }
}

$users      = $pdo->query("SELECT id, username FROM users WHERE role <> 'admin' ORDER BY username")->fetchAll();
$allCourses = $pdo->query('SELECT id, title FROM courses ORDER BY title')->fetchAll();

$state = [];
foreach ($pdo->query('SELECT user_id, course_id, completed FROM enrollments')->fetchAll() as $e) {
    $state[(int)$e['user_id']][(int)$e['course_id']] = (int)$e['completed'];
}

$self  = 'app.php?page=' . ((getenv('HARDENED') === '1') ? 'dashboard' : 'pages/dashboard.php');
$profileBase = 'app.php?page=' . ((getenv('HARDENED') === '1') ? 'profile' : urlencode('pages/profile.php'));
$token = csrf_token();
?>
<h1>Manage courses</h1>
<p class="muted">Assign courses to employees. Each employee only sees the courses assigned to them.</p>

<?php if ($msg !== ''): ?><p class="ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="error"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<table class="kv">
  <?php foreach ($users as $usr): ?>
    <?php $mine = $state[(int)$usr['id']] ?? []; ?>
    <tr>
      <th><a href="<?= htmlspecialchars($profileBase . '&user=' . (int)$usr['id']) ?>"><?= htmlspecialchars($usr['username']) ?></a></th>
      <td>
        <?php foreach ($allCourses as $co): ?>
          <?php $cid = (int)$co['id']; $has = array_key_exists($cid, $mine); ?>
          <div class="assign-row">
            <span class="name"><?= htmlspecialchars($co['title']) ?></span>
            <?php if (!$has): ?>
              <span class="tag">Not assigned</span>
            <?php elseif ($mine[$cid]): ?>
              <span class="tag done">Completed</span>
            <?php else: ?>
              <span class="tag">Assigned</span>
            <?php endif; ?>
            <form method="post" action="<?= htmlspecialchars($self) ?>">
              <input type="hidden" name="csrf"      value="<?= htmlspecialchars($token) ?>">
              <input type="hidden" name="user_id"   value="<?= (int)$usr['id'] ?>">
              <input type="hidden" name="course_id" value="<?= $cid ?>">
              <input type="hidden" name="action"    value="<?= $has ? 'remove' : 'assign' ?>">
              <button class="btn btn-inline<?= $has ? ' btn-ghost' : '' ?>" type="submit"><?= $has ? 'Remove' : 'Assign' ?></button>
            </form>
          </div>
        <?php endforeach; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
