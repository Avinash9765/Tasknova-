<?php
/**
 * TaskNova — Goals & Achievements.
 * Goals are DB-backed (api/goals.php) with progress computed from tasks.
 * Achievements are derived live from the user's real activity — no table,
 * always accurate. Includes a points/level roll-up for a gamified feel.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];

/* ---- Goals (server-rendered; goals.js re-renders after changes) ---- */
$gStmt = $pdo->prepare('SELECT goal_id, title, metric, target, period FROM goals WHERE user_id = ? ORDER BY created_at DESC');
$gStmt->execute([$userId]);
$goals = [];
foreach ($gStmt->fetchAll() as $g) {
    $cur = goal_progress($pdo, $userId, $g['metric'], $g['period']);
    $tgt = max(1, (int) $g['target']);
    $goals[] = ['goal_id' => (int) $g['goal_id'], 'title' => $g['title'], 'period' => $g['period'],
                'target' => $tgt, 'current' => $cur, 'pct' => min(100, (int) round($cur / $tgt * 100)), 'done' => $cur >= $tgt];
}

/* ---- Stats for achievements (all from live data) ---- */
$one = function (string $sql, array $p) use ($pdo): int {
    $s = $pdo->prepare($sql); $s->execute($p); return (int) $s->fetchColumn();
};
$totalDone   = $one('SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = "done"', [$userId]);
$totalTasks  = $one('SELECT COUNT(*) FROM tasks WHERE assigned_to = ?', [$userId]);
$overdueOpen = $one('SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status <> "done" AND due_date < CURDATE()', [$userId]);
$urgentDone  = $one('SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = "done" AND priority = "urgent"', [$userId]);
$projectCnt  = $one('SELECT COUNT(DISTINCT p.project_id) FROM projects p
                     LEFT JOIN project_members pm ON pm.project_id = p.project_id AND pm.user_id = ?
                     WHERE p.owner_id = ? OR pm.user_id IS NOT NULL', [$userId, $userId]);
$noteCnt     = $one('SELECT COUNT(*) FROM sticky_notes WHERE user_id = ?', [$userId]);
$commentCnt  = $one('SELECT COUNT(*) FROM task_comments WHERE user_id = ?', [$userId]);

// activity streak (consecutive days ending today or yesterday)
$dStmt = $pdo->prepare('SELECT DISTINCT DATE(created_at) d FROM activity_logs WHERE user_id = ? ORDER BY d DESC LIMIT 90');
$dStmt->execute([$userId]);
$days = array_column($dStmt->fetchAll(), 'd');
$daySet = array_flip($days);
$streak = 0;
$probe = new DateTimeImmutable('today');
if (!isset($daySet[$probe->format('Y-m-d')])) { $probe = $probe->modify('-1 day'); }
while (isset($daySet[$probe->format('Y-m-d')])) { $streak++; $probe = $probe->modify('-1 day'); }

/* ---- Achievement catalogue (current vs target) ---- */
$cleanSweep = ($totalTasks > 0 && $overdueOpen === 0) ? 1 : 0;
$defs = [
    ['id' => 'first',    'name' => 'First Steps',        'desc' => 'Complete your first task',      'icon' => 'bi-check-circle',    'tier' => 'bronze', 'cur' => $totalDone,   'tgt' => 1],
    ['id' => 'ten',      'name' => 'Getting It Done',     'desc' => 'Complete 10 tasks',             'icon' => 'bi-check2-all',      'tier' => 'silver', 'cur' => $totalDone,   'tgt' => 10],
    ['id' => 'fifty',    'name' => 'Centurion',          'desc' => 'Complete 50 tasks',             'icon' => 'bi-trophy',          'tier' => 'gold',   'cur' => $totalDone,   'tgt' => 50],
    ['id' => 'streak3',  'name' => 'On a Roll',          'desc' => 'Stay active 3 days in a row',   'icon' => 'bi-fire',            'tier' => 'bronze', 'cur' => $streak,      'tgt' => 3],
    ['id' => 'streak7',  'name' => 'Unstoppable',        'desc' => 'A 7-day activity streak',       'icon' => 'bi-lightning-charge','tier' => 'silver', 'cur' => $streak,      'tgt' => 7],
    ['id' => 'proj1',    'name' => 'Team Player',        'desc' => 'Be part of a project',          'icon' => 'bi-people',          'tier' => 'bronze', 'cur' => $projectCnt,  'tgt' => 1],
    ['id' => 'proj3',    'name' => 'Multitasker',        'desc' => 'Work across 3 projects',        'icon' => 'bi-diagram-3',       'tier' => 'silver', 'cur' => $projectCnt,  'tgt' => 3],
    ['id' => 'urgent',   'name' => 'Firefighter',        'desc' => 'Complete an urgent task',       'icon' => 'bi-exclamation-triangle', 'tier' => 'silver', 'cur' => $urgentDone, 'tgt' => 1],
    ['id' => 'clean',    'name' => 'Inbox Zero',         'desc' => 'No overdue tasks',              'icon' => 'bi-emoji-sunglasses','tier' => 'gold',   'cur' => $cleanSweep,  'tgt' => 1],
    ['id' => 'note',     'name' => 'Note Taker',         'desc' => 'Create a sticky note',          'icon' => 'bi-sticky',          'tier' => 'bronze', 'cur' => $noteCnt,     'tgt' => 1],
    ['id' => 'comment',  'name' => 'Communicator',       'desc' => 'Comment on a task',             'icon' => 'bi-chat-dots',       'tier' => 'bronze', 'cur' => $commentCnt,  'tgt' => 1],
];
$tierPts = ['bronze' => 10, 'silver' => 25, 'gold' => 50];
$points = 0; $earnedCount = 0;
foreach ($defs as &$d) {
    $d['earned'] = $d['cur'] >= $d['tgt'];
    $d['pct'] = min(100, (int) round($d['cur'] / $d['tgt'] * 100));
    if ($d['earned']) { $points += $tierPts[$d['tier']]; $earnedCount++; }
}
unset($d);
$level = (int) floor($points / 100) + 1;
$levelFloor = ($level - 1) * 100;
$levelPct = (int) round((($points - $levelFloor) / 100) * 100);

$pageTitle = 'Goals & Achievements — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

function render_goal(array $g): string {
    ob_start(); ?>
    <div class="goal-card<?= $g['done'] ? ' is-done' : '' ?>" data-id="<?= $g['goal_id'] ?>">
      <div class="goal-head">
        <span class="goal-title"><?= $g['done'] ? '<i class="bi bi-check-circle-fill"></i> ' : '' ?><?= htmlspecialchars($g['title']) ?></span>
        <button type="button" class="goal-del" aria-label="Delete goal"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="goal-bar"><div class="goal-bar-fill" style="width:<?= $g['pct'] ?>%"></div></div>
      <div class="goal-meta"><span><strong><?= $g['current'] ?></strong> / <?= $g['target'] ?></span>
        <span class="goal-period"><?= htmlspecialchars($g['period'] === 'all' ? 'all time' : 'this ' . $g['period']) ?></span></div>
    </div>
    <?php return ob_get_clean();
}
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="mb-4">
      <h2 class="page-title mb-1"><i class="bi bi-trophy"></i> <?= htmlspecialchars(t('page.goals_title')) ?></h2>
      <p class="text-muted mb-0"><?= htmlspecialchars(t('page.goals_sub')) ?></p>
    </div>

    <!-- Level / points banner -->
    <div class="app-card ach-level mb-3">
      <div class="ach-level-badge"><span><?= $level ?></span><small>LEVEL</small></div>
      <div class="ach-level-body">
        <div class="d-flex justify-content-between align-items-baseline">
          <strong><?= $points ?> points · <?= $earnedCount ?>/<?= count($defs) ?> badges</strong>
          <span class="text-muted small"><?= $points - $levelFloor ?>/100 to level <?= $level + 1 ?></span>
        </div>
        <div class="ach-level-bar"><div class="ach-level-fill" style="width:<?= $levelPct ?>%"></div></div>
      </div>
    </div>

    <div class="row g-3">
      <!-- Goals -->
      <div class="col-lg-5">
        <div class="app-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="card-heading mb-0"><?= htmlspecialchars(t('page.goals_your')) ?></h6>
            <button class="btn btn-primary btn-sm" id="goalAddToggle"><i class="bi bi-plus-lg"></i> <?= htmlspecialchars(t('page.goals_new')) ?></button>
          </div>

          <form id="goalForm" class="goal-form d-none">
            <input type="text" class="form-control form-control-sm mb-2" id="goalTitle" placeholder="Goal title (optional)" maxlength="150">
            <div class="row g-2">
              <div class="col-5"><select id="goalMetric" class="form-select form-select-sm">
                <option value="tasks_done">Complete tasks</option>
                <option value="tasks_created">Create tasks</option>
              </select></div>
              <div class="col-3"><input type="number" id="goalTarget" class="form-control form-control-sm" value="5" min="1" max="999" aria-label="Target"></div>
              <div class="col-4"><select id="goalPeriod" class="form-select form-select-sm">
                <option value="week">This week</option>
                <option value="month">This month</option>
                <option value="all">All time</option>
              </select></div>
            </div>
            <div class="d-flex gap-2 mt-2">
              <button type="submit" class="btn btn-primary btn-sm flex-fill">Add goal</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="goalCancel">Cancel</button>
            </div>
          </form>

          <div id="goalsList" class="goals-list<?= $goals ? '' : ' is-empty' ?>">
            <?php foreach ($goals as $g) echo render_goal($g); ?>
            <?php if (!$goals): ?>
              <div class="empty-state" id="goalsEmpty"><i class="bi bi-flag"></i>
                <div class="empty-state-title">No goals yet</div>
                <div class="empty-state-sub">Add a goal to start tracking progress.</div></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Achievements -->
      <div class="col-lg-7">
        <div class="app-card h-100">
          <h6 class="card-heading"><?= htmlspecialchars(t('page.goals_ach')) ?></h6>
          <div class="ach-grid">
            <?php foreach ($defs as $d): ?>
              <div class="ach-badge tier-<?= $d['tier'] ?><?= $d['earned'] ? ' earned' : ' locked' ?>"
                   title="<?= htmlspecialchars($d['name'] . ' — ' . $d['desc']) ?>">
                <div class="ach-icon"><i class="bi <?= $d['icon'] ?>"></i></div>
                <div class="ach-name"><?= htmlspecialchars($d['name']) ?></div>
                <div class="ach-desc"><?= htmlspecialchars($d['desc']) ?></div>
                <?php if ($d['earned']): ?>
                  <div class="ach-earned"><i class="bi bi-check-circle-fill"></i> Unlocked</div>
                <?php else: ?>
                  <div class="ach-progress"><div class="ach-progress-bar" style="width:<?= $d['pct'] ?>%"></div></div>
                  <div class="ach-progress-txt"><?= min($d['cur'], $d['tgt']) ?>/<?= $d['tgt'] ?></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script defer src="<?= APP_URL ?>/assets/js/goals.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
