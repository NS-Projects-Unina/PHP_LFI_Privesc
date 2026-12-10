<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }

if (($_SESSION['role'] ?? 'user') === 'admin') {
    echo '<h1>Not available</h1><p class="muted">Administrators assign courses from Manage and do not take them.</p>';
    return;
}
require __DIR__ . '/../db.php';

$uid = (int)($_SESSION['user_id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT c.id, c.code, c.title, e.completed_at
       FROM enrollments e
       JOIN courses c ON c.id = e.course_id
      WHERE e.user_id = ? AND e.completed = 1
      ORDER BY e.completed_at DESC, c.title'
);
$stmt->execute([$uid]);
$certs = $stmt->fetchAll();

$justDone = (int)($_GET['course'] ?? 0);
$hardened = getenv('HARDENED') === '1';
$coursesLink = 'app.php?page=' . urlencode($hardened ? 'courses' : 'pages/courses.php');
$name = $_SESSION['username'];
?>
<h1>Certificates</h1>

<?php if (!$certs): ?>
  <p class="muted">No certificates yet. Complete one of <a href="<?= htmlspecialchars($coursesLink) ?>">your courses</a> to earn one.</p>
<?php else: ?>
  <?php if ($justDone && in_array($justDone, array_map('intval', array_column($certs, 'id')), true)): ?>
    <p class="ok">Course completed. Your certificate is ready.</p>
  <?php endif; ?>

  <?php foreach ($certs as $cert): ?>
    <?php $date = $cert['completed_at'] ? strtotime($cert['completed_at']) : time(); ?>
    <article class="cert<?= ((int)$cert['id'] === $justDone) ? ' new' : '' ?>">
      <h2>Certificate of completion</h2>
      <dl>
        <dt>Awarded to</dt><dd><?= htmlspecialchars($name) ?></dd>
        <dt>Course</dt><dd><?= htmlspecialchars($cert['title']) ?></dd>
        <dt>Completed on</dt><dd><?= htmlspecialchars(date('j M Y', $date)) ?></dd>
        <dt>Certificate ID</dt><dd><?= htmlspecialchars(sprintf('%s-%s-%04d', $cert['code'], date('Y', $date), (int)$uid)) ?></dd>
      </dl>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
