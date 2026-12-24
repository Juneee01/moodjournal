<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $new = $_POST['password'] ?? '';
    if (strlen($new) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT email, expires_at FROM password_resets WHERE token = ?');
        $stmt->execute([$token]);
        $reset = $stmt->fetch();
        if ($reset && strtotime($reset['expires_at']) > time()) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ?')->execute([$hash, $reset['email']]);
            $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$reset['email']]);
            $done = true;
        } else {
            $error = 'Invalid or expired token.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Reset password</h1>
<?php if ($done): ?>
  <p class="success">Password changed. <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
<?php else: ?>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
    <label>New password <input type="password" name="password" required minlength="8"></label>
    <button type="submit">Reset password</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>