<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

// Projects are loaded via AJAX (api/projects_list.php) for live search,
// filtering, and pagination — no page refresh.

$pageTitle = 'Projects — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h2 class="page-title"><?= htmlspecialchars(t('projects.heading')) ?></h2>
        <p class="text-muted mb-0"><?= htmlspecialchars(t('projects.subtitle')) ?></p>
      </div>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#projectModal"><i class="bi bi-plus-lg"></i> <?= htmlspecialchars(t('projects.new')) ?></button>
    </div>

    <!-- Live search + filter (AJAX, no refresh) -->
    <div class="app-card mb-3">
      <div class="row g-2">
        <div class="col-md-6">
          <input type="text" id="projectSearch" class="form-control" placeholder="<?= htmlspecialchars(t('projects.search_ph')) ?>">
        </div>
        <div class="col-md-3">
          <select id="projectStatus" class="form-select">
            <option value=""><?= htmlspecialchars(t('projects.all_statuses')) ?></option>
            <option value="active"><?= htmlspecialchars(t('projects.status_active')) ?></option>
            <option value="on_hold"><?= htmlspecialchars(t('projects.status_on_hold')) ?></option>
            <option value="completed"><?= htmlspecialchars(t('projects.status_completed')) ?></option>
            <option value="archived"><?= htmlspecialchars(t('projects.status_archived')) ?></option>
          </select>
        </div>
      </div>
    </div>

    <div class="row g-3" id="projectsGrid">
      <div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>
    </div>
    <nav><ul class="pagination justify-content-center mt-3" id="projectsPagination"></ul></nav>
  </div>
</div>

<div class="modal fade" id="projectModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="projectForm">
        <div class="modal-header">
          <h5 class="modal-title"><?= htmlspecialchars(t('projects.new')) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?= htmlspecialchars(t('projects.name_label')) ?></label>
            <input type="text" name="project_name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= htmlspecialchars(t('projects.desc_label')) ?></label>
            <textarea name="description" class="form-control" rows="3"></textarea>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label"><?= htmlspecialchars(t('projects.start_label')) ?></label>
              <input type="date" name="start_date" class="form-control">
            </div>
            <div class="col-6">
              <label class="form-label"><?= htmlspecialchars(t('projects.due_label')) ?></label>
              <input type="date" name="due_date" class="form-control">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= htmlspecialchars(t('common.cancel')) ?></button>
          <button type="submit" class="btn btn-primary"><?= htmlspecialchars(t('projects.create')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
window.PROJECTS_I18N = {
  tasksDone: <?= json_encode(t('projects.tasks_done', ['done' => '{done}', 'total' => '{total}'])) ?>,
  duePrefix: <?= json_encode(t('projects.due_prefix', ['date' => '{date}'])) ?>,
  noDueDate: <?= json_encode(t('common.no_due_date')) ?>,
  emptyTitle: <?= json_encode(t('projects.empty_title')) ?>,
  emptySub: <?= json_encode(t('projects.empty_sub')) ?>,
  loadFailed: <?= json_encode('Failed to load projects.') ?>,
  statusLabels: {
    active: <?= json_encode(t('projects.status_active')) ?>,
    on_hold: <?= json_encode(t('projects.status_on_hold')) ?>,
    completed: <?= json_encode(t('projects.status_completed')) ?>,
    archived: <?= json_encode(t('projects.status_archived')) ?>,
  },
};
</script>
<script defer src="<?= APP_URL ?>/assets/js/projects.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
