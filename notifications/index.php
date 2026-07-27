<?php
/**
 * TaskNova — Notifications Center (full page).
 * Lists all of the user's notifications; mark-one, mark-all, clear-all.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 200');
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();
$unread = 0;
foreach ($notifications as $n) { if (!$n['is_read']) $unread++; }

function notif_time_ago(string $ts): string {
    $diff = time() - strtotime($ts);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . 'm ago';
    if ($diff < 86400)  return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j', strtotime($ts));
}

$pageTitle = 'Notifications — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h2 class="page-title mb-0"><?= htmlspecialchars(t('page.notif_title')) ?></h2>
        <p class="text-muted mb-0"><span id="ncUnread"><?= $unread ?></span> unread</p>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary btn-sm" id="ncMarkAll"<?= $unread === 0 ? ' disabled' : '' ?>><i class="bi bi-check2-all"></i> Mark all read</button>
        <button class="btn btn-outline-danger btn-sm" id="ncClear"<?= !$notifications ? ' disabled' : '' ?>><i class="bi bi-trash"></i> Clear all</button>
      </div>
    </div>

    <div class="app-card p-0" style="max-width:760px">
      <div id="ncList">
        <?php if (!$notifications): ?>
          <div class="empty-state"><i class="bi bi-bell"></i>
            <div class="empty-state-title">You're all caught up</div>
            <div class="empty-state-sub">New notifications will show up here.</div></div>
        <?php else: ?>
          <?php foreach ($notifications as $n): ?>
            <div class="nc-item<?= $n['is_read'] ? '' : ' nc-unread' ?>" data-id="<?= (int) $n['notification_id'] ?>"
                 <?= !empty($n['link']) ? 'data-link="' . htmlspecialchars(APP_URL . $n['link']) . '"' : '' ?>>
              <span class="nc-dot"></span>
              <div class="nc-body">
                <div class="nc-title"><?= htmlspecialchars($n['title']) ?></div>
                <div class="nc-msg"><?= htmlspecialchars($n['message']) ?></div>
              </div>
              <span class="nc-time"><?= notif_time_ago($n['created_at']) ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script defer src="<?= APP_URL ?>/assets/js/notifications_center.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
