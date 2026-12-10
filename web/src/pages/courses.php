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
    'SELECT c.id, c.title, c.summary, e.completed, e.completed_at,
            (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
       FROM enrollments e
       JOIN courses c ON c.id = e.course_id
      WHERE e.user_id = ?
      ORDER BY e.completed, c.title'
);
$stmt->execute([$uid]);
$courses = $stmt->fetchAll();

$courseTarget = (getenv('HARDENED') === '1') ? 'course' : 'pages/course.php';
?>
<h1>My courses</h1>
<p class="muted">Courses assigned to you by your administrator. Open a course to read its lessons.</p>

<?php if (!$courses): ?>
  <p class="muted">No courses assigned yet. They will appear here as soon as your administrator assigns one.</p>
<?php else: ?>
  <table class="kv">
    <?php foreach ($courses as $c): ?>
      <tr>
        <th><a href="app.php?page=<?= urlencode($courseTarget) ?>&amp;c=<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['title']) ?></a></th>
        <td>
          <p class="row-text"><?= htmlspecialchars($c['summary']) ?></p>
          <?php if ($c['completed']): ?>
            <span class="tag done">Completed<?= $c['completed_at'] ? ' ' . htmlspecialchars(date('j M Y', strtotime($c['completed_at']))) : '' ?></span>
          <?php else: ?>
            <span class="tag"><?= (int)$c['lesson_count'] ?> lessons · Not completed</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>
