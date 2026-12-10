<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username'])) { header('Location: login.php'); exit; }
$lessonSlug = 'personal-data';
?>
<h1>Handling personal data</h1>
<p class="muted">Privacy and GDPR · Lesson 2 of 2</p>
<p>Daily work often involves personal data: an email to a customer, a contact list, a
colleague's details. The same rules always apply: use the data only for the reason it
was collected, and do not share it with anyone who does not need it.</p>
<p>A few good habits: do not leave documents with personal data in plain sight, use
strong passwords, lock your screen when you step away, and report any possible loss of
data or unauthorised access immediately.</p>
<p>When in doubt about how to handle some data, ask your manager before acting.</p>
<?php require __DIR__ . '/../partials/lesson_nav.php'; ?>
