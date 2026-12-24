<?php
// send_reminders.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$currentTime = date('H:i');
$stmt = $pdo->prepare("SELECT email FROM users WHERE reminder_enabled = 1 AND TIME_FORMAT(reminder_time, '%H:%i') = ?");
$stmt->execute([$currentTime]);
$users = $stmt->fetchAll();

foreach ($users as $u) {
    $subject = "Time for your daily mood check-in";
    $body = "Hi,\n\nJust a gentle nudge to take a minute for yourself and log how you're feeling today.\n\n" . 'http://' . $_SERVER['HTTP_HOST'] . BASE_URL . "/today.php\n\nTake care.";
    $headers = "From: noreply@moodjournal.local\r\n";
    @mail($u['email'], $subject, $body, $headers);
}