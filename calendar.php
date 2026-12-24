<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$user_id = current_user_id();
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$firstDay = sprintf('%04d-%02d-01', $year, $month);
$lastDay  = date('Y-m-t', strtotime($firstDay));

$stmt = $pdo->prepare("SELECT DATE(created_at) AS day, mood
                       FROM entries
                       WHERE user_id = ? AND DATE(created_at) BETWEEN ? AND ?
                       ORDER BY created_at ASC");
$stmt->execute([$user_id, $firstDay, $lastDay]);
$entriesByDay = [];
foreach ($stmt->fetchAll() as $row) {
    $entriesByDay[$row['day']] = (int)$row['mood'];
}

$mood_colors = [
    1 => '#d9534f',
    2 => '#f0ad4e',
    3 => '#8e9aaf',
    4 => '#5cb85c',
    5 => '#2e8b57'
];
$mood_labels = [1 => 'Low', 2 => 'Meh', 3 => 'Okay', 4 => 'Good', 5 => 'Great'];

$monthName = date('F Y', strtotime($firstDay));
$startDow = (int)date('w', strtotime($firstDay)); // 0 = Sunday
$daysInMonth = (int)date('t', strtotime($firstDay));

$prevMonth = $month - 1; $prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1; $nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

$prevLabel = date('M', strtotime(sprintf('%04d-%02d-01', $prevYear, $prevMonth)));
$nextLabel = date('M', strtotime(sprintf('%04d-%02d-01', $nextYear, $nextMonth)));

require __DIR__ . '/includes/header.php';
?>
<div class="cal-header">
  <h1>Calendar</h1>
  <div class="cal-controls">
    <a class="cal-arrow" href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" title="Previous month">←</a>
    <span class="cal-month-label"><?= $monthName ?></span>
    <a class="cal-arrow" href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" title="Next month">→</a>
  </div>
</div>

<div class="card cal-card">
  <div class="cal-grid">
    <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
      <div class="cal-dow"><?= $d ?></div>
    <?php endforeach; ?>

    <?php for ($i = 0; $i < $startDow; $i++): ?>
      <div class="cal-empty"></div>
    <?php endfor; ?>

    <?php for ($d = 1; $d <= $daysInMonth; $d++):
      $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
      $mood = $entriesByDay[$dateStr] ?? null;
      $isToday = ($dateStr === date('Y-m-d'));
      $cls = 'cal-day';
      if ($isToday) $cls .= ' today';
      if ($mood) $cls .= ' has-mood';
      $style = $mood ? 'background:' . $mood_colors[$mood] . ';color:#fff;border-color:' . $mood_colors[$mood] : '';
    ?>
      <div class="<?= $cls ?>" style="<?= $style ?>" title="<?= $mood ? $mood_labels[$mood] : 'No entry' ?>">
        <span><?= $d ?></span>
      </div>
    <?php endfor; ?>
  </div>

  <div class="cal-legend">
    <?php foreach ($mood_labels as $v => $l): ?>
      <span class="cal-legend-item">
        <span class="cal-dot" style="background:<?= $mood_colors[$v] ?>"></span><?= $l ?>
      </span>
    <?php endforeach; ?>
    <span class="cal-legend-item"><span class="cal-dot empty"></span>No entry</span>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>