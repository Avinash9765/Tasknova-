<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];

// Stat cards
$totalTasks = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE assigned_to=?');
$totalTasks->execute([$userId]);
$totalTasksCount = (int) $totalTasks->fetchColumn();

$doneTasks = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE assigned_to=? AND status="done"');
$doneTasks->execute([$userId]);
$doneCount = (int) $doneTasks->fetchColumn();

$overdue = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE assigned_to=? AND status!="done" AND due_date < CURDATE()');
$overdue->execute([$userId]);
$overdueCount = (int) $overdue->fetchColumn();

$activeProjects = $pdo->prepare(
    'SELECT COUNT(DISTINCT p.project_id) FROM projects p
     LEFT JOIN project_members pm ON pm.project_id = p.project_id
     WHERE (p.owner_id=? OR pm.user_id=?) AND p.status="active"'
);
$activeProjects->execute([$userId, $userId]);
$activeProjectsCount = (int) $activeProjects->fetchColumn();

// Recent tasks
$recent = $pdo->prepare(
    'SELECT t.*, p.project_name FROM tasks t JOIN projects p ON p.project_id = t.project_id
     WHERE t.assigned_to=? ORDER BY t.updated_at DESC LIMIT 6'
);
$recent->execute([$userId]);
$recentTasks = $recent->fetchAll();

/* ============================================================
 * AI SMART WORKSPACE — insights computed from the user's real,
 * assigned tasks. No external LLM: transparent heuristics over
 * live data (productivity score, workload, throughput forecast,
 * priority pick, weekly summary).
 * ============================================================ */
$aiStmt = $pdo->prepare(
    'SELECT t.task_id, t.title, t.status, t.priority, t.due_date, t.updated_at,
            t.project_id, p.project_name
     FROM tasks t JOIN projects p ON p.project_id = t.project_id
     WHERE t.assigned_to = ?'
);
$aiStmt->execute([$userId]);
$aiTasks = $aiStmt->fetchAll();

$today   = new DateTimeImmutable('today');
$todayS  = $today->format('Y-m-d');
$weekAgo = $today->modify('-7 days')->format('Y-m-d');
$twoWkAgo = $today->modify('-14 days')->format('Y-m-d');

$aiTotal = count($aiTasks);
$aiDone = $aiOpen = $aiOverdue = $aiDoneWeek = $aiDone14 = $aiDueWeek = 0;
$estHours = 0;
$hoursByPriority = ['urgent' => 6, 'high' => 4, 'medium' => 3, 'low' => 2];
$openByProject = []; // project_id => ['name'=>, 'open'=>]
$focusPick = null;   // best "work on next" task
$focusRank = -1;
$weekEnd = $today->modify('+7 days')->format('Y-m-d');

foreach ($aiTasks as $t) {
    $isDone = $t['status'] === 'done';
    $completedAt = substr((string) $t['updated_at'], 0, 10);
    if ($isDone) {
        $aiDone++;
        if ($completedAt >= $weekAgo)  $aiDoneWeek++;
        if ($completedAt >= $twoWkAgo) $aiDone14++;
        continue;
    }
    // open task
    $aiOpen++;
    $estHours += $hoursByPriority[$t['priority']] ?? 3;
    if ($t['due_date'] && $t['due_date'] < $todayS) $aiOverdue++;
    if ($t['due_date'] && $t['due_date'] >= $todayS && $t['due_date'] <= $weekEnd) $aiDueWeek++;
    $pid = (int) $t['project_id'];
    if (!isset($openByProject[$pid])) $openByProject[$pid] = ['name' => $t['project_name'], 'open' => 0];
    $openByProject[$pid]['open']++;

    // rank candidate for "focus next": overdue+urgent first
    $rank = 0;
    $rank += (['low' => 1, 'medium' => 2, 'high' => 3, 'urgent' => 4][$t['priority']] ?? 2) * 10;
    if ($t['due_date'] && $t['due_date'] < $todayS)  $rank += 100;         // overdue
    elseif ($t['due_date'] && $t['due_date'] <= $weekEnd) $rank += 40;     // due soon
    if ($rank > $focusRank) { $focusRank = $rank; $focusPick = $t; }
}

