<?php
require __DIR__ . '/../db.php';

$hardened = getenv('HARDENED') === '1';

$cur = $pdo->prepare('SELECT id, course_id, position FROM lessons WHERE slug = ?');
$cur->execute([$lessonSlug ?? '']);

$here = $cur->fetch();

if ($here):
    if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? 'user') !== 'admin') {
        $rec = $pdo->prepare('INSERT IGNORE INTO lesson_views (user_id, lesson_id) VALUES (?, ?)');
        $rec->execute([(int)$_SESSION['user_id'], (int)$here['id']]);
    }

    $prev = $pdo->prepare('SELECT slug, title FROM lessons WHERE course_id = ? AND position < ? ORDER BY position DESC LIMIT 1');
    $prev->execute([$here['course_id'], $here['position']]);
    $prev = $prev->fetch();

    $next = $pdo->prepare('SELECT slug, title FROM lessons WHERE course_id = ? AND position > ? ORDER BY position ASC LIMIT 1');
    $next->execute([$here['course_id'], $here['position']]);
    $next = $next->fetch();

    $courseLink = 'app.php?page=' . urlencode($hardened ? 'course' : 'pages/course.php') . '&c=' . (int)$here['course_id'];
?>
<nav class="pager" aria-label="Lessons">
  <span>
    <?php if ($prev): ?>
      <a href="app.php?page=lessons/<?= htmlspecialchars($prev['slug']) ?>.php">Previous: <?= htmlspecialchars($prev['title']) ?></a>
    <?php else: ?>
      <a href="<?= htmlspecialchars($courseLink) ?>">Back to the course</a>
    <?php endif; ?>
  </span>
  <span>
    <?php if ($next): ?>
      <a href="app.php?page=lessons/<?= htmlspecialchars($next['slug']) ?>.php">Next: <?= htmlspecialchars($next['title']) ?></a>
    <?php else: ?>
      <a href="<?= htmlspecialchars($courseLink) ?>#complete">Last lesson · complete the course</a>
    <?php endif; ?>
  </span>
</nav>
<?php endif; ?>
