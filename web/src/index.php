<?php
session_start();

// Not logged in -> back to the login page
if (empty($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$hardened = getenv('HARDENED') === '1';

// Nav links must match the format the router expects in each mode
$nav = $hardened
    ? ['home' => 'home',            'profile' => 'profile',            'dashboard' => 'dashboard']
    : ['home' => 'pages/home.php',  'profile' => 'pages/profile.php',  'dashboard' => 'pages/dashboard.php'];

$req = $_GET['page'] ?? '';
$current = 'home';
foreach ($nav as $key => $val) { if ($req === $val) { $current = $key; break; } }

require __DIR__ . '/partials/layout_top.php';

if (!$hardened) {
    // Intentionally vulnerable: ?page= goes straight into include() (LFI)
    $page = $_GET['page'] ?? 'pages/home.php';
    include($page);
} else {
    // Fix: basename() strips any path, then only whitelisted pages are allowed
    $allowed = ['home', 'profile', 'dashboard'];

    $requested = basename($_GET['page'] ?? 'home');
    if (!in_array($requested, $allowed, true)) {
        $requested = 'home';
    }

    include(__DIR__ . '/pages/' . $requested . '.php');
}

require __DIR__ . '/partials/layout_bottom.php';
