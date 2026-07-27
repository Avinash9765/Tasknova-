<?php
/**
 * TaskNova — Task detail + comments (team collaboration).
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$taskId = (int) ($_GET['id'] ?? 0);

// Fetch the task with access check (assignee, creator, owner, or member)
$stmt = $pdo->prepare(
    'SELECT t.*, p.project_name, ua.full_name AS assignee_name, uc.full_name AS creator_name
     FROM tasks t
     JOIN projects p ON p.project_id = t.project_id
     LEFT JOIN project_members pm ON pm.project_id = p.project_id
     LEFT JOIN users ua ON ua.user_id = t.assigned_to
     LEFT JOIN users uc ON uc.user_id = t.created_by
     WHERE t.task_id = ? AND (t.assigned_to = ? OR t.created_by = ? OR p.owner_id = ? OR pm.user_id = ?)
     LIMIT 1'
);
$stmt->execute([$taskId, $userId, $userId, $userId, $userId]);
$task = $stmt->fetch();

if (!$task) {
    http_response_code(404);
    $pageTitle = 'Task not found — TaskNova';
    require_once __DIR__ . '/../includes/header.php';
    require_once __DIR__ . '/../includes/navbar.php';
    echo '<div class="app-shell"><div class="container-fluid px-4 py-5"><div class="empty-state"><i class="bi bi-question-circle"></i><div class="empty-state-title">Task not found</div><div class="empty-state-sub">It may have been deleted, or you don\'t have access.</div><a href="' . APP_URL . '/tasks/index.php" class="btn btn-primary btn-sm mt-3">Back to tasks</a></div></div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = htmlspecialchars($task['title']) . ' — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <a href="<?= APP_URL ?>/tasks/index.php" class="btn btn-outline-secondary btn-sm mb-3"><i class="bi bi-arrow-left"></i> Back to tasks</a>

    <div class="row g-3">
      <!-- Task detail -->
      <div class="col-lg-5">
        <div class="app-card">
          <h4 class="mb-2"><?= htmlspecialchars($task['title']) ?></h4>
          <div class="d-flex gap-2 mb-3 flex-wrap">
            <span class="badge-priority priority-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span>
            <span class="badge-status status-<?= $task['status'] ?>"><?= ucwords(str_replace('_', ' ', $task['status'])) ?></span>
          </div>
          <?php if (!empty($task['description'])): ?>
            <p class="text-muted" style="white-space:pre-wrap"><?= htmlspecialchars($task['description']) ?></p>
          <?php endif; ?>
          <hr>
          <dl class="row small mb-0">
            <dt class="col-5 text-muted">Project</dt><dd class="col-7"><?= htmlspecialchars($task['project_name']) ?></dd>
            <dt class="col-5 text-muted">Assignee</dt><dd class="col-7"><?= htmlspecialchars($task['assignee_name'] ?? '—') ?></dd>
            <dt class="col-5 text-muted">Created by</dt><dd class="col-7"><?= htmlspecialchars($task['creator_name'] ?? '—') ?></dd>
            <dt class="col-5 text-muted">Due date</dt><dd class="col-7"><?= $task['due_date'] ? date('M j, Y', strtotime($task['due_date'])) : '—' ?></dd>
          </dl>
          <?php if (!empty($task['attachment'])): ?>
            <a href="<?= APP_URL . '/' . htmlspecialchars($task['attachment']) ?>" class="btn btn-outline-secondary btn-sm mt-3" target="_blank"><i class="bi bi-paperclip"></i> Attachment</a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Comments thread -->
      <div class="col-lg-7">
        <div class="app-card">
          <h6 class="card-heading mb-3"><i class="bi bi-chat-left-text"></i> Comments</h6>
          <div id="commentThread" class="comment-thread">
            <div class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm text-primary"></div></div>
          </div>
          <form id="commentForm" class="comment-form mt-3">
            <textarea id="commentBody" class="form-control" rows="2" placeholder="Write a comment…" required></textarea>
            <button type="submit" class="btn btn-primary mt-2"><i class="bi bi-send"></i> Comment</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>window.TASK_ID = <?= $taskId ?>;</script>
<script defer src="<?= APP_URL ?>/assets/js/comments.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
