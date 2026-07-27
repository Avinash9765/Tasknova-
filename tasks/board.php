<?php
/**
 * TaskNova — Kanban Board (drag-and-drop task board)
 * Tasks assigned to the user, grouped into status columns.
 * Dragging a card updates its status via api/task_crud.php (set_status).
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare(
    'SELECT t.*, p.project_name FROM tasks t
     JOIN projects p ON p.project_id = t.project_id
     WHERE t.assigned_to = ? ORDER BY t.updated_at DESC'
);
$stmt->execute([$userId]);
$tasks = $stmt->fetchAll();

// Group into columns
$columns = [
    'todo'        => ['label' => t('tasks.status_todo'),        'tasks' => []],
    'in_progress' => ['label' => t('tasks.status_in_progress'), 'tasks' => []],
    'review'      => ['label' => t('tasks.status_review'),      'tasks' => []],
    'done'        => ['label' => t('tasks.status_done'),        'tasks' => []],
];
foreach ($tasks as $tk) {
    if (isset($columns[$tk['status']])) $columns[$tk['status']]['tasks'][] = $tk;
}

$pageTitle = 'Board — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h2 class="page-title mb-0">Board</h2>
        <p class="text-muted mb-0">Drag a task between columns to change its status.</p>
      </div>
      <a href="<?= APP_URL ?>/tasks/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> List view</a>
    </div>

    <div class="kanban" id="kanban">
      <?php foreach ($columns as $key => $col): ?>
        <div class="kanban-col" data-status="<?= $key ?>">
          <div class="kanban-col-head">
            <span class="kanban-col-title"><span class="kanban-dot dot-<?= $key ?>"></span> <?= htmlspecialchars($col['label']) ?></span>
            <span class="kanban-count"><?= count($col['tasks']) ?></span>
          </div>
          <div class="kanban-col-body" data-status="<?= $key ?>">
            <?php foreach ($col['tasks'] as $tk): ?>
              <article class="kanban-card" draggable="true" data-task-id="<?= (int) $tk['task_id'] ?>">
                <div class="kanban-card-title"><?= htmlspecialchars($tk['title']) ?></div>
                <div class="kanban-card-meta">
                  <span class="badge-priority priority-<?= $tk['priority'] ?>"><?= ucfirst($tk['priority']) ?></span>
                  <span class="kanban-project"><i class="bi bi-diagram-3"></i> <?= htmlspecialchars($tk['project_name']) ?></span>
                </div>
                <div class="kanban-card-foot">
                  <span><i class="bi bi-calendar3"></i> <?= $tk['due_date'] ? date('M j', strtotime($tk['due_date'])) : '—' ?></span>
                </div>
              </article>
            <?php endforeach; ?>
            <div class="kanban-empty">Drop tasks here</div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script defer src="<?= APP_URL ?>/assets/js/kanban.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
