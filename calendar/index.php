<?php
/**
 * TaskNova — Calendar
 * Month grid placing the user's assigned tasks on their due dates.
 * Navigate months with ?ym=YYYY-MM.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];

// Which month? (validate)
$ym = $_GET['ym'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) { $ym = date('Y-m'); }
$firstDay   = strtotime($ym . '-01');
$year       = (int) date('Y', $firstDay);
$month      = (int) date('n', $firstDay);
$daysInMonth= (int) date('t', $firstDay);
$startDow   = (int) date('w', $firstDay);           // 0 = Sun
$prevYm     = date('Y-m', strtotime("$ym-01 -1 month"));
$nextYm     = date('Y-m', strtotime("$ym-01 +1 month"));

// Tasks due in this month, assigned to the user
$stmt = $pdo->prepare(
    "SELECT task_id, title, priority, status, due_date
     FROM tasks
     WHERE assigned_to = ? AND due_date IS NOT NULL
       AND YEAR(due_date) = ? AND MONTH(due_date) = ?
     ORDER BY due_date, priority DESC"
);
$stmt->execute([$userId, $year, $month]);

$byDay = [];
foreach ($stmt->fetchAll() as $tk) {
    $d = (int) date('j', strtotime($tk['due_date']));
    $byDay[$d][] = $tk;
}

$today = date('Y-m-d');

$pageTitle = 'Calendar — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h2 class="page-title mb-0"><?= htmlspecialchars(t('page.cal_title')) ?></h2>
        <p class="text-muted mb-0"><?= htmlspecialchars(t('page.cal_sub')) ?></p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="?ym=<?= $prevYm ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chevron-left"></i></a>
        <span class="fw-semibold" style="min-width:150px;text-align:center"><?= date('F Y', $firstDay) ?></span>
        <a href="?ym=<?= $nextYm ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chevron-right"></i></a>
        <a href="<?= APP_URL ?>/calendar/index.php" class="btn btn-outline-secondary btn-sm ms-1">Today</a>
      </div>
    </div>

    <div class="app-card p-0">
      <div class="cal-grid cal-head">
        <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
          <div class="cal-dow"><?= $d ?></div>
        <?php endforeach; ?>
      </div>
      <div class="cal-grid">
        <?php for ($i = 0; $i < $startDow; $i++): ?>
          <div class="cal-cell cal-empty"></div>
        <?php endfor; ?>
        <?php for ($day = 1; $day <= $daysInMonth; $day++):
          $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
          $isToday = ($dateStr === $today); ?>
          <div class="cal-cell<?= $isToday ? ' cal-today' : '' ?>">
            <div class="cal-daynum"><?= $day ?></div>
            <?php foreach (($byDay[$day] ?? []) as $tk): ?>
              <a href="<?= APP_URL ?>/tasks/index.php" class="cal-task priority-<?= $tk['priority'] ?><?= $tk['status'] === 'done' ? ' cal-done' : '' ?>" title="<?= htmlspecialchars($tk['title']) ?>">
                <?= htmlspecialchars($tk['title']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
