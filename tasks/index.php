<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$projectsStmt = $pdo->prepare(
    'SELECT DISTINCT p.project_id, p.project_name FROM projects p
     LEFT JOIN project_members pm ON pm.project_id = p.project_id
     WHERE p.owner_id=? OR pm.user_id=? ORDER BY p.project_name'
);
$projectsStmt->execute([$userId, $userId]);
$myProjects = $projectsStmt->fetchAll();

$pageTitle = 'Tasks — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h2 class="page-title"><?= htmlspecialchars(t('tasks.heading')) ?></h2>
        <p class="text-muted mb-0"><?= htmlspecialchars(t('tasks.subtitle')) ?></p>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" id="exportCsvBtn"><i class="bi bi-download"></i> <?= htmlspecialchars(t('tasks.export_csv')) ?></button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#taskModal" id="newTaskBtn"><i class="bi bi-plus-lg"></i> <?= htmlspecialchars(t('tasks.new')) ?></button>
      </div>
    </div>

    <div class="app-card mb-3">
      <div class="row g-2">
        <div class="col-md-4">
          <input type="text" id="searchInput" class="form-control" placeholder="<?= htmlspecialchars(t('tasks.search_ph')) ?>">
        </div>
        <div class="col-6 col-md-2">
          <select id="filterStatus" class="form-select">
            <option value=""><?= htmlspecialchars(t('tasks.all_statuses')) ?></option>
            <option value="todo"><?= htmlspecialchars(t('tasks.status_todo')) ?></option>
            <option value="in_progress"><?= htmlspecialchars(t('tasks.status_in_progress')) ?></option>
            <option value="review"><?= htmlspecialchars(t('tasks.status_review')) ?></option>
            <option value="done"><?= htmlspecialchars(t('tasks.status_done')) ?></option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select id="filterPriority" class="form-select">
            <option value=""><?= htmlspecialchars(t('tasks.all_priorities')) ?></option>
            <option value="low"><?= htmlspecialchars(t('tasks.priority_low')) ?></option>
            <option value="medium"><?= htmlspecialchars(t('tasks.priority_medium')) ?></option>
            <option value="high"><?= htmlspecialchars(t('tasks.priority_high')) ?></option>
            <option value="urgent"><?= htmlspecialchars(t('tasks.priority_urgent')) ?></option>
          </select>
        </div>
        <div class="col-md-4">
          <select id="filterProject" class="form-select">
            <option value=""><?= htmlspecialchars(t('tasks.all_projects')) ?></option>
            <?php foreach ($myProjects as $p): ?>
              <option value="<?= $p['project_id'] ?>"><?= htmlspecialchars($p['project_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>

    <div class="app-card">
      <div class="table-responsive">
        <table class="table app-table align-middle">
          <thead>
            <tr>
              <th><?= htmlspecialchars(t('tasks.col_title')) ?></th><th><?= htmlspecialchars(t('tasks.col_project')) ?></th><th><?= htmlspecialchars(t('tasks.col_priority')) ?></th><th><?= htmlspecialchars(t('tasks.col_status')) ?></th><th><?= htmlspecialchars(t('tasks.col_due')) ?></th><th class="text-end"><?= htmlspecialchars(t('tasks.col_actions')) ?></th>
            </tr>
          </thead>
          <tbody id="tasksTableBody">
            <tr><td colspan="6" class="text-center py-5"><div class="spinner-border text-primary"></div></td></tr>
          </tbody>
        </table>
      </div>
      <nav><ul class="pagination justify-content-center mt-3" id="tasksPagination"></ul></nav>
    </div>

  </div>
</div>

<!-- Task Create/Edit Modal -->
<div class="modal fade" id="taskModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="taskForm" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title" id="taskModalTitle"><?= htmlspecialchars(t('tasks.new')) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="task_id" id="task_id">
          <div class="mb-3">
            <label class="form-label"><?= htmlspecialchars(t('tasks.title_label')) ?></label>
            <input type="text" name="title" id="title" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= htmlspecialchars(t('tasks.desc_label')) ?></label>
            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label"><?= htmlspecialchars(t('tasks.project_label')) ?></label>
              <select name="project_id" id="project_id" class="form-select" required>
                <?php foreach ($myProjects as $p): ?>
                  <option value="<?= $p['project_id'] ?>"><?= htmlspecialchars($p['project_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label"><?= htmlspecialchars(t('tasks.due_label')) ?></label>
              <input type="date" name="due_date" id="due_date" class="form-control">
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label"><?= htmlspecialchars(t('tasks.priority_label')) ?></label>
              <select name="priority" id="priority" class="form-select">
                <option value="low"><?= htmlspecialchars(t('tasks.priority_low')) ?></option>
                <option value="medium" selected><?= htmlspecialchars(t('tasks.priority_medium')) ?></option>
                <option value="high"><?= htmlspecialchars(t('tasks.priority_high')) ?></option>
                <option value="urgent"><?= htmlspecialchars(t('tasks.priority_urgent')) ?></option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label"><?= htmlspecialchars(t('tasks.status_label')) ?></label>
              <select name="status" id="status" class="form-select">
                <option value="todo"><?= htmlspecialchars(t('tasks.status_todo')) ?></option>
                <option value="in_progress"><?= htmlspecialchars(t('tasks.status_in_progress')) ?></option>
                <option value="review"><?= htmlspecialchars(t('tasks.status_review')) ?></option>
                <option value="done"><?= htmlspecialchars(t('tasks.status_done')) ?></option>
              </select>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label"><?= htmlspecialchars(t('tasks.attachment')) ?></label>
            <input type="file" name="attachment" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= htmlspecialchars(t('common.cancel')) ?></button>
          <button type="submit" class="btn btn-primary"><?= htmlspecialchars(t('tasks.save_task')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
window.TASKS_I18N = {
  statusLabels: {
    todo: <?= json_encode(t('tasks.status_todo')) ?>,
    in_progress: <?= json_encode(t('tasks.status_in_progress')) ?>,
    review: <?= json_encode(t('tasks.status_review')) ?>,
    done: <?= json_encode(t('tasks.status_done')) ?>,
  },
  priorityLabels: {
    low: <?= json_encode(t('tasks.priority_low')) ?>,
    medium: <?= json_encode(t('tasks.priority_medium')) ?>,
    high: <?= json_encode(t('tasks.priority_high')) ?>,
    urgent: <?= json_encode(t('tasks.priority_urgent')) ?>,
  },
  noDueDate: <?= json_encode('—') ?>,
  emptyTitle: <?= json_encode(t('tasks.empty_title')) ?>,
  emptySub: <?= json_encode(t('tasks.empty_sub')) ?>,
  loadFailed: <?= json_encode(t('tasks.load_failed')) ?>,
  couldNotLoad: <?= json_encode(t('tasks.could_not_load')) ?>,
  confirmDelete: <?= json_encode(t('tasks.confirm_delete')) ?>,
  newTask: <?= json_encode(t('tasks.new')) ?>,
  editTask: <?= json_encode(t('tasks.edit_task')) ?>,
};
</script>
<script defer src="<?= APP_URL ?>/assets/js/tasks.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
