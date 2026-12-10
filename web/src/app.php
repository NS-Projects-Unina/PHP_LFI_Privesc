<?php
session_start();

if (empty($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$hardened = getenv('HARDENED') === '1';
$role     = $_SESSION['role'] ?? 'user';
$isAdmin  = ($role === 'admin');

$nav = $hardened
    ? ['courses' => 'courses',           'certificates' => 'certificates',           'profile' => 'profile',           'dashboard' => 'dashboard']
    : ['courses' => 'pages/courses.php', 'certificates' => 'pages/certificates.php', 'profile' => 'pages/profile.php', 'dashboard' => 'pages/dashboard.php'];
$labels = ['courses' => 'My courses', 'certificates' => 'Certificates', 'profile' => 'Profile', 'dashboard' => 'Manage'];

$employeeOnly = ['courses', 'course', 'certificates'];
if ($isAdmin) {
    unset($nav['courses'], $nav['certificates'], $labels['courses'], $labels['certificates']);
} else {
    unset($nav['dashboard'], $labels['dashboard']);
}
$home = $isAdmin ? 'dashboard' : 'courses';

$req = $_GET['page'] ?? '';
if ($isAdmin) {
    $name = preg_replace('/\.php$/', '', basename($req));
    if ($req === '' || in_array($name, $employeeOnly, true) || str_starts_with($req, 'lessons/') || is_file(__DIR__ . '/lessons/' . $name . '.php')) {
        header('Location: app.php?page=' . urlencode($nav['dashboard']));
        exit;
    }
}

$current = $home;
foreach ($nav as $key => $val) { if ($req === $val) { $current = $key; break; } }

require __DIR__ . '/partials/layout_top.php';

if (!$hardened) {
    $page = $_GET['page'] ?? $nav[$home];
    include($page);
} else {
    $requested = basename($_GET['page'] ?? $home);
    $requested = preg_replace('/\.php$/', '', $requested);

    $appPages   = ['courses', 'course', 'certificates', 'profile', 'dashboard'];
    $lessonFile = __DIR__ . '/lessons/' . $requested . '.php';

    if (in_array($requested, $appPages, true)) {
        include(__DIR__ . '/pages/' . $requested . '.php');
    } elseif (is_file($lessonFile)) {
        include($lessonFile);
    } else {
        include(__DIR__ . '/pages/' . $home . '.php');
    }
}

require __DIR__ . '/partials/layout_bottom.php';
