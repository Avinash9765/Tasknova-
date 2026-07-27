<?php
/**
 * TaskNova — PDF / Print Reports.
 * A print-optimized report of the signed-in user's work. Uses the
 * browser's native "Save as PDF" (window.print) — no PDF library needed.
 * Scope: all tasks the user can see (owner / member / assignee / creator),
 * optionally narrowed to one project via ?project_id=.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$me     = current_user();
$projectFilter = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;

/* --- Projects this user can see (for the picker + rollup) --- */
$pstmt = $pdo->prepare(
    'SELECT DISTINCT p.project_id, p.project_name, p.status
     FROM projects p
     LEFT JOIN project_members pm ON pm.project_id = p.project_id AND pm.user_id = ?
     WHERE p.owner_id = ? OR pm.user_id IS NOT NULL
     ORDER BY p.project_name'
);
$pstmt->execute([$userId, $userId]);
$projects = $pstmt->fetchAll();
$visibleIds = array_column($projects, 'project_id');

// If a project filter was requested but isn't visible, ignore it.
if ($projectFilter && !in_array($projectFilter, array_map('intval', $visibleIds), true)) {
    $projectFilter = 0;
}
$scopeName = 'Workspace';
if ($projectFilter) {
    foreach ($projects as $p) { if ((int) $p['project_id'] === $projectFilter) { $scopeName = $p['project_name']; } }
}

/* --- Tasks in scope --- */
$sql = 'SELECT t.task_id, t.title, t.status, t.priority, t.due_date, t.created_at,
               p.project_id, p.project_name, u.full_name AS assignee
        FROM tasks t
        JOIN projects p ON p.project_id = t.project_id
        LEFT JOIN users u ON u.user_id = t.assigned_to
        WHERE (t.assigned_to = ? OR t.created_by = ? OR p.owner_id = ?
               OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.project_id AND pm.user_id = ?))';
$args = [$userId, $userId, $userId, $userId];
if ($projectFilter) { $sql .= ' AND t.project_id = ?'; $args[] = $projectFilter; }
$sql .= " ORDER BY p.project_name, FIELD(t.status,'todo','in_progress','review','done'),
          FIELD(t.priority,'urgent','high','medium','low'), t.due_date IS NULL, t.due_date";
$tstmt = $pdo->prepare($sql);
$tstmt->execute($args);
$tasks = $tstmt->fetchAll();

/* --- Aggregate stats --- */
$today = date('Y-m-d');
$total = count($tasks);
$byStatus   = ['todo' => 0, 'in_progress' => 0, 'review' => 0, 'done' => 0];
$byPriority = ['urgent' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];
$overdue = 0;
$perProject = []; // project_name => ['total'=>, 'done'=>]
foreach ($tasks as $t) {
    $byStatus[$t['status']]     = ($byStatus[$t['status']] ?? 0) + 1;
    $byPriority[$t['priority']] = ($byPriority[$t['priority']] ?? 0) + 1;
    if ($t['due_date'] && $t['due_date'] < $today && $t['status'] !== 'done') { $overdue++; }
    $pn = $t['project_name'];
    if (!isset($perProject[$pn])) { $perProject[$pn] = ['total' => 0, 'done' => 0]; }
    $perProject[$pn]['total']++;
    if ($t['status'] === 'done') { $perProject[$pn]['done']++; }
}
$done = $byStatus['done'];
$completion = $total > 0 ? round(($done / $total) * 100) : 0;

$pageTitle = 'Report — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