// Productivity score (0..100): reward completion + on-time, penalise overdue backlog
$completionRate = $aiTotal > 0 ? $aiDone / $aiTotal : 0;
$overduePenalty = $aiOpen > 0 ? $aiOverdue / $aiOpen : 0;
$aiScore = (int) round(100 * (0.6 * $completionRate + 0.4 * (1 - $overduePenalty)));
$aiScore = max(0, min(100, $aiScore));
if ($aiTotal === 0) $aiScore = 0;
$aiScoreLabel = $aiScore >= 80 ? 'Excellent pace' : ($aiScore >= 60 ? 'On track' : ($aiScore >= 40 ? 'Needs focus' : 'At risk'));

// Throughput forecast: pick the project with the most open work, predict a finish date
$throughputPerDay = $aiDone14 / 14;
$predProjectName = null; $predDate = null; $predNote = '';
if ($openByProject) {
    uasort($openByProject, fn($a, $b) => $b['open'] <=> $a['open']);
    $top = array_values($openByProject)[0];
    $predProjectName = $top['name'];
    if ($throughputPerDay > 0) {
        $daysNeeded = (int) ceil($top['open'] / $throughputPerDay);
        $predDate = $today->modify("+{$daysNeeded} days")->format('M j, Y');
    } else {
        $predNote = 'complete a few tasks to forecast';
    }
}

// A light motivational nudge keyed off the score (deterministic per score band)
$aiQuotes = [
    'high' => 'You’re shipping steadily — keep the streak alive. 🚀',
    'mid'  => 'Solid progress. Knock out one overdue item to pull ahead. 💪',
    'low'  => 'Small wins compound — start with the top pick below. ✨',
];
$aiQuote = $aiScore >= 70 ? $aiQuotes['high'] : ($aiScore >= 45 ? $aiQuotes['mid'] : $aiQuotes['low']);

/* ============================================================
 * PROJECT HEALTH SCORE — one composite 0..100 per project the
 * user can see: progress (60) + low-overdue (30) + on-schedule (10).
 * Single grouped query; EXISTS for membership so the tasks join
 * can't multiply the aggregates.
 * ============================================================ */
if (!function_exists('tn_score_color')) {
    function tn_score_color(?int $s): string {
        if ($s === null) return '#94A3B8';
        return $s >= 70 ? '#10B981' : ($s >= 40 ? '#F59E0B' : '#EF4444');
    }
    function tn_score_label(?int $s): string {
        if ($s === null) return 'No tasks';
        return $s >= 70 ? 'Healthy' : ($s >= 40 ? 'At risk' : 'Critical');
    }
}
$healthStmt = $pdo->prepare(
    'SELECT p.project_id, p.project_name, p.status, p.due_date,
            COUNT(t.task_id) AS total,
            SUM(t.status = "done") AS done,
            SUM(t.status <> "done" AND t.due_date < CURDATE()) AS overdue
     FROM projects p
     LEFT JOIN tasks t ON t.project_id = p.project_id
     WHERE p.owner_id = ? OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.project_id AND pm.user_id = ?)
     GROUP BY p.project_id, p.project_name, p.status, p.due_date
     ORDER BY p.project_name'
);
$healthStmt->execute([$userId, $userId]);
$projectHealth = [];
$healthAvg = null; $healthSum = 0; $healthCnt = 0;
foreach ($healthStmt->fetchAll() as $r) {
    $total = (int) $r['total']; $done = (int) $r['done']; $ov = (int) $r['overdue'];
    $progress     = $total > 0 ? $done / $total : 0;
    $overdueRatio = $total > 0 ? $ov / $total : 0;
    $pastDue = (!empty($r['due_date']) && $r['due_date'] < $todayS && $r['status'] !== 'completed');
    $score = null;
    if ($total > 0) {
        $score = (int) round($progress * 60 + (1 - $overdueRatio) * 30 + ($pastDue ? 0 : 10));
        $score = max(0, min(100, $score));
        $healthSum += $score; $healthCnt++;
    }
    $projectHealth[] = [
        'name' => $r['project_name'], 'status' => $r['status'], 'total' => $total, 'done' => $done,
        'overdue' => $ov, 'progress' => (int) round($progress * 100), 'score' => $score, 'past_due' => $pastDue,
    ];
}
if ($healthCnt > 0) { $healthAvg = (int) round($healthSum / $healthCnt); }

/* ============================================================
 * ACTIVITY HEATMAP — GitHub-style contribution grid built from
 * the user's activity_logs over the trailing 26 weeks. Cells are
 * bucketed into 5 intensity levels; also computes the current streak.
 * ============================================================ */
$hmWeeks = 26;
$hmEnd   = $today;                                   // today (inclusive)
// Anchor the grid on the CURRENT week (Mon) so today lands in the last column,
// then step back 25 weeks — giving 26 weeks through today (future days blank).
$weekMon = $today->modify('-' . (((int) $today->format('N')) - 1) . ' days');
$hmStart = $weekMon->modify('-' . (($hmWeeks - 1) * 7) . ' days');
$hmStmt = $pdo->prepare(
    'SELECT DATE(created_at) AS d, COUNT(*) AS c
     FROM activity_logs
     WHERE user_id = ? AND created_at >= ?
     GROUP BY DATE(created_at)'
);
$hmStmt->execute([$userId, $hmStart->format('Y-m-d') . ' 00:00:00']);
$hmCounts = [];
foreach ($hmStmt->fetchAll() as $r) { $hmCounts[$r['d']] = (int) $r['c']; }

$hmLevel = function (int $n): int {
    if ($n <= 0) return 0;
    if ($n <= 2) return 1;
    if ($n <= 4) return 2;
    if ($n <= 7) return 3;
    return 4;
};
// Build week columns (each is Mon..Sun of dates), month labels, totals, streak.
$hmGrid = [];       // [ ['month'=>?label, 'days'=>[ ['date'=>,'count'=>,'level'=>,'in'=>bool], ... 7 ] ], ... ]
$hmTotal = 0;
$cursor = $hmStart;
$lastMonth = '';
for ($w = 0; $w < $hmWeeks; $w++) {
    $col = ['month' => null, 'days' => []];
    for ($d = 0; $d < 7; $d++) {
        $ds = $cursor->format('Y-m-d');
        $inRange = ($cursor <= $hmEnd);
        $cnt = $inRange ? ($hmCounts[$ds] ?? 0) : 0;
        if ($inRange) $hmTotal += $cnt;
        if ($d === 0) { // label the column if a new month starts this week
            $m = $cursor->format('M');
            if ($m !== $lastMonth) { $col['month'] = $m; $lastMonth = $m; }
        }
        $col['days'][] = ['date' => $ds, 'count' => $cnt, 'level' => $hmLevel($cnt), 'in' => $inRange, 'label' => $cursor->format('D, M j')];
        $cursor = $cursor->modify('+1 day');
    }
    $hmGrid[] = $col;
}
// Current streak: consecutive days (ending today or yesterday) with >=1 activity.
$hmStreak = 0;
$probe = $today;
if (($hmCounts[$today->format('Y-m-d')] ?? 0) === 0) { $probe = $today->modify('-1 day'); } // allow "yesterday" grace
while (($hmCounts[$probe->format('Y-m-d')] ?? 0) > 0) { $hmStreak++; $probe = $probe->modify('-1 day'); }

/* -------- Customizable dashboard layout (persisted per-user via cookie) -------- */
$widgetMeta = [
    'ai_workspace' => ['title' => t('page.w_ai'),      'span' => 12],
    'stats'        => ['title' => t('page.w_stats'),   'span' => 12],
    'heatmap'      => ['title' => t('page.w_heatmap'), 'span' => 12],
    'health'       => ['title' => t('page.w_health'),  'span' => 12],
    'status_chart' => ['title' => t('dash.tasks_by_status'), 'span' => 7],
    'trend_chart'  => ['title' => t('dash.completed_7d'),    'span' => 5],
    'recent'       => ['title' => t('dash.recent_tasks'),    'span' => 12],
];
$defaultOrder = ['ai_workspace', 'stats', 'heatmap', 'health', 'status_chart', 'trend_chart', 'recent'];

$order = [];
$hidden = [];
$saved = json_decode($_COOKIE['tasknova_dash'] ?? '', true);
if (is_array($saved)) {
    foreach (($saved['order'] ?? []) as $k) {
        if (isset($widgetMeta[$k]) && !in_array($k, $order, true)) { $order[] = $k; }
    }
    foreach (($saved['hidden'] ?? []) as $k) {
        if (isset($widgetMeta[$k])) { $hidden[] = $k; }
    }
}
// Splice any known widget missing from the saved order in at its default position
// (so a newly added widget like ai_workspace lands up front, not appended last).
foreach ($defaultOrder as $idx => $k) {
    if (!in_array($k, $order, true)) { array_splice($order, min($idx, count($order)), 0, $k); }
}

