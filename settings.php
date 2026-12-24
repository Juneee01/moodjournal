<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$user_id = current_user_id();
$message = '';
$error = '';

// Handle Export (JSON or CSV)
if (isset($_GET['export'])) {
    $stmt = $pdo->prepare('SELECT mood, note, tags, created_at FROM entries WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user_id]);
    $export = $stmt->fetchAll();

    if ($_GET['export'] === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mood-journal-export.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Mood (1-5)', 'Note', 'Tags']);
        foreach ($export as $row) {
            fputcsv($out, [$row['created_at'], $row['mood'], $row['note'], $row['tags']]);
        }
        fclose($out);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="mood-journal-export.json"');
    echo json_encode($export, JSON_PRETTY_PRINT);
    exit;
}

// Fetch current user info
$stmt = $pdo->prepare('SELECT email, display_name, reminder_enabled, reminder_time, streak_freezes FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete_account') {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$user_id]);
        session_destroy();
        header('Location: ' . BASE_URL . '/register.php');
        exit;
    }

    if ($action === 'save_reminder') {
        $enabled = isset($_POST['reminder_enabled']) ? 1 : 0;
        $time = $_POST['reminder_time'] ?: '20:00:00';
        if (strlen($time) === 5) {
            $time .= ':00';
        }
        $pdo->prepare('UPDATE users SET reminder_enabled = ?, reminder_time = ? WHERE id = ?')
            ->execute([$enabled, $time, $user_id]);
        $user['reminder_enabled'] = $enabled;
        $user['reminder_time'] = $time;
        $message = 'Reminder saved.';
    }

    if ($action === 'update_profile') {
        $new_name = trim($_POST['display_name'] ?? '');
        $new_pass = $_POST['new_password'] ?? '';

        if ($new_pass !== '') {
            if (strlen($new_pass) < 8) {
                $error = 'Password must be at least 8 characters.';
            } else {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET display_name = ?, password_hash = ? WHERE id = ?')
                    ->execute([$new_name ?: null, $hash, $user_id]);
                $message = 'Profile updated.';
                $user['display_name'] = $new_name;
                $_SESSION['display_name'] = $new_name ?: explode('@', $user['email'])[0];
            }
        } else {
            $pdo->prepare('UPDATE users SET display_name = ? WHERE id = ?')
                ->execute([$new_name ?: null, $user_id]);
            $message = 'Profile updated.';
            $user['display_name'] = $new_name;
            $_SESSION['display_name'] = $new_name ?: explode('@', $user['email'])[0];
        }
    }

    if ($action === 'use_freeze') {
        if ((int)$user['streak_freezes'] > 0) {
            $pdo->prepare('UPDATE users SET streak_freezes = streak_freezes - 1 WHERE id = ?')->execute([$user_id]);
            $pdo->prepare('INSERT INTO entries (user_id, mood, note, tags) VALUES (?, 3, "Streak freeze used", "freeze")')->execute([$user_id]);
            $user['streak_freezes'] = (int)$user['streak_freezes'] - 1;
            $message = 'Streak freeze applied for today.';
        } else {
            $error = 'No streak freezes left.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Settings & Privacy</h1>

<?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

<div class="card">
  <h2>Profile</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="update_profile">
    <label>Display name
      <input type="text" name="display_name" value="<?= htmlspecialchars($user['display_name'] ?? '') ?>" maxlength="100">
    </label>
    <label>New password (leave blank to keep current)
      <input type="password" name="new_password" minlength="8">
    </label>
    <button type="submit">Update profile</button>
  </form>
</div>

<div class="card">
  <h2>Daily Reminder</h2>
  <p class="muted">Browser notification when you open the app after your reminder time.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="save_reminder">
    <label style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
      <input type="checkbox" name="reminder_enabled" <?= !empty($user['reminder_enabled']) ? 'checked' : '' ?> style="width:auto;">
      Enable daily reminder
    </label>
    <label>Reminder time
      <input type="time" name="reminder_time" value="<?= htmlspecialchars(substr($user['reminder_time'] ?? '20:00', 0, 5)) ?>">
    </label>
    <button type="submit">Save reminder</button>
  </form>
  <hr style="border:0;border-top:1px solid var(--border);margin:14px 0;">
  <button type="button" class="btn-link" onclick="requestNotifyPermission()" style="border:0;cursor:pointer;">
    🔔 Allow Notifications & Send Test
  </button>
  <p id="notify-status" class="muted" style="margin-top:8px;"></p>
</div>

<div class="card">
  <h2>Streak Freeze</h2>
  <p class="muted">You have <strong><?= (int)($user['streak_freezes'] ?? 0) ?></strong> freeze(s). Use one to keep your streak alive on a missed day.</p>
  <form method="post" onsubmit="return confirm('Use a streak freeze for today?');">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="use_freeze">
    <button type="submit" class="btn-link" style="border:0;cursor:pointer;width:auto;">Use a freeze</button>
  </form>
</div>

<div class="card">
  <h2>Export your data</h2>
  <p class="muted">Download your entries. You own your data.</p>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="<?= BASE_URL ?>/settings.php?export=json" class="btn-link">Download JSON</a>
    <a href="<?= BASE_URL ?>/settings.php?export=csv" class="btn-link">Download CSV</a>
  </div>
</div>

<div class="card">
  <h2>Delete account</h2>
  <p class="muted">This permanently deletes your account and all entries. This cannot be undone.</p>
  <form method="post" onsubmit="return confirm('Are you absolutely sure? This deletes everything.');">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="delete_account">
    <button type="submit" class="btn-danger">Delete my account & data</button>
  </form>
</div>

<script>
localStorage.setItem('mj-reminder-enabled', '<?= !empty($user['reminder_enabled']) ? '1' : '0' ?>');
localStorage.setItem('mj-reminder-time', '<?= substr($user['reminder_time'] ?? '20:00', 0, 5) ?>');

function requestNotifyPermission() {
  const status = document.getElementById('notify-status');
  if (!('Notification' in window)) {
    status.textContent = 'This browser does not support notifications.';
    return;
  }

  const sendTest = () => {
    try {
      const n = new Notification('Mood Journal', {
        body: 'Notifications are working! 🎉',
        icon: '<?= BASE_URL ?>/assets/icon.png'
      });
      n.onerror = () => {
        status.textContent = 'Notification error — check Windows Focus Assist / browser silent mode.';
      };
      status.textContent = 'Sent! Check your system notification center (or taskbar bell icon).';
      alert('Test sent! If you did not see a popup, check:\n1. Windows Focus Assist / Do Not Disturb\n2. Taskbar Notification Center (bottom-right bell)\n3. Chrome Site Settings → Notifications = Allow');
    } catch (e) {
      status.textContent = 'Error: ' + e.message;
    }
  };

  if (Notification.permission === 'granted') {
    sendTest();
  } else {
    Notification.requestPermission().then(perm => {
      if (perm === 'granted') {
        sendTest();
      } else {
        status.textContent = 'Permission denied. Click the lock/settings icon in the address bar to allow notifications.';
      }
    });
  }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>