<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }

if (($_SESSION['role'] ?? 'user') === 'admin') {
    echo '<h1>Not available</h1><p class="muted">Administrators assign courses from Manage and do not take them.</p>';
    return;
}
require __DIR__ . '/../db.php';
require_once __DIR__ . '/../partials/csrf.php';

$uid      = (int)($_SESSION['user_id'] ?? 0);
$cid      = (int)($_GET['c'] ?? 0);
$hardened = getenv('HARDENED') === '1';

$stmt = $pdo->prepare(
    'SELECT c.id, c.title, c.summary, e.completed, e.completed_at
       FROM enrollments e
       JOIN courses c ON c.id = e.course_id
      WHERE e.user_id = ? AND c.id = ?'
);
$stmt->execute([$uid, $cid]);
$course = $stmt->fetch();

$coursesLink = 'app.php?page=' . urlencode($hardened ? 'courses' : 'pages/courses.php');

if (!$course) {
    echo '<h1>Course not available</h1>';
    echo '<p class="muted">This course is not assigned to you. <a href="' . htmlspecialchars($coursesLink) . '">Back to my courses</a></p>';
    return;
}

$ls = $pdo->prepare('SELECT id, slug, title FROM lessons WHERE course_id = ? ORDER BY position');
$ls->execute([(int)$course['id']]);
$lessons = $ls->fetchAll();

$vq = $pdo->prepare(
    'SELECT v.lesson_id
       FROM lesson_views v
       JOIN lessons l ON l.id = v.lesson_id
      WHERE v.user_id = ? AND l.course_id = ?'
);
$vq->execute([$uid, (int)$course['id']]);
$viewedIds = array_map('intval', $vq->fetchAll(PDO::FETCH_COLUMN));
$total     = count($lessons);
$seen      = count($viewedIds);
$allViewed = $total > 0 && $seen >= $total;

$certLink = 'app.php?page=' . urlencode($hardened ? 'certificates' : 'pages/certificates.php');
?>
<a class="back" href="<?= htmlspecialchars($coursesLink) ?>">Back to my courses</a>
<h1><?= htmlspecialchars($course['title']) ?></h1>
<p class="muted"><?= htmlspecialchars($course['summary']) ?></p>

<?php if (!$lessons): ?>
  <p class="muted">This course has no lessons yet.</p>
<?php else: ?>
  <table class="kv">
    <?php foreach ($lessons as $i => $l): ?>
      <tr>
        <th>Lesson <?= $i + 1 ?></th>
        <td>
          <a href="app.php?page=lessons/<?= htmlspecialchars($l['slug']) ?>.php"><?= htmlspecialchars($l['title']) ?></a>
          <?php if (in_array((int)$l['id'], $viewedIds, true)): ?><span class="tag done">Read</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<section class="actions" id="complete">
  <?php if ($course['completed']): ?>
    <p class="ok">Completed on <?= htmlspecialchars(date('j M Y', strtotime($course['completed_at'] ?? 'now'))) ?>.</p>
    <a href="<?= htmlspecialchars($certLink) ?>">View your certificate</a>
  <?php elseif (!$allViewed): ?>
    <p class="muted">Read every lesson to complete the course (<?= $seen ?> of <?= $total ?> read).</p>
  <?php else: ?>
    <p class="muted">You have read every lesson. Mark the course as complete to get your certificate.</p>
    <form method="post" action="complete.php">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
      <button class="btn btn-inline" type="submit">Complete course</button>
    </form>
  <?php endif; ?>
</section>