$pageTitle = 'Dashboard — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

/* Build each widget's inner HTML once; we emit them in the saved order below. */
$content = [];

/* ---- AI Smart Workspace ---- */
ob_start(); ?>
<div class="app-card aiw">
  <div class="aiw-head">
    <h6 class="card-heading mb-0"><i class="bi bi-stars"></i> AI Smart Workspace</h6>
    <span class="aiw-quote"><?= htmlspecialchars($aiQuote) ?></span>
  </div>
  <div class="aiw-grid">
    <div class="aiw-score">
      <div class="score-gauge" style="--val:<?= $aiScore ?>; --gcol:<?= tn_score_color($aiScore) ?>">
        <div class="score-gauge-inner"><span class="score-num"><?= $aiScore ?></span><span class="score-max">/100</span></div>
      </div>
      <div class="aiw-score-label">Productivity · <strong style="color:<?= tn_score_color($aiScore) ?>"><?= htmlspecialchars($aiScoreLabel) ?></strong></div>
    </div>
    <div class="aiw-insights">
      <div class="aiw-tile">
        <div class="aiw-tile-h"><i class="bi bi-lightning-charge-fill"></i> Work on next</div>
        <?php if ($focusPick): ?>
          <a href="<?= APP_URL ?>/tasks/view.php?id=<?= (int) $focusPick['task_id'] ?>" class="aiw-focus">
            <span class="badge-priority priority-<?= $focusPick['priority'] ?>"><?= ucfirst($focusPick['priority']) ?></span>
            <span class="aiw-focus-title"><?= htmlspecialchars($focusPick['title']) ?></span></a>
          <div class="aiw-sub"><?= htmlspecialchars($focusPick['project_name']) ?><?= $focusPick['due_date'] ? ' · due ' . date('M j', strtotime($focusPick['due_date'])) : '' ?></div>
        <?php else: ?><div class="aiw-sub">Nothing urgent — you're all clear. ✨</div><?php endif; ?>
      </div>
      <div class="aiw-tile">
        <div class="aiw-tile-h"><i class="bi bi-graph-up-arrow"></i> Throughput forecast</div>
        <?php if ($predProjectName && $predDate): ?>
          <div class="aiw-forecast"><strong><?= htmlspecialchars($predProjectName) ?></strong> on pace to finish by <strong><?= htmlspecialchars($predDate) ?></strong></div>
        <?php elseif ($predProjectName): ?>
          <div class="aiw-sub"><?= htmlspecialchars($predProjectName) ?> — <?= htmlspecialchars($predNote) ?></div>
        <?php else: ?><div class="aiw-sub">No open work to forecast.</div><?php endif; ?>
      </div>
      <div class="aiw-tile">
        <div class="aiw-tile-h"><i class="bi bi-calendar-week"></i> Weekly summary</div>
        <div class="aiw-week">
          <span><strong><?= $aiDoneWeek ?></strong> done</span>
          <span><strong><?= $aiDueWeek ?></strong> due</span>
          <span class="<?= $aiOverdue ? 'text-danger' : '' ?>"><strong><?= $aiOverdue ?></strong> overdue</span>
        </div>
      </div>
    </div>
  </div>
</div>
<?php $content['ai_workspace'] = ob_get_clean();

/* ---- Project Health ---- */
ob_start(); ?>
<div class="app-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="card-heading mb-0"><i class="bi bi-heart-pulse"></i> <?= htmlspecialchars(t('page.w_health')) ?></h6>
    <?php if ($healthAvg !== null): ?>
      <span class="health-avg" style="color:<?= tn_score_color($healthAvg) ?>"><?= $healthAvg ?> avg · <?= htmlspecialchars(tn_score_label($healthAvg)) ?></span>
    <?php endif; ?>
  </div>
  <?php if (!$projectHealth): ?>
    <div class="empty-state"><i class="bi bi-clipboard-heart"></i>
      <div class="empty-state-title">No projects yet</div>
      <div class="empty-state-sub">Create a project to track its health here.</div></div>
  <?php else: ?>
    <div class="health-list">
      <?php foreach ($projectHealth as $ph): $col = tn_score_color($ph['score']); ?>
        <div class="health-row">
          <div class="health-top">
            <span class="health-name"><?= htmlspecialchars($ph['name']) ?></span>
            <span class="health-badge" style="color:<?= $col ?>"><?= $ph['score'] === null ? '' : $ph['score'] . ' · ' ?><?= htmlspecialchars(tn_score_label($ph['score'])) ?></span>
          </div>
          <div class="health-bar"><div class="health-bar-fill" style="width:<?= $ph['score'] ?? 0 ?>%; background:<?= $col ?>"></div></div>
          <div class="health-meta">
            <?= $ph['done'] ?>/<?= $ph['total'] ?> done · <?= $ph['progress'] ?>%<?php
              if ($ph['overdue']) echo ' · <span class="text-danger">' . $ph['overdue'] . ' overdue</span>';
              if ($ph['past_due']) echo ' · <span class="text-danger">past due</span>'; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php $content['health'] = ob_get_clean();

