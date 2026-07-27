<?php
/**
 * TaskNova — Activity Timeline
 * A chronological feed from the activity_logs table.
 * Admins see workspace-wide activity; members see their own.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$user    = current_user();
$userId  = (int) $_SESSION['user_id'];
$isAdmin = (($user['role_name'] ?? '') === 'admin');

if ($isAdmin) {
    $stmt = $pdo->query(
        'SELECT a.*, u.full_name FROM activity_logs a
         LEFT JOIN users u ON u.user_id = a.user_id
         ORDER BY a.created_at DESC LIMIT 100'
    );
} else {
    $stmt = $pdo->prepare(
        'SELECT a.*, u.full_name FROM activity_logs a
         LEFT JOIN users u ON u.user_id = a.user_id
         WHERE a.user_id = ? ORDER BY a.created_at DESC LIMIT 100'
    );
    $stmt->execute([$userId]);
}
$logs = $stmt->fetchAll();

// Map action keys -> icon + colour + human label
function activity_meta(string $action): array {
    $map = [
        'login_success'        => ['bi-box-arrow-in-right', 'teal',   'signed in'],
        'login_failed'         => ['bi-shield-exclamation', 'rose',   'failed sign-in'],
        'logout'               => ['bi-box-arrow-right',     'slate',  'signed out'],
        'register_attempt'     => ['bi-person-plus',         'indigo', 'registered'],
        'email_verified'       => ['bi-patch-check',         'teal',   'verified email'],
        'password_reset'       => ['bi-key',                 'amber',  'reset password'],
        'password_changed'     => ['bi-key',                 'amber',  'changed password'],
        'task_created'         => ['bi-check2-square',       'indigo', 'created a task'],
        'project_created'      => ['bi-diagram-3',           'indigo', 'created a project'],
        'role_updated'         => ['bi-person-gear',         'violet', 'updated a role'],
        'status_toggled'       => ['bi-toggle-on',           'amber',  'changed account status'],
        'admin_project_deleted'=> ['bi-trash',               'rose',   'deleted a project'],
        'admin_task_deleted'   => ['bi-trash',               'rose',   'deleted a task'],
    ];
    return $map[$action] ?? ['bi-dot', 'slate', str_replace('_', ' ', $action)];
}

function time_ago(string $ts): string {
    $diff = time() - strtotime($ts);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . 'm ago';
    if ($diff < 86400)  return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j', strtotime($ts));
}

$pageTitle = 'Activity — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <h2 class="page-title mb-1"><?= htmlspecialchars(t('page.activity_title')) ?></h2>
    <p class="text-muted mb-4"><?= $isAdmin ? 'Everything happening across the workspace.' : 'Your recent account and task activity.' ?></p>

    <div class="app-card" style="max-width:760px">
      <?php if (!$logs): ?>
        <div class="empty-state"><i class="bi bi-clock-history"></i>
          <div class="empty-state-title">No activity yet</div>
          <div class="empty-state-sub">Actions you take will appear here.</div></div>
      <?php else: ?>
        <ul class="timeline">
          <?php foreach ($logs as $log):
            [$icon, $color, $label] = activity_meta($log['action']); ?>
            <li class="timeline-item">
              <span class="timeline-ic tl-<?= $color ?>"><i class="bi <?= $icon ?>"></i></span>
              <div class="timeline-body">
                <div class="timeline-text">
                  <strong><?= htmlspecialchars($log['full_name'] ?? 'Someone') ?></strong>
                  <?= htmlspecialchars($label) ?>
                  <?php if (!empty($log['details'])): ?><span class="timeline-detail">· <?= htmlspecialchars($log['details']) ?></span><?php endif; ?>
                </div>
                <div class="timeline-time"><i class="bi bi-clock"></i> <?= time_ago($log['created_at']) ?></div>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
