<?php
/**
 * TaskNova — Team.
 * For each project the user owns or belongs to, shows the team roster
 * (owner + members) with each person's workload in that project.
 * Project owners (and admins) can add/remove members inline.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId  = (int) $_SESSION['user_id'];
$isAdmin = ((current_user()['role_name'] ?? '') === 'admin');

// Projects the user can see, with owner details
$projStmt = $pdo->prepare(
    'SELECT DISTINCT p.project_id, p.project_name, p.owner_id, ou.full_name AS owner_name, ou.avatar AS owner_avatar
     FROM projects p
     JOIN users ou ON ou.user_id = p.owner_id
     LEFT JOIN project_members pm ON pm.project_id = p.project_id AND pm.user_id = ?
     WHERE p.owner_id = ? OR pm.user_id IS NOT NULL
     ORDER BY p.project_name'
);
$projStmt->execute([$userId, $userId]);
$projects = $projStmt->fetchAll();

// All active users (for the add-member picker)
$allUsers = $pdo->query('SELECT user_id, full_name FROM users WHERE status = "active" ORDER BY full_name')->fetchAll();

// exclude the owner — they're shown separately (the seed may list them as a member too)
$memStmt  = $pdo->prepare('SELECT u.user_id, u.full_name, u.avatar FROM project_members pm
                           JOIN users u ON u.user_id = pm.user_id
                           WHERE pm.project_id = ? AND pm.user_id <> ? ORDER BY u.full_name');
$statStmt = $pdo->prepare('SELECT assigned_to, COUNT(*) total, SUM(status = "done") done,
                           SUM(status <> "done" AND due_date < CURDATE()) overdue
                           FROM tasks WHERE project_id = ? AND assigned_to IS NOT NULL GROUP BY assigned_to');

function avatar_url(?string $a): string {
    return APP_URL . '/' . htmlspecialchars($a ?: 'assets/img/default-avatar.png');
}
function member_stats(array $stats, int $uid): string {
    $s = $stats[$uid] ?? ['total' => 0, 'done' => 0, 'overdue' => 0];
    $out = (int) $s['total'] . ' task' . ((int) $s['total'] === 1 ? '' : 's') . ' · ' . (int) $s['done'] . ' done';
    if ((int) $s['overdue'] > 0) $out .= ' · <span class="text-danger">' . (int) $s['overdue'] . ' overdue</span>';
    return $out;
}

$pageTitle = 'Team — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="mb-4">
      <h2 class="page-title mb-1"><i class="bi bi-people"></i> <?= htmlspecialchars(t('page.team_title')) ?></h2>
      <p class="text-muted mb-0"><?= htmlspecialchars(t('page.team_sub')) ?></p>
    </div>

    <?php if (!$projects): ?>
      <div class="app-card"><div class="empty-state"><i class="bi bi-people"></i>
        <div class="empty-state-title">No projects yet</div>
        <div class="empty-state-sub">Create a project to start building your team.</div></div></div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($projects as $p):
            $pid = (int) $p['project_id'];
            $canManage = $isAdmin || (int) $p['owner_id'] === $userId;
            $memStmt->execute([$pid, (int) $p['owner_id']]);   $members = $memStmt->fetchAll();
            $statStmt->execute([$pid]);  $stats = [];
            foreach ($statStmt->fetchAll() as $r) { $stats[(int) $r['assigned_to']] = $r; }
            // ids already on the team (owner + members) → filter the add picker
            $onTeam = array_merge([(int) $p['owner_id']], array_map(fn($m) => (int) $m['user_id'], $members));
        ?>
          <div class="col-lg-6">
            <div class="app-card h-100 team-card" data-project="<?= $pid ?>">
              <div class="team-card-head">
                <h6 class="mb-0"><i class="bi bi-folder2"></i> <?= htmlspecialchars($p['project_name']) ?></h6>
                <span class="team-count"><span class="tc-num"><?= count($members) + 1 ?></span> member<?= count($members) === 0 ? '' : 's' ?></span>
              </div>

              <div class="team-members">
                <!-- owner -->
                <div class="team-member">
                  <img src="<?= avatar_url($p['owner_avatar']) ?>" class="team-avatar" alt="">
                  <div class="team-member-body">
                    <div class="team-member-name"><?= htmlspecialchars($p['owner_name']) ?> <span class="team-role owner">Owner</span></div>
                    <div class="team-member-meta"><?= member_stats($stats, (int) $p['owner_id']) ?></div>
                  </div>
                </div>
                <!-- members -->
                <?php foreach ($members as $m): ?>
                  <div class="team-member" data-user="<?= (int) $m['user_id'] ?>">
                    <img src="<?= avatar_url($m['avatar']) ?>" class="team-avatar" alt="">
                    <div class="team-member-body">
                      <div class="team-member-name"><?= htmlspecialchars($m['full_name']) ?> <span class="team-role">Member</span></div>
                      <div class="team-member-meta"><?= member_stats($stats, (int) $m['user_id']) ?></div>
                    </div>
                    <?php if ($canManage): ?>
                      <button class="team-remove" title="Remove from project" aria-label="Remove"><i class="bi bi-x-lg"></i></button>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>

              <?php if ($canManage):
                  $addable = array_filter($allUsers, fn($u) => !in_array((int) $u['user_id'], $onTeam, true)); ?>
                <div class="team-add">
                  <?php if ($addable): ?>
                    <select class="form-select form-select-sm team-add-select" aria-label="Choose a user to add">
                      <option value="">Add a member…</option>
                      <?php foreach ($addable as $u): ?>
                        <option value="<?= (int) $u['user_id'] ?>"><?= htmlspecialchars($u['full_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary btn-sm team-add-btn"><i class="bi bi-plus-lg"></i> Add</button>
                  <?php else: ?>
                    <span class="text-muted small"><i class="bi bi-check2"></i> Everyone's already on this team.</span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script defer src="<?= APP_URL ?>/assets/js/team.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