/* ---- Activity Heatmap ---- */
ob_start(); ?>
<div class="app-card">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h6 class="card-heading mb-0"><i class="bi bi-grid-3x3"></i> <?= htmlspecialchars(t('page.w_heatmap')) ?></h6>
    <div class="hm-summary">
      <?php if ($hmStreak > 0): ?><span class="hm-streak">🔥 <?= $hmStreak ?>-day streak</span><?php endif; ?>
      <span class="text-muted"><?= $hmTotal ?> <?= $hmTotal === 1 ? 'action' : 'actions' ?> in 26 weeks</span>
    </div>
  </div>
  <div class="hm-scroll">
    <div class="hm-grid">
      <div class="hm-months">
        <?php foreach ($hmGrid as $col): ?>
          <span class="hm-month"><?= $col['month'] ? htmlspecialchars($col['month']) : '' ?></span>
        <?php endforeach; ?>
      </div>
      <div class="hm-cols">
        <?php foreach ($hmGrid as $col): ?>
          <div class="hm-col">
            <?php foreach ($col['days'] as $day): ?>
              <?php if (!$day['in']): ?>
                <span class="hm-cell hm-empty"></span>
              <?php else: ?>
                <span class="hm-cell" data-level="<?= $day['level'] ?>"
                      title="<?= $day['count'] ?> <?= $day['count'] === 1 ? 'action' : 'actions' ?> · <?= htmlspecialchars($day['label']) ?>"></span>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="hm-legend">
    <span>Less</span>
    <span class="hm-cell" data-level="0"></span>
    <span class="hm-cell" data-level="1"></span>
    <span class="hm-cell" data-level="2"></span>
    <span class="hm-cell" data-level="3"></span>
    <span class="hm-cell" data-level="4"></span>
    <span>More</span>
  </div>
</div>
<?php $content['heatmap'] = ob_get_clean();

ob_start(); ?>
<div class="row g-3">
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-indigo"><i class="bi bi-list-task"></i></div>
      <div><div class="stat-value"><?= $totalTasksCount ?></div><div class="stat-label"><?= htmlspecialchars(t('dash.my_tasks')) ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-teal"><i class="bi bi-check-circle"></i></div>
      <div><div class="stat-value"><?= $doneCount ?></div><div class="stat-label"><?= htmlspecialchars(t('dash.completed')) ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-amber"><i class="bi bi-folder2-open"></i></div>
      <div><div class="stat-value"><?= $activeProjectsCount ?></div><div class="stat-label"><?= htmlspecialchars(t('dash.active_projects')) ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card"><div class="stat-icon bg-rose"><i class="bi bi-exclamation-triangle"></i></div>
      <div><div class="stat-value"><?= $overdueCount ?></div><div class="stat-label"><?= htmlspecialchars(t('dash.overdue')) ?></div></div></div>
  </div>
</div>
<?php $content['stats'] = ob_get_clean();

ob_start(); ?>
<div class="app-card h-100">
  <h6 class="card-heading"><?= htmlspecialchars(t('dash.tasks_by_status')) ?></h6>
  <div class="chart-box chart-box-donut"><canvas id="statusChart"></canvas></div>
</div>
<?php $content['status_chart'] = ob_get_clean();

ob_start(); ?>
<div class="app-card h-100">
  <h6 class="card-heading"><?= htmlspecialchars(t('dash.completed_7d')) ?></h6>
  <div class="chart-box"><canvas id="trendChart"></canvas></div>
</div>
<?php $content['trend_chart'] = ob_get_clean();

