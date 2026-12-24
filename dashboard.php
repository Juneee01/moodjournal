<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$user_id = current_user_id();

$stmt = $pdo->prepare("SELECT DATE(created_at) AS day, ROUND(AVG(mood), 2) AS avg_mood
                       FROM entries
                       WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                       GROUP BY DATE(created_at)
                       ORDER BY day ASC");
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT COUNT(*) AS total, ROUND(AVG(mood), 2) AS overall_avg FROM entries WHERE user_id = ?');
$stmt->execute([$user_id]);
$stats = $stmt->fetch();
$total = (int)$stats['total'];
$overall_avg = $stats['overall_avg'] ?? '—';

// Streak
$stmt = $pdo->prepare("SELECT DISTINCT DATE(created_at) AS day FROM entries WHERE user_id = ? ORDER BY day DESC LIMIT 30");
$stmt->execute([$user_id]);
$days = array_column($stmt->fetchAll(), 'day');
$streak = 0;
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
if (!empty($days) && ($days[0] === $today || $days[0] === $yesterday)) {
    $check = $days[0];
    foreach ($days as $d) {
        if ($d === $check) { $streak++; $check = date('Y-m-d', strtotime($check . ' -1 day')); }
        elseif ($d < $check) break;
    }
}

// Weekly trend
$stmt = $pdo->prepare("SELECT ROUND(AVG(mood), 2) AS avg7 FROM entries WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$stmt->execute([$user_id]);
$avg7 = $stmt->fetch()['avg7'] ?? '—';

$stmt = $pdo->prepare("SELECT ROUND(AVG(mood), 2) AS avg7prev FROM entries WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND created_at < DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$stmt->execute([$user_id]);
$avg7prev = $stmt->fetch()['avg7prev'] ?? '—';

$trend = '—';
if ($avg7 !== '—' && $avg7prev !== '—') {
    $diff = $avg7 - $avg7prev;
    if ($diff > 0.2) $trend = '▲ Up';
    elseif ($diff < -0.2) $trend = '▼ Down';
    else $trend = '→ Steady';
}

// Best day & Top tag
$stmt = $pdo->prepare("SELECT DAYNAME(created_at) AS dow, ROUND(AVG(mood), 2) AS avg_m FROM entries WHERE user_id = ? GROUP BY DAYNAME(created_at) ORDER BY avg_m DESC LIMIT 1");
$stmt->execute([$user_id]);
$best_day = $stmt->fetch();

$stmt = $pdo->prepare("SELECT tags FROM entries WHERE user_id = ? AND tags IS NOT NULL AND tags != ''");
$stmt->execute([$user_id]);
$tag_counts = [];
foreach ($stmt->fetchAll() as $row) {
    foreach (array_filter(array_map('trim', explode(',', $row['tags']))) as $t) {
        $tag_counts[$t] = ($tag_counts[$t] ?? 0) + 1;
    }
}
arsort($tag_counts);
$top_tag = array_key_first($tag_counts) ?? '—';
$top_tag_count = $tag_counts[$top_tag] ?? 0;

// Mood distribution
$stmt = $pdo->prepare("SELECT mood, COUNT(*) AS cnt FROM entries WHERE user_id = ? GROUP BY mood ORDER BY mood ASC");
$stmt->execute([$user_id]);
$moodDist = $stmt->fetchAll();
$moodLabels = [1=>'Low',2=>'Meh',3=>'Okay',4=>'Good',5=>'Great'];

// Weekly reflection summary
$stmt = $pdo->prepare("SELECT mood, tags FROM entries WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$stmt->execute([$user_id]);
$weekEntries = $stmt->fetchAll();
$weekCount = count($weekEntries);
$weekMoodCounts = [];
foreach ($weekEntries as $we) $weekMoodCounts[$we['mood']] = ($weekMoodCounts[$we['mood']] ?? 0) + 1;
arsort($weekMoodCounts);
$weekTopMood = $weekMoodCounts ? $moodLabels[array_key_first($weekMoodCounts)] : '—';

// Yearly overview (12 months)
$year = (int)date('Y');
$stmt = $pdo->prepare("SELECT MONTH(created_at) AS m, COUNT(*) AS cnt FROM entries WHERE user_id = ? AND YEAR(created_at) = ? GROUP BY MONTH(created_at)");
$stmt->execute([$user_id, $year]);
$monthCounts = [];
foreach ($stmt->fetchAll() as $r) $monthCounts[(int)$r['m']] = (int)$r['cnt'];
$monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$maxMonth = max(1, ...array_values($monthCounts ?: [1]));

// On This Day memory
$stmt = $pdo->prepare("SELECT note, mood, created_at FROM entries WHERE user_id = ? AND MONTH(created_at) = MONTH(CURDATE()) AND DAY(created_at) = DAY(CURDATE()) AND YEAR(created_at) < YEAR(CURDATE()) ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$onThisDay = $stmt->fetch();

// Random memory
$stmt = $pdo->prepare("SELECT note, created_at FROM entries WHERE user_id = ? AND note IS NOT NULL AND note != '' ORDER BY RAND() LIMIT 1");
$stmt->execute([$user_id]);
$randomMemory = $stmt->fetch();

require __DIR__ . '/includes/header.php';
?>
<h1>Dashboard</h1>

<div class="stats stats-4">
  <div class="card"><strong><?= $total ?></strong><span>entries</span></div>
  <div class="card"><strong><?= $streak ?></strong><span>streak</span></div>
  <div class="card"><strong><?= $overall_avg ?></strong><span>avg mood</span></div>
  <div class="card"><strong><?= $trend ?></strong><span>vs last week</span></div>
</div>

<div class="card">
  <h2>Mood trend (30 days)</h2>
  <div class="chart-wrap"><canvas id="moodChart"></canvas></div>
</div>

<div class="dash-two-col">
  <div class="card">
    <h2>Quick Insights</h2>
    <div class="mini-insights">
      <div class="mini-insight"><strong><?= htmlspecialchars($best_day['dow'] ?? '—') ?></strong><span>Best day</span></div>
      <div class="mini-insight"><strong><?= htmlspecialchars($top_tag) ?></strong><span>Top tag (<?= $top_tag_count ?>×)</span></div>
      <div class="mini-insight"><strong><?= $avg7 ?></strong><span>Last 7 days</span></div>
    </div>
  </div>

  <div class="card">
    <h2>Mood split</h2>
    <?php if (!$moodDist): ?><p class="muted">No data yet.</p><?php endif; ?>
    <div class="mood-bars">
      <?php foreach ($moodDist as $md): ?>
        <div class="mood-bar-row">
          <span class="mood-bar-label"><?= $moodLabels[$md['mood']] ?></span>
          <div class="mood-bar-track"><div class="mood-bar-fill" style="width:<?= round($md['cnt'] / max(1, $total) * 100) ?>%;background:var(--mood-<?= $md['mood'] ?>);"></div></div>
          <span class="mood-bar-count"><?= $md['cnt'] ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="dash-two-col">
  <div class="card">
    <h2>This week's reflection</h2>
    <div class="mini-insights">
      <div class="mini-insight"><strong><?= $weekCount ?></strong><span>entries this week</span></div>
      <div class="mini-insight"><strong><?= $weekTopMood ?></strong><span>most common mood</span></div>
    </div>
  </div>

  <div class="card">
    <h2><?= $year ?> overview</h2>
    <div class="year-grid">
      <?php for ($m = 1; $m <= 12; $m++):
        $cnt = $monthCounts[$m] ?? 0;
        $opacity = $cnt ? max(0.25, $cnt / $maxMonth) : 0.08;
      ?>
        <div class="year-cell" title="<?= $monthNames[$m-1] ?>: <?= $cnt ?> entries" style="opacity:<?= $opacity ?>;background:<?= $cnt ? 'var(--accent)' : 'var(--border)' ?>"></div>
      <?php endfor; ?>
    </div>
    <div class="year-labels">
      <?php foreach ($monthNames as $mn): ?><span><?= $mn[0] ?></span><?php endforeach; ?>
    </div>
  </div>
</div>

<?php if ($onThisDay): ?>
<div class="card memory-card">
  <h2>On this day, <?= date('Y', strtotime($onThisDay['created_at'])) ?></h2>
  <p class="muted"><?= $moodLabels[$onThisDay['mood']] ?> · <?= htmlspecialchars($onThisDay['created_at']) ?></p>
  <p><?= nl2br(htmlspecialchars($onThisDay['note'] ?: 'No note was written.')) ?></p>
</div>
<?php endif; ?>

<?php if ($randomMemory): ?>
<div class="card memory-card">
  <h2>A memory from your journal</h2>
  <p class="muted"><?= htmlspecialchars(date('M j, Y', strtotime($randomMemory['created_at']))) ?></p>
  <p><?= nl2br(htmlspecialchars($randomMemory['note'])) ?></p>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const labels = <?= json_encode(array_column($rows, 'day')) ?>;
const data = <?= json_encode(array_column($rows, 'avg_mood')) ?>;
new Chart(document.getElementById('moodChart').getContext('2d'), {
  type: 'line',
  data: {
    labels: labels,
    datasets: [{
      label: 'Avg mood', data: data,
      borderColor: '#3b7a57', backgroundColor: 'rgba(59,122,87,0.12)',
      tension: 0.3, fill: true, pointRadius: 2.5, borderWidth: 2
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    scales: { y: { min: 1, max: 5, ticks: { stepSize: 1 } } },
    plugins: { legend: { display: false } }
  }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>