<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }
$lessonSlug = 'gdpr-basics';
?>
<h1>GDPR principles</h1>
<p class="muted">Privacy and GDPR · Lesson 1 of 2</p>
<p>The GDPR is the European regulation that protects people's personal data. Personal
data is any information that identifies a person: a name, an email address, a phone
number, and less obvious items such as an online identifier.</p>
<p>Its core principles: process data only for clear, lawful purposes; collect no more
than you need; keep it accurate; and keep it only as long as necessary. Whoever handles
the data must also protect it with suitable measures.</p>
<p>The next lesson shows how these principles apply to everyday work.</p>
<?php require __DIR__ . '/../partials/lesson_nav.php'; ?>