ob_start(); ?>
<div class="app-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="card-heading mb-0"><?= htmlspecialchars(t('dash.recent_tasks')) ?></h6>
    <a href="<?= APP_URL ?>/tasks/index.php" class="small"><?= htmlspecialchars(t('common.view_all')) ?></a>
  </div>
  <div class="table-responsive">
    <table class="table app-table align-middle">
      <thead><tr><th><?= htmlspecialchars(t('dash.col_task')) ?></th><th><?= htmlspecialchars(t('dash.col_project')) ?></th><th><?= htmlspecialchars(t('dash.col_priority')) ?></th><th><?= htmlspecialchars(t('dash.col_status')) ?></th><th><?= htmlspecialchars(t('dash.col_due')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($recentTasks as $t): ?>
        <tr>
          <td><?= htmlspecialchars($t['title']) ?></td>
          <td><?= htmlspecialchars($t['project_name']) ?></td>
          <td><span class="badge-priority priority-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
          <td><span class="badge-status status-<?= $t['status'] ?>"><?= ucwords(str_replace('_',' ',$t['status'])) ?></span></td>
          <td><?= $t['due_date'] ? date('M j', strtotime($t['due_date'])) : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recentTasks): ?>
        <tr><td colspan="5" class="empty-state"><i class="bi bi-clipboard-check"></i><div class="empty-state-title"><?= htmlspecialchars(t('dash.empty_title')) ?></div><div class="empty-state-sub"><?= htmlspecialchars(t('dash.empty_sub')) ?></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content['recent'] = ob_get_clean(); ?>

<div class="app-shell">
  <div class="container-fluid px-4 py-4">

    <!-- Welcome banner -->
    <div class="welcome-banner mb-4">
      <div class="welcome-inner">
        <span class="welcome-date"><i class="bi bi-calendar3"></i> <?= date('l, M j') ?></span>
        <h2><?= t('dash.welcome', ['name' => htmlspecialchars(explode(' ', current_user()['full_name'])[0])]) ?></h2>
        <p><?= htmlspecialchars(t('dash.subtitle')) ?></p>
        <a href="<?= APP_URL ?>/tasks/index.php?new=1" class="btn btn-light-solid"><i class="bi bi-plus-lg"></i> <?= htmlspecialchars(t('dash.new_task')) ?></a>
      </div>
    </div>

    <!-- Dashboard toolbar -->
    <div class="d-flex justify-content-end mb-3">
      <button type="button" class="btn btn-outline-secondary btn-sm" id="dashCustomizeBtn">
        <i class="bi bi-grid-1x2"></i> <span id="dashCustomizeLabel">Customize</span>
      </button>
      <button type="button" class="btn btn-outline-secondary btn-sm ms-2 d-none" id="dashResetBtn">
        <i class="bi bi-arrow-counterclockwise"></i> Reset
      </button>
    </div>

    <!-- Hidden-widgets tray (shown only in edit mode) -->
    <div class="dash-tray d-none" id="dashTray">
      <span class="dash-tray-label">Hidden widgets:</span>
      <div class="dash-tray-items" id="dashTrayItems"></div>
      <span class="dash-tray-empty" id="dashTrayEmpty">Nothing hidden — drag to reorder, or click the eye to hide a widget.</span>
    </div>

    <!-- Widget grid -->
    <div class="dash-grid" id="dashGrid">
      <?php foreach ($order as $key):
        $meta = $widgetMeta[$key];
        $isHidden = in_array($key, $hidden, true); ?>
        <section class="dash-widget<?= $isHidden ? ' dash-hidden' : '' ?>" data-widget="<?= $key ?>"
                 data-title="<?= htmlspecialchars($meta['title']) ?>" style="--span:<?= (int) $meta['span'] ?>">
          <div class="dash-w-bar">
            <span class="dash-w-grip" title="Drag to reorder"><i class="bi bi-grip-vertical"></i> <?= htmlspecialchars($meta['title']) ?></span>
            <button type="button" class="dash-w-hide" title="Hide widget"><i class="bi bi-eye-slash"></i></button>
          </div>
          <div class="dash-w-body"><?= $content[$key] ?></div>
        </section>
      <?php endforeach; ?>
    </div>

  </div>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script defer src="<?= APP_URL ?>/assets/js/dashboard.js"></script>
<script defer src="<?= APP_URL ?>/assets/js/dashboard_customize.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
