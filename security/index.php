<?php
/**
 * TaskNova — Security Center.
 * A real, data-backed security overview: a computed security score,
 * a checklist, active device sessions (from user_sessions) with revoke,
 * and a recent security-activity log (from activity_logs).
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId  = (int) $_SESSION['user_id'];
$me      = current_user();
$current = session_id();

// Full user record (verification, status, timestamps)
$uStmt = $pdo->prepare('SELECT email, is_verified, status, created_at, updated_at FROM users WHERE user_id = ?');
$uStmt->execute([$userId]);
$acct = $uStmt->fetch() ?: [];

// Active sessions
$sStmt = $pdo->prepare('SELECT session_id, ip_address, user_agent, last_active, created_at
                        FROM user_sessions WHERE user_id = ? ORDER BY last_active DESC');
$sStmt->execute([$userId]);
$sessions = $sStmt->fetchAll();

// Recent security-relevant activity
$aStmt = $pdo->prepare(
    "SELECT action, details, ip_address, created_at FROM activity_logs
     WHERE user_id = ? AND (action LIKE 'login%' OR action LIKE '%password%' OR action LIKE '%session%' OR action LIKE '%verify%')
     ORDER BY created_at DESC LIMIT 15"
);
$aStmt->execute([$userId]);
$secLog = $aStmt->fetchAll();

// Failed logins in the last 7 days (signal)
$fStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE user_id = ? AND action = 'login_failed' AND created_at >= (NOW() - INTERVAL 7 DAY)");
$fStmt->execute([$userId]);
$failed7 = (int) $fStmt->fetchColumn();

/* ---- Security score + checklist ---- */
$verified   = (int) ($acct['is_verified'] ?? 0) === 1;
$activeAcct = ($acct['status'] ?? 'active') === 'active';
$fewSessions = count($sessions) <= 3;
$noFailures  = $failed7 === 0;

$checks = [
    ['ok' => $verified,    'label' => 'Email verified',            'sub' => $verified ? 'Your email is confirmed.' : 'Verify your email to secure recovery.'],
    ['ok' => $activeAcct,  'label' => 'Account in good standing',  'sub' => $activeAcct ? 'No restrictions on your account.' : 'Your account is suspended.'],
    ['ok' => $noFailures,  'label' => 'No recent failed sign-ins', 'sub' => $noFailures ? 'No failed attempts in 7 days.' : "{$failed7} failed sign-in(s) in the last 7 days."],
    ['ok' => $fewSessions, 'label' => 'Limited active sessions',   'sub' => $fewSessions ? count($sessions) . ' active session(s).' : count($sessions) . ' sessions — review and revoke unknown ones.'],
];
$score = (int) round(100 * (count(array_filter($checks, fn($c) => $c['ok'])) / max(1, count($checks))));
$scoreColor = $score >= 75 ? '#10B981' : ($score >= 50 ? '#F59E0B' : '#EF4444');
$scoreLabel = $score >= 75 ? 'Strong' : ($score >= 50 ? 'Fair' : 'At risk');

/** Friendly device string from a user-agent. */
function device_of(?string $ua): array {
    $ua = (string) $ua;
    $os = 'Unknown OS';
    foreach (['Windows' => 'Windows', 'Mac OS' => 'macOS', 'Macintosh' => 'macOS', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Linux' => 'Linux'] as $needle => $name) {
        if (stripos($ua, $needle) !== false) { $os = $name; break; }
    }
    $br = 'Browser';
    foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'Safari' => 'Safari'] as $needle => $name) {
        if (stripos($ua, $needle) !== false) { $br = $name; break; }
    }
    $icon = str_contains($ua, 'Mobile') || stripos($ua, 'Android') !== false || stripos($ua, 'iPhone') !== false ? 'bi-phone' : 'bi-laptop';
    return ['label' => "{$br} on {$os}", 'icon' => $icon];
}
function sec_time_ago(string $ts): string {
    $d = time() - strtotime($ts);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . 'm ago';
    if ($d < 86400) return floor($d / 3600) . 'h ago';
    if ($d < 604800) return floor($d / 86400) . 'd ago';
    return date('M j, Y', strtotime($ts));
}

$pageTitle = 'Security Center — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
$C = 2 * M_PI * 52;
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="mb-4">
      <h2 class="page-title mb-1"><i class="bi bi-shield-lock"></i> <?= htmlspecialchars(t('page.sec_title')) ?></h2>
      <p class="text-muted mb-0"><?= htmlspecialchars(t('page.sec_sub')) ?></p>
    </div>

    <div class="row g-3 mb-3">
      <!-- Score -->
      <div class="col-lg-4">
        <div class="app-card h-100 d-flex flex-column align-items-center justify-content-center text-center">
          <div class="sec-gauge">
            <svg viewBox="0 0 120 120" aria-hidden="true">
              <circle cx="60" cy="60" r="52" class="sec-gauge-track"></circle>
              <circle cx="60" cy="60" r="52" class="sec-gauge-prog"
                      style="stroke:<?= $scoreColor ?>; stroke-dasharray:<?= $C ?>; stroke-dashoffset:<?= $C * (1 - $score / 100) ?>"></circle>
            </svg>
            <div class="sec-gauge-num"><span style="color:<?= $scoreColor ?>"><?= $score ?></span><small>/100</small></div>
          </div>
          <div class="sec-score-label" style="color:<?= $scoreColor ?>"><?= $scoreLabel ?></div>
          <p class="text-muted small mb-0"><?= htmlspecialchars(t('page.sec_score')) ?></p>
        </div>
      </div>
      <!-- Checklist -->
      <div class="col-lg-8">
        <div class="app-card h-100">
          <h6 class="card-heading"><?= htmlspecialchars(t('page.sec_checklist')) ?></h6>
          <div class="sec-checks">
            <?php foreach ($checks as $c): ?>
              <div class="sec-check <?= $c['ok'] ? 'ok' : 'warn' ?>">
                <i class="bi <?= $c['ok'] ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
                <div><div class="sec-check-label"><?= htmlspecialchars($c['label']) ?></div>
                  <div class="sec-check-sub"><?= htmlspecialchars($c['sub']) ?></div></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <!-- Sessions -->
      <div class="col-lg-7">
        <div class="app-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="card-heading mb-0"><?= htmlspecialchars(t('page.sec_sessions')) ?></h6>
            <?php if (count($sessions) > 1): ?>
              <button class="btn btn-outline-danger btn-sm" id="secRevokeAll"><i class="bi bi-box-arrow-right"></i> <?= htmlspecialchars(t('page.sec_signout_others')) ?></button>
            <?php endif; ?>
          </div>
          <div id="secSessionList">
            <?php if (!$sessions): ?>
              <div class="empty-state"><i class="bi bi-laptop"></i><div class="empty-state-title">No tracked sessions</div>
                <div class="empty-state-sub">Sessions appear here after you sign in.</div></div>
            <?php else: foreach ($sessions as $s): $dev = device_of($s['user_agent']); $isCurrent = hash_equals($current, $s['session_id']); ?>
              <div class="sec-session<?= $isCurrent ? ' is-current' : '' ?>" data-sid="<?= htmlspecialchars($s['session_id']) ?>">
                <i class="bi <?= $dev['icon'] ?> sec-session-icon"></i>
                <div class="sec-session-body">
                  <div class="sec-session-title"><?= htmlspecialchars($dev['label']) ?>
                    <?php if ($isCurrent): ?><span class="sec-current-badge">This device</span><?php endif; ?></div>
                  <div class="sec-session-meta"><?= htmlspecialchars($s['ip_address'] ?: 'unknown IP') ?> · active <?= sec_time_ago($s['last_active']) ?></div>
                </div>
                <?php if (!$isCurrent): ?>
                  <button class="btn btn-sm btn-outline-danger sec-revoke" title="Revoke"><i class="bi bi-x-lg"></i></button>
                <?php endif; ?>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
      <!-- Activity log -->
      <div class="col-lg-5">
        <div class="app-card h-100">
          <h6 class="card-heading"><?= htmlspecialchars(t('page.sec_activity')) ?></h6>
          <?php if (!$secLog): ?>
            <div class="empty-state"><i class="bi bi-clock-history"></i><div class="empty-state-title">Nothing yet</div>
              <div class="empty-state-sub">Sign-ins and security events show up here.</div></div>
          <?php else: ?>
            <div class="sec-log">
              <?php foreach ($secLog as $l):
                $isFail = $l['action'] === 'login_failed';
                $labels = ['login_success' => 'Signed in', 'login_failed' => 'Failed sign-in', 'session_revoked' => 'Session revoked',
                           'sessions_revoked_all' => 'Signed out other sessions', 'password_reset' => 'Password reset', 'email_verified' => 'Email verified'];
                $label = $labels[$l['action']] ?? ucwords(str_replace('_', ' ', $l['action'])); ?>
                <div class="sec-log-row">
                  <span class="sec-log-dot <?= $isFail ? 'bad' : 'good' ?>"></span>
                  <div><div class="sec-log-label"><?= htmlspecialchars($label) ?></div>
                    <div class="sec-log-meta"><?= htmlspecialchars($l['ip_address'] ?: '—') ?> · <?= sec_time_ago($l['created_at']) ?></div></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script defer src="<?= APP_URL ?>/assets/js/security.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
