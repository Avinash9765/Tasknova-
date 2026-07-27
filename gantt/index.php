<?php
/**
 * TaskNova — Gantt Timeline (demo).
 * A dependency-free timeline of the user's projects and their tasks.
 *
 * NOTE (transparency): the schema has no per-task start date, so each task
 * bar is drawn as its parent project's start_date → the task's due_date
 * (the planned window to hit that deadline). Project rows use the project's
 * own start_date → due_date. Tasks with no due date show as a milestone ◆.
 * Positions are computed server-side; only tooltips/scroll are JS.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];

/* Visible projects, ordered by start date */
$pstmt = $pdo->prepare(
    'SELECT DISTINCT p.project_id, p.project_name, p.status, p.start_date, p.due_date
     FROM projects p
     LEFT JOIN project_members pm ON pm.project_id = p.project_id AND pm.user_id = ?
     WHERE p.owner_id = ? OR pm.user_id IS NOT NULL
     ORDER BY p.start_date IS NULL, p.start_date, p.project_name'
);
$pstmt->execute([$userId, $userId]);
$projects = $pstmt->fetchAll();

/* Tasks for those projects (visible ones) */
$tasksByProject = [];
if ($projects) {
    $tstmt = $pdo->prepare(
        'SELECT t.task_id, t.project_id, t.title, t.status, t.priority, t.due_date
         FROM tasks t
         WHERE t.project_id = ? AND (t.assigned_to = ? OR t.created_by = ?
               OR EXISTS (SELECT 1 FROM projects p WHERE p.project_id = t.project_id AND p.owner_id = ?)
               OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = t.project_id AND pm.user_id = ?))
         ORDER BY t.due_date IS NULL, t.due_date, FIELD(t.priority,"urgent","high","medium","low")'
    );
    foreach ($projects as $p) {
        $tstmt->execute([$p['project_id'], $userId, $userId, $userId, $userId]);
        $tasksByProject[$p['project_id']] = $tstmt->fetchAll();
    }
}

/* ---- Determine the timeline window ---- */
$dates = [];
foreach ($projects as $p) {
    if ($p['start_date']) $dates[] = $p['start_date'];
    if ($p['due_date'])   $dates[] = $p['due_date'];
    foreach ($tasksByProject[$p['project_id']] as $t) {
        if ($t['due_date']) $dates[] = $t['due_date'];
    }
}
$todayObj = new DateTimeImmutable('today');
if ($dates) {
    sort($dates);
    $earliest = new DateTimeImmutable($dates[0]);
    $latest   = new DateTimeImmutable(end($dates));
} else {
    $earliest = $todayObj->modify('-14 days');
    $latest   = $todayObj->modify('+30 days');
}
// pad + snap to whole weeks (Mon..Sun)
$start = $earliest->modify('-' . (((int) $earliest->format('N')) - 1) . ' days');
$end   = $latest->modify('+' . (7 - (int) $latest->format('N')) . ' days');
$totalDays = (int) $start->diff($end)->days + 1;
$weeks     = (int) ceil($totalDays / 7);
$WEEK_PX   = 132;
$LABEL_PX  = 250;

/** Position (0..100) of a date across the window. */
function gpct(DateTimeImmutable $start, int $totalDays, ?string $date): ?float {
    if (!$date) return null;
    $d = new DateTimeImmutable($date);
    $off = (int) $start->diff($d)->format('%r%a'); // signed days
    return max(0.0, min(100.0, ($off / $totalDays) * 100));
}

$todayPct = gpct($start, $totalDays, $todayObj->format('Y-m-d'));

/** Build a bar's [left%, width%] from two dates (falls back gracefully). */
function gbar(DateTimeImmutable $start, int $totalDays, ?string $from, ?string $to): ?array {
    $a = gpct($start, $totalDays, $from);
    $b = gpct($start, $totalDays, $to);
    if ($a === null && $b === null) return null;
    if ($a === null) $a = $b;
    if ($b === null) $b = $a;
    if ($b < $a) { [$a, $b] = [$b, $a]; }
    $w = max($b - $a, 0.6);
    return [$a, $w];
}

$pageTitle = 'Timeline — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

// week header labels
$weekLabels = [];
for ($i = 0; $i < $weeks; $i++) {
    $weekLabels[] = $start->modify('+' . ($i * 7) . ' days')->format('M j');
}
$innerWidth = $LABEL_PX + $weeks * $WEEK_PX;
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h2 class="page-title mb-1"><?= htmlspecialchars(t('page.timeline_title')) ?></h2>
        <p class="text-muted mb-0"><?= htmlspecialchars(t('page.timeline_sub')) ?></p>
      </div>
      <div class="gantt-legend">
        <span><i class="gl-swatch status-todo"></i> To do</span>
        <span><i class="gl-swatch status-in_progress"></i> In progress</span>
        <span><i class="gl-swatch status-review"></i> Review</span>
        <span><i class="gl-swatch status-done"></i> Done</span>
      </div>
    </div>

    <div class="gantt-note"><i class="bi bi-info-circle"></i>
      Demo view: task bars span their project's start date to the task's due date (the schema has no per-task start date). Tasks without a due date appear as a milestone ◆.
    </div>

    <?php if (!$projects): ?>
      <div class="app-card">
        <div class="empty-state"><i class="bi bi-bar-chart-steps"></i>
          <div class="empty-state-title">No projects yet</div>
          <div class="empty-state-sub">Create a project to see it on the timeline.</div>
        </div>
      </div>
    <?php else: ?>
      <div class="app-card p-0">
        <div class="gantt-wrap">
          <div class="gantt-inner" style="width:<?= $innerWidth ?>px">

            <!-- header -->
            <div class="gantt-row gantt-head" style="grid-template-columns:<?= $LABEL_PX ?>px 1fr">
              <div class="gantt-corner">Project / Task</div>
              <div class="gantt-timeline-head">
                <?php foreach ($weekLabels as $wl): ?>
                  <div class="gantt-week" style="width:<?= $WEEK_PX ?>px"><?= htmlspecialchars($wl) ?></div>
                <?php endforeach; ?>
              </div>
            </div>

            <?php foreach ($projects as $p):
              $pbar = gbar($start, $totalDays, $p['start_date'], $p['due_date']); ?>
              <!-- project row -->
              <div class="gantt-row gantt-project" style="grid-template-columns:<?= $LABEL_PX ?>px 1fr">
                <div class="gantt-label gantt-label-project" title="<?= htmlspecialchars($p['project_name']) ?>">
                  <i class="bi bi-folder2"></i> <?= htmlspecialchars($p['project_name']) ?>
                </div>
                <div class="gantt-track">
                  <?php if ($todayPct !== null): ?><span class="gantt-today" style="left:<?= $todayPct ?>%"></span><?php endif; ?>
                  <?php if ($pbar): ?>
                    <div class="gantt-bar gantt-bar-project" style="left:<?= $pbar[0] ?>%; width:<?= $pbar[1] ?>%"
                         title="<?= htmlspecialchars($p['project_name']) ?> · <?= htmlspecialchars((string)$p['start_date']) ?> → <?= htmlspecialchars((string)$p['due_date']) ?>">
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <?php foreach ($tasksByProject[$p['project_id']] as $t):
                $tbar = gbar($start, $totalDays, $p['start_date'], $t['due_date']);
                $milestonePct = (!$t['due_date']) ? null : gpct($start, $totalDays, $t['due_date']); ?>
                <div class="gantt-row" style="grid-template-columns:<?= $LABEL_PX ?>px 1fr">
                  <div class="gantt-label" title="<?= htmlspecialchars($t['title']) ?>">
                    <span class="gantt-dot priority-dot-<?= htmlspecialchars($t['priority']) ?>"></span>
                    <a href="<?= APP_URL ?>/tasks/view.php?id=<?= (int)$t['task_id'] ?>"><?= htmlspecialchars($t['title']) ?></a>
                  </div>
                  <div class="gantt-track">
                    <?php if ($todayPct !== null): ?><span class="gantt-today" style="left:<?= $todayPct ?>%"></span><?php endif; ?>
                    <?php if ($t['due_date'] && $tbar): ?>
                      <div class="gantt-bar status-<?= htmlspecialchars($t['status']) ?>" style="left:<?= $tbar[0] ?>%; width:<?= $tbar[1] ?>%"
                           title="<?= htmlspecialchars($t['title']) ?> · due <?= htmlspecialchars((string)$t['due_date']) ?>">
                        <span class="gantt-bar-label"><?= htmlspecialchars($t['title']) ?></span>
                      </div>
                    <?php else: ?>
                      <span class="gantt-milestone" style="left:<?= $milestonePct ?? 0 ?>%" title="No due date">◆</span>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endforeach; ?>

          </div>
        </div>
      </div>
    <?php endif; ?>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
