<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$user_id = current_user_id();
$mood_labels = [1 => 'Low', 2 => 'Meh', 3 => 'Okay', 4 => 'Good', 5 => 'Great'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM entries WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $user_id]);
    header('Location: ' . BASE_URL . '/history.php');
    exit;
}

$filter_mood = isset($_GET['mood']) ? (int)$_GET['mood'] : 0;
$filter_tag  = trim($_GET['tag'] ?? '');
$search      = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM entries WHERE user_id = ?';
$params = [$user_id];

if ($filter_mood >= 1 && $filter_mood <= 5) {
    $sql .= ' AND mood = ?';
    $params[] = $filter_mood;
}
if ($filter_tag !== '') {
    $sql .= ' AND tags LIKE ?';
    $params[] = '%' . $filter_tag . '%';
}
if ($search !== '') {
    $sql .= ' AND (note LIKE ? OR tags LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$sql .= ' ORDER BY created_at DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entries = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<h1>Your entries</h1>

<form method="get" class="card filter-bar">
  <div class="filter-row">
    <select name="mood">
      <option value="0">All moods</option>
      <?php foreach ($mood_labels as $v => $l): ?>
        <option value="<?= $v ?>" <?= $filter_mood === $v ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="tag" placeholder="Tag..." value="<?= htmlspecialchars($filter_tag) ?>">
    <input type="text" name="q" placeholder="Search notes..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Filter</button>
  </div>
</form>

<?php if (!$entries): ?>
  <p>No entries found. <a href="<?= BASE_URL ?>/today.php">Log a mood</a> or clear filters.</p>
<?php endif; ?>

<ul class="entry-list">
  <?php foreach ($entries as $e): ?>
    <li class="card entry m<?= (int)$e['mood'] ?>">
      <div class="entry-header">
        <strong><?= $mood_labels[$e['mood']] ?></strong>
        <span class="muted"><?= htmlspecialchars($e['created_at']) ?></span>
      </div>
      <?php if ($e['note']): ?><p><?= nl2br(htmlspecialchars($e['note'])) ?></p><?php endif; ?>
      <?php if ($e['tags']): ?>
        <p class="tags">
          <?php foreach (array_filter(array_map('trim', explode(',', $e['tags']))) as $t): ?>
            <span class="tag-pill"><?= htmlspecialchars($t) ?></span>
          <?php endforeach; ?>
        </p>
      <?php endif; ?>
      <form method="post" onsubmit="return confirm('Delete this entry?');">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $e['id'] ?>">
        <button type="submit" class="link-button">Delete</button>
      </form>
    </li>
  <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/includes/footer.php'; ?>