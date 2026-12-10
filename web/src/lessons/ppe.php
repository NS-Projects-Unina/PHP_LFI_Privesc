<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }
$lessonSlug = 'ppe';
?>
<h1>Personal protective equipment</h1>
<p class="muted">Workplace Safety · Lesson 2 of 2</p>
<p>Personal protective equipment (PPE) is gear a worker wears to reduce a risk that
could not be removed. Common examples are helmets, gloves, safety shoes, and eye and
hearing protection.</p>
<p>The employer provides PPE suited to each risk and explains how to use it. Employees
must wear it, look after it, and report any damage straight away.</p>
<p>Damaged or badly worn PPE does not protect you, so check it before every use.</p>
<?php require __DIR__ . '/../partials/lesson_nav.php'; ?>
