<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_role(['admin']);

$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$projectCount = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$taskCount = (int) $pdo->query('SELECT COUNT(*) FROM tasks')->fetchColumn();
$verifiedCount = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_verified=1')->fetchColumn();

$users = $pdo->query(
    'SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id ORDER BY u.created_at DESC'
)->fetchAll();

$pageTitle = 'Admin Panel — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <h2 class="page-title mb-1"><?= htmlspecialchars(t('admin.heading')) ?></h2>
    <p class="text-muted mb-3"><?= htmlspecialchars(t('admin.subtitle')) ?></p>

    <div class="d-flex gap-2 flex-wrap mb-4">
      <a href="<?= APP_URL ?>/admin/analytics.php" class="btn btn-primary btn-sm"><i class="bi bi-graph-up-arrow"></i> Analytics</a>
      <a href="<?= APP_URL ?>/admin/projects.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-kanban"></i> All projects</a>
      <a href="<?= APP_URL ?>/admin/tasks.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-check2-square"></i> All tasks</a>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="stat-card"><div class="stat-icon bg-indigo"><i class="bi bi-people"></i></div>
          <div><div class="stat-value"><?= $userCount ?></div><div class="stat-label"><?= htmlspecialchars(t('admin.total_users')) ?></div></div></div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="stat-card"><div class="stat-icon bg-teal"><i class="bi bi-patch-check"></i></div>
          <div><div class="stat-value"><?= $verifiedCount ?></div><div class="stat-label"><?= htmlspecialchars(t('admin.verified')) ?></div></div></div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="stat-card"><div class="stat-icon bg-amber"><i class="bi bi-folder2-open"></i></div>
          <div><div class="stat-value"><?= $projectCount ?></div><div class="stat-label"><?= htmlspecialchars(t('admin.projects')) ?></div></div></div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="stat-card"><div class="stat-icon bg-rose"><i class="bi bi-list-task"></i></div>
          <div><div class="stat-value"><?= $taskCount ?></div><div class="stat-label"><?= htmlspecialchars(t('admin.tasks')) ?></div></div></div>
      </div>
    </div>

    <div class="app-card">
      <h6 class="card-heading"><?= htmlspecialchars(t('admin.user_mgmt')) ?></h6>
      <div class="table-responsive">
        <table class="table app-table align-middle">
          <thead><tr><th><?= htmlspecialchars(t('admin.col_user')) ?></th><th><?= htmlspecialchars(t('admin.col_email')) ?></th><th><?= htmlspecialchars(t('admin.col_role')) ?></th><th><?= htmlspecialchars(t('admin.col_status')) ?></th><th><?= htmlspecialchars(t('admin.col_verified')) ?></th><th><?= htmlspecialchars(t('admin.col_joined')) ?></th><th class="text-end"><?= htmlspecialchars(t('admin.col_actions')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
            <tr data-user-id="<?= $u['user_id'] ?>">
              <td><img src="<?= APP_URL . '/' . htmlspecialchars($u['avatar']) ?>" class="avatar-sm me-2"><?= htmlspecialchars($u['full_name']) ?></td>
              <td><?= htmlspecialchars($u['email']) ?></td>
              <td>
                <select class="form-select form-select-sm role-select" data-user-id="<?= $u['user_id'] ?>">
                  <option value="admin" <?= $u['role_name']==='admin'?'selected':'' ?>><?= htmlspecialchars(t('admin.role_admin')) ?></option>
                  <option value="manager" <?= $u['role_name']==='manager'?'selected':'' ?>><?= htmlspecialchars(t('admin.role_manager')) ?></option>
                  <option value="member" <?= $u['role_name']==='member'?'selected':'' ?>><?= htmlspecialchars(t('admin.role_member')) ?></option>
                </select>
              </td>
              <td><span class="badge-status status-<?= $u['status']==='active'?'done':'urgent' ?>"><?= $u['status']==='active' ? htmlspecialchars(t('admin.status_active')) : htmlspecialchars(t('admin.status_suspended')) ?></span></td>
              <td><?= $u['is_verified'] ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' ?></td>
              <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
              <td class="text-end">
                <button class="btn btn-sm btn-outline-danger toggle-status-btn" data-user-id="<?= $u['user_id'] ?>" data-status="<?= $u['status'] ?>">
                  <?= $u['status'] === 'active' ? htmlspecialchars(t('admin.suspend')) : htmlspecialchars(t('admin.reactivate')) ?>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script defer src="<?= APP_URL ?>/assets/js/admin.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
