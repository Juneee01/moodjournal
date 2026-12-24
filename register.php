<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $display_name = trim($_POST['display_name'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'That email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, display_name) VALUES (?, ?, ?)');
            $stmt->execute([$email, $hash, $display_name ?: null]);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['email'] = $email;
            $_SESSION['display_name'] = $display_name ?: explode('@', $email)[0];
            header('Location: ' . BASE_URL . '/today.php');
            exit;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Create your account</h1>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Email <input type="email" name="email" required></label>
  <label>Display name (optional) <input type="text" name="display_name" maxlength="100"></label>
  <label>Password (min 8 characters) <input type="password" name="password" required minlength="8"></label>
  <button type="submit">Sign up</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>