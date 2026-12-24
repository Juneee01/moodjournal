<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $pdo->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)')
            ->execute([$email, $token, $expires]);
        $link = 'http://' . $_SERVER['HTTP_HOST'] . BASE_URL . '/reset_password.php?token=' . $token;
        // Locally, just show the link (no mail server)
        $message = 'Reset link (normally emailed): <a href="' . htmlspecialchars($link) . '">' . htmlspecialchars($link) . '</a>';
    } else {
        $message = 'If that email exists, a reset link was created.';
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Forgot password</h1>
<?php if ($message): ?><p class="success"><?= $message ?></p><?php endif; ?>
<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Email <input type="email" name="email" required></label>
  <button type="submit">Send reset link</button>
</form>
<p class="muted"><a href="<?= BASE_URL ?>/login.php">Back to login</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>