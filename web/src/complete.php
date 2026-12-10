<?php
session_start();

if (empty($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/db.php';
require_once __DIR__ . '/partials/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check($_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit('Invalid request. Go back, reload the page and try again.');
}

$uid = (int)($_SESSION['user_id'] ?? 0);
$cid = (int)($_POST['course_id'] ?? 0);

$hardened = getenv('HARDENED') === '1';

$chk = $pdo->prepare(
    'SELECT (SELECT COUNT(*) FROM lessons WHERE course_id = ?) AS total,
            (SELECT COUNT(*) FROM lesson_views v JOIN lessons l ON l.id = v.lesson_id
              WHERE v.user_id = ? AND l.course_id = ?) AS seen'
);
$chk->execute([$cid, $uid, $cid]);
$p = $chk->fetch();

if ((int)$p['total'] === 0 || (int)$p['seen'] < (int)$p['total']) {
    $courseTarget = $hardened ? 'course' : 'pages/course.php';
    header('Location: app.php?page=' . urlencode($courseTarget) . '&c=' . $cid);
    exit;
}

$stmt = $pdo->prepare(
    'UPDATE enrollments SET completed = 1, completed_at = NOW()
      WHERE user_id = ? AND course_id = ? AND completed = 0'
);
$stmt->execute([$uid, $cid]);

$target = $hardened ? 'certificates' : 'pages/certificates.php';

header('Location: app.php?page=' . urlencode($target) . '&course=' . $cid);
exit;
