<?php
/**
 * TaskNova — Admin: All Tasks (system-wide oversight)
 * Maps <- "admin/jobs.php". Read-only + delete. Admin role only.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_role(['admin']);

$flash = null;

// ---- Delete a task ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    if (($_POST['action'] ?? '') === 'delete') {
        $tid = (int) ($_POST['task_id'] ?? 0);
        $pdo->prepare('DELETE FROM tasks WHERE task_id = ?')->execute([$tid]);
        log_activity($pdo, (int) $_SESSION['user_id'], 'admin_task_deleted', "task #{$tid}");
        $flash = 'Task deleted.';
    }
    header('Location: ' . APP_URL . '/admin/tasks.php' . ($flash ? '?ok=1' : ''));
    exit;
}
if (isset($_GET['ok'])) { $flash = 'Task deleted.'; }

// ---- Filters (whitelisted, bound as params) ----
$allowedStatus   = ['todo', 'in_progress', 'review', 'done'];
$allowedPriority = ['low', 'medium', 'high', 'urgent'];
$statusFilter   = in_array($_GET['status'] ?? '', $allowedStatus, true) ? $_GET['status'] : '';
$priorityFilter = in_array($_GET['priority'] ?? '', $allowedPriority, true) ? $_GET['priority'] : '';

$sql =
   'SELECT t.*, p.project_name,
           ua.full_name AS assignee_name,
           uc.full_name AS creator_name
    FROM tasks t
    JOIN projects p        ON p.project_id  = t.project_id
    LEFT JOIN users ua     ON ua.user_id    = t.assigned_to
    LEFT JOIN users uc     ON uc.user_id    = t.created_by';
$where = [];
$params = [];
if ($statusFilter !== '')   { $where[] = 't.status = ?';   $params[] = $statusFilter; }
if ($priorityFilter !== '') { $where[] = 't.priority = ?'; $params[] = $priorityFilter; }
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY t.updated_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$totalTasks = (int) $pdo->query('SELECT COUNT(*) FROM tasks')->fetchColumn();

$pageTitle = 'All Tasks — Admin — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
      <h2 class="page-title mb-0">All tasks</h2>
      <a href="<?= APP_URL ?>/admin/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to admin</a>
    </div>
    <p class="text-muted mb-4">Every task across the workspace — <?= $totalTasks ?> total. Admin oversight, read-only.</p>

    <?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

    <!-- Filters -->
    <div class="app-card mb-3">
      <form method="GET" class="d-flex align-items-center gap-2 flex-wrap">
        <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
          <option value="">All statuses</option>
          <?php foreach ($allowedStatus as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="priority" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
          <option value="">All priorities</option>
          <?php foreach ($allowedPriority as $pr): ?>
            <option value="<?= $pr ?>" <?= $priorityFilter === $pr ? 'selected' : '' ?>><?= ucfirst($pr) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($statusFilter !== '' || $priorityFilter !== ''): ?>
          <a href="<?= APP_URL ?>/admin/tasks.php" class="btn btn-sm btn-link">Clear</a>
        <?php endif; ?>
      </form>
    </div>

    <div class="app-card">
      <div class="table-responsive">
        <table class="table app-table align-middle">
          <thead>
            <tr><th>Task</th><th>Project</th><th>Assignee</th><th>Created by</th><th>Priority</th><th>Status</th><th>Due</th><th class="text-end">Actions</th></tr>
          </thead>
          <tbody>
          <?php foreach ($tasks as $t): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($t['title']) ?></td>
              <td><?= htmlspecialchars($t['project_name']) ?></td>
              <td><?= htmlspecialchars($t['assignee_name'] ?? '—') ?></td>
              <td><?= htmlspecialchars($t['creator_name'] ?? '—') ?></td>
              <td><span class="badge-priority priority-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
              <td><span class="badge-status status-<?= $t['status'] ?>"><?= ucwords(str_replace('_', ' ', $t['status'])) ?></span></td>
              <td><?= $t['due_date'] ? date('M j, Y', strtotime($t['due_date'])) : '—' ?></td>
              <td class="text-end">
                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this task? This cannot be undone.');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="task_id" value="<?= (int) $t['task_id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" title="Delete task"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$tasks): ?>
            <tr><td colspan="8" class="empty-state"><i class="bi bi-check2-square"></i><div class="empty-state-title">No tasks found</div><div class="empty-state-sub">Nothing matches these filters.</div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
