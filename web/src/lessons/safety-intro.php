<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }
$lessonSlug = 'safety-intro';
?>
<h1>Introduction to workplace safety</h1>
<p class="muted">Workplace Safety · Lesson 1 of 2</p>
<p>Workplace safety covers every measure that protects people's health while they work.
Every employee is expected to know the risks of their own area and to follow the
procedures in place.</p>
<p>The basics come down to three steps: spot the hazards, assess the risks, and put
prevention measures in place. Prevention always comes before protection: first try to
remove the risk at its source, and only then rely on protective equipment.</p>
<p>The next lesson covers personal protective equipment and how to use it correctly.</p>
<?php require __DIR__ . '/../partials/lesson_nav.php'; ?>
