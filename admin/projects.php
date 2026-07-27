<?php
/**
 * TaskNova — Admin: All Projects (system-wide oversight)
 * Maps <- "admin/courses.php". Read-only + delete. Admin role only.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_role(['admin']);

$flash = null;

// ---- Delete a project (cascades to its tasks + members) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    if (($_POST['action'] ?? '') === 'delete') {
        $pid = (int) ($_POST['project_id'] ?? 0);
        $pdo->prepare('DELETE FROM projects WHERE project_id = ?')->execute([$pid]);
        log_activity($pdo, (int) $_SESSION['user_id'], 'admin_project_deleted', "project #{$pid}");
        $flash = 'Project deleted.';
    }
    header('Location: ' . APP_URL . '/admin/projects.php' . ($flash ? '?ok=1' : ''));
    exit;
}
if (isset($_GET['ok'])) { $flash = 'Project deleted.'; }

// ---- Status filter ----
$allowedStatuses = ['active', 'on_hold', 'completed', 'archived'];
$statusFilter = in_array($_GET['status'] ?? '', $allowedStatuses, true) ? $_GET['status'] : '';

$sql =
   'SELECT p.*, u.full_name AS owner_name,
           (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id) AS task_count,
           (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id AND t.status = "done") AS done_count,
           (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.project_id) AS member_count
    FROM projects p
    LEFT JOIN users u ON u.user_id = p.owner_id';
$params = [];
if ($statusFilter !== '') { $sql .= ' WHERE p.status = ?'; $params[] = $statusFilter; }
$sql .= ' ORDER BY p.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

$totalProjects = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();

$pageTitle = 'All Projects — Admin — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
      <h2 class="page-title mb-0">All projects</h2>
      <a href="<?= APP_URL ?>/admin/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to admin</a>
    </div>
    <p class="text-muted mb-4">Every project across the workspace — <?= $totalProjects ?> total. Admin oversight, read-only.</p>

    <?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

    <!-- Status filter -->
    <div class="app-card mb-3">
      <form method="GET" class="d-flex align-items-center gap-2 flex-wrap">
        <label class="form-label mb-0 me-1 fw-semibold small">Status</label>
        <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
          <option value="">All statuses</option>
          <?php foreach ($allowedStatuses as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($statusFilter !== ''): ?><a href="<?= APP_URL ?>/admin/projects.php" class="btn btn-sm btn-link">Clear</a><?php endif; ?>
      </form>
    </div>

    <div class="app-card">
      <div class="table-responsive">
        <table class="table app-table align-middle">
          <thead>
            <tr><th>Project</th><th>Owner</th><th>Members</th><th>Progress</th><th>Status</th><th>Due</th><th class="text-end">Actions</th></tr>
          </thead>
          <tbody>
          <?php foreach ($projects as $p):
            $pct = $p['task_count'] > 0 ? round(($p['done_count'] / $p['task_count']) * 100) : 0; ?>
            <tr>
              <td>
                <div class="fw-semibold"><?= htmlspecialchars($p['project_name']) ?></div>
                <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth($p['description'] ?? '', 0, 60, '…')) ?></div>
              </td>
              <td><?= htmlspecialchars($p['owner_name'] ?? '—') ?></td>
              <td><?= (int) $p['member_count'] ?></td>
              <td style="min-width:140px">
                <div class="progress mb-1" style="height:6px"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div>
                <span class="small text-muted"><?= (int) $p['done_count'] ?>/<?= (int) $p['task_count'] ?> tasks · <?= $pct ?>%</span>
              </td>
              <td><span class="badge-status status-<?= $p['status'] === 'active' ? 'in_progress' : ($p['status'] === 'completed' ? 'done' : 'todo') ?>"><?= ucfirst(str_replace('_', ' ', $p['status'])) ?></span></td>
              <td><?= $p['due_date'] ? date('M j, Y', strtotime($p['due_date'])) : '—' ?></td>
              <td class="text-end">
                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this project? Its tasks and members are removed too. This cannot be undone.');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="project_id" value="<?= (int) $p['project_id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" title="Delete project"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$projects): ?>
            <tr><td colspan="7" class="empty-state"><i class="bi bi-kanban"></i><div class="empty-state-title">No projects found</div><div class="empty-state-sub">Nothing matches this filter.</div></td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