function rep_status_label(string $s): string { return ucwords(str_replace('_', ' ', $s)); }
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">

    <!-- Controls (not printed) -->
    <div class="report-controls d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <h2 class="page-title mb-1"><?= htmlspecialchars(t('page.reports_title')) ?></h2>
        <p class="text-muted mb-0"><?= htmlspecialchars(t('page.reports_sub')) ?></p>
      </div>
      <form method="get" class="d-flex flex-wrap align-items-end gap-2">
        <div>
          <label class="form-label small mb-1"><?= htmlspecialchars(t('page.reports_scope')) ?></label>
          <select name="project_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:220px">
            <option value="0"<?= $projectFilter === 0 ? ' selected' : '' ?>><?= htmlspecialchars(t('page.reports_workspace')) ?></option>
            <?php foreach ($projects as $p): ?>
              <option value="<?= (int) $p['project_id'] ?>"<?= $projectFilter === (int) $p['project_id'] ? ' selected' : '' ?>>
                <?= htmlspecialchars($p['project_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-download"></i> <?= htmlspecialchars(t('page.reports_save')) ?></button>
      </form>
    </div>

    <!-- ============ THE REPORT DOCUMENT ============ -->
    <div class="report-doc app-card" id="reportDoc">

      <header class="report-head">
        <div class="report-brand"><span class="report-glyph">◆</span> TaskNova</div>
        <div class="report-meta">
          <div class="report-title"><?= htmlspecialchars($scopeName) ?> Report</div>
          <div class="report-sub">
            Prepared for <?= htmlspecialchars($me['full_name'] ?? 'User') ?> ·
            <?= date('F j, Y \a\t g:i A') ?>
          </div>
        </div>
      </header>

      <!-- KPIs -->
      <section class="report-kpis">
        <div class="report-kpi"><div class="rk-value"><?= $total ?></div><div class="rk-label">Total tasks</div></div>
        <div class="report-kpi"><div class="rk-value"><?= $done ?></div><div class="rk-label">Completed</div></div>
        <div class="report-kpi"><div class="rk-value"><?= $byStatus['in_progress'] ?></div><div class="rk-label">In progress</div></div>
        <div class="report-kpi"><div class="rk-value <?= $overdue ? 'rk-danger' : '' ?>"><?= $overdue ?></div><div class="rk-label">Overdue</div></div>
        <div class="report-kpi"><div class="rk-value"><?= $completion ?>%</div><div class="rk-label">Completion</div></div>
      </section>

      <div class="report-progress">
        <div class="report-progress-bar" style="width:<?= $completion ?>%"></div>
      </div>

      <!-- Breakdown tables -->
      <div class="report-cols">
        <section>
          <h4 class="report-h"><?= htmlspecialchars(t('page.rep_by_status')) ?></h4>
          <table class="report-table">
            <?php foreach ($byStatus as $s => $n): ?>
              <tr>
                <td><span class="badge-status status-<?= $s ?>"><?= rep_status_label($s) ?></span></td>
                <td class="rt-num"><?= $n ?></td>
                <td class="rt-pct"><?= $total ? round($n / $total * 100) : 0 ?>%</td>
              </tr>
            <?php endforeach; ?>
          </table>
        </section>
        <section>
          <h4 class="report-h"><?= htmlspecialchars(t('page.rep_by_priority')) ?></h4>
          <table class="report-table">
            <?php foreach ($byPriority as $pr => $n): ?>
              <tr>
                <td><span class="badge-priority priority-<?= $pr ?>"><?= ucfirst($pr) ?></span></td>
                <td class="rt-num"><?= $n ?></td>
                <td class="rt-pct"><?= $total ? round($n / $total * 100) : 0 ?>%</td>
              </tr>
            <?php endforeach; ?>
          </table>
        </section>
      </div>

      <?php if (!$projectFilter && count($perProject) > 1): ?>
        <section class="report-section">
          <h4 class="report-h"><?= htmlspecialchars(t('page.rep_projects')) ?></h4>
          <table class="report-table report-table-full">
            <thead><tr><th>Project</th><th class="rt-num">Done</th><th class="rt-num">Total</th><th class="rt-num">Progress</th></tr></thead>
            <tbody>
              <?php foreach ($perProject as $name => $agg): $pct = $agg['total'] ? round($agg['done'] / $agg['total'] * 100) : 0; ?>
                <tr>
                  <td><?= htmlspecialchars($name) ?></td>
                  <td class="rt-num"><?= $agg['done'] ?></td>
                  <td class="rt-num"><?= $agg['total'] ?></td>
                  <td class="rt-num"><?= $pct ?>%</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </section>
      <?php endif; ?>

      <!-- Full task list -->
      <section class="report-section">
        <h4 class="report-h">Task detail (<?= $total ?>)</h4>
        <?php if (!$tasks): ?>
          <p class="text-muted">No tasks in this scope.</p>
        <?php else: ?>
          <table class="report-table report-table-full">
            <thead>
              <tr><th>Task</th><?php if (!$projectFilter): ?><th>Project</th><?php endif; ?><th>Assignee</th><th>Priority</th><th>Status</th><th>Due</th></tr>
            </thead>
            <tbody>
              <?php foreach ($tasks as $t): ?>
                <tr>
                  <td><?= htmlspecialchars($t['title']) ?></td>
                  <?php if (!$projectFilter): ?><td><?= htmlspecialchars($t['project_name']) ?></td><?php endif; ?>
                  <td><?= htmlspecialchars($t['assignee'] ?? '—') ?></td>
                  <td><span class="badge-priority priority-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
                  <td><span class="badge-status status-<?= $t['status'] ?>"><?= rep_status_label($t['status']) ?></span></td>
                  <td class="<?= ($t['due_date'] && $t['due_date'] < $today && $t['status'] !== 'done') ? 'rt-overdue' : '' ?>">
                    <?= $t['due_date'] ? date('M j, Y', strtotime($t['due_date'])) : '—' ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </section>

      <footer class="report-foot">
        Generated by TaskNova · <?= date('Y-m-d H:i') ?> · This report reflects tasks visible to <?= htmlspecialchars($me['full_name'] ?? 'the current user') ?>.
      </footer>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
