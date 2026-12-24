<?php require_once __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#3b7a57">
  <title>Mood Journal</title>
  <link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
  <script>
    const saved = localStorage.getItem('mj-theme');
    if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  </script>
</head>
<body>
<header class="site-header">
  <a href="<?= BASE_URL ?>/index.php" class="logo">Mood Journal</a>
  <nav>
    <?php if (is_logged_in()): ?>
      <a href="<?= BASE_URL ?>/today.php">Today</a>
      <a href="<?= BASE_URL ?>/history.php">History</a>
      <a href="<?= BASE_URL ?>/calendar.php">Calendar</a>
      <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a>
      <a href="<?= BASE_URL ?>/breathe.php">Breathe</a>
      <a href="<?= BASE_URL ?>/settings.php">Settings</a>
      <a href="<?= BASE_URL ?>/logout.php">Log out</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login.php">Log in</a>
      <a href="<?= BASE_URL ?>/register.php">Sign up</a>
    <?php endif; ?>
    <button type="button" class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle dark mode" title="Toggle dark mode">🌓</button>
  </nav>
</header>
<main class="container">
<?php if (is_logged_in()): ?>
  <div class="welcome-bar">
    <span>Welcome back, <strong><?= htmlspecialchars(current_user_name()) ?></strong> 👋</span>
  </div>
<?php endif; ?>