<?php
$courses = [];
try {
    require __DIR__ . '/db.php';
    $stmt = $pdo->prepare(
        'SELECT c.title, c.summary,
                (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
           FROM courses c
          ORDER BY c.title'
    );
    $stmt->execute();
    $courses = $stmt->fetchAll();
} catch (Throwable $e) {
    $courses = [];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>unina-php-lfi-privesc-lab · Employee training</title>
  <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body>
  <header class="app-header">
    <span class="brand">unina-php-lfi-privesc-lab</span>
    <span class="spacer"></span>
    <a class="logout" href="login.php">Sign in</a>
  </header>

  <main class="landing">
    <section class="landing-hero">
      <div class="landing-intro">
        <h1>Employee training portal</h1>
        <p class="lead">Short, text-only courses on workplace safety and data protection.
        Your administrator assigns them, you read the lessons at your own pace, and you get
        a certificate when you finish.</p>
      </div>

      <div class="login-card">
        <span class="brand">unina-php-lfi-privesc-lab</span>
        <p class="sub">Restricted area · company account required</p>
        <p class="muted">Sign in to see your assigned courses and your certificates.</p>
        <a class="btn btn-link" href="login.php">Sign in</a>
      </div>
    </section>

    <section class="landing-section" aria-labelledby="how">
      <h2 id="how">How it works</h2>
      <ol class="steps">
        <li>
          <b>Your administrator assigns your courses.</b>
          <span class="muted">You only see the courses meant for your role.</span>
        </li>
        <li>
          <b>Read the lessons.</b>
          <span class="muted">Short text lessons, in order, whenever you have a few minutes.</span>
        </li>
        <li>
          <b>Complete the course.</b>
          <span class="muted">Mark it as complete and your certificate is ready straight away.</span>
        </li>
      </ol>
    </section>

    <section class="landing-section" aria-labelledby="offered">
      <h2 id="offered">Courses offered</h2>
      <?php if (!$courses): ?>
        <p class="muted">The course list is not available right now. Sign in to see your assigned courses.</p>
      <?php else: ?>
        <table class="kv">
          <?php foreach ($courses as $c): ?>
            <tr>
              <th><?= htmlspecialchars($c['title']) ?></th>
              <td>
                <p class="row-text"><?= htmlspecialchars($c['summary']) ?></p>
                <span class="tag"><?= (int)$c['lesson_count'] ?> lessons</span>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </section>

    <aside class="help" aria-labelledby="help">
      <h2 id="help">Can't sign in?</h2>
      <p>Contact the IT helpdesk at
        <a href="mailto:info@unina-php-lfi-privesec.lab">info@unina-php-lfi-privesec.lab</a>.</p>
      <p class="muted">IT will never ask for your password. Do not share it with anyone.</p>
    </aside>
  </main>

  <footer class="app-footer">
    <span>unina-php-lfi-privesc-lab · Network Security lab</span>
    <span class="cursor">_</span>
  </footer>
</body>
</html>
