<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/prompts.php';
require_login();

$user_id = current_user_id();
$message = '';
$moods = [1 => 'Low', 2 => 'Meh', 3 => 'Okay', 4 => 'Good', 5 => 'Great'];
$quick_tags = ['work', 'sleep', 'family', 'friends', 'health', 'exercise', 'alone'];

$stmt = $pdo->prepare("SELECT * FROM entries WHERE user_id = ? AND DATE(created_at) = CURDATE() ORDER BY id DESC LIMIT 1");
$stmt->execute([$user_id]);
$today_entry = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $mood = (int)($_POST['mood'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    $tags = trim($_POST['tags'] ?? '');

    if ($mood < 1 || $mood > 5) {
        $message = 'Please pick a mood.';
    } else {
        if ($today_entry) {
            $stmt = $pdo->prepare('UPDATE entries SET mood = ?, note = ?, tags = ? WHERE id = ? AND user_id = ?');
            $stmt->execute([$mood, $note ?: null, $tags ?: null, $today_entry['id'], $user_id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO entries (user_id, mood, note, tags) VALUES (?, ?, ?, ?)');
            $stmt->execute([$user_id, $mood, $note ?: null, $tags ?: null]);
        }
        header('Location: ' . BASE_URL . '/history.php');
        exit;
    }
}

$prompt = get_random_prompt();
require __DIR__ . '/includes/header.php';
?>
<h1>How are you feeling right now, <?= htmlspecialchars(current_user_name()) ?>?</h1>
<?php if ($today_entry): ?><p class="muted">You already logged today. Saving will update today's entry.</p><?php endif; ?>
<?php if ($message): ?><p class="error"><?= htmlspecialchars($message) ?></p><?php endif; ?>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <fieldset class="mood-picker">
    <legend>Pick a mood</legend>
    <?php foreach ($moods as $value => $label): ?>
      <label class="mood-option m<?= $value ?>">
        <input type="radio" name="mood" value="<?= $value ?>" required
          <?= ($today_entry && (int)$today_entry['mood'] === $value) ? 'checked' : '' ?>>
        <span><?= $label ?></span>
      </label>
    <?php endforeach; ?>
  </fieldset>

  <label>Note (optional)
    <textarea name="note" rows="3" placeholder="<?= htmlspecialchars($prompt) ?>"><?= htmlspecialchars($today_entry['note'] ?? '') ?></textarea>
  </label>

  <label>Tags (optional, tap to add)
    <input type="text" name="tags" id="tags-input" placeholder="work, sleep, family" value="<?= htmlspecialchars($today_entry['tags'] ?? '') ?>">
  </label>
  <div class="tag-chips">
    <?php foreach ($quick_tags as $tag): ?>
      <button type="button" class="tag-chip" onclick="addTag('<?= $tag ?>')">+ <?= $tag ?></button>
    <?php endforeach; ?>
  </div>

  <button type="submit"><?= $today_entry ? "Update today's entry" : 'Save entry' ?></button>
</form>

<script>
function addTag(tag) {
  const input = document.getElementById('tags-input');
  let current = input.value.split(',').map(t => t.trim()).filter(Boolean);
  if (!current.includes(tag)) { current.push(tag); input.value = current.join(', '); }
}
localStorage.setItem('mj-logged-today', '<?= $today_entry ? '1' : '0' ?>');
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>