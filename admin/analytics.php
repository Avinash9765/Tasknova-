<?php
/**
 * TaskNova — Admin Analytics Dashboard (Chart.js)
 * Real data for KPIs + pie + bar. Trend/revenue series are labelled demo.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_role(['admin']);

/* ---------- REAL metrics ---------- */
$usersTotal    = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$usersActive   = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$usersVerified = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_verified=1')->fetchColumn();
$projectsTotal = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$tasksTotal    = (int) $pdo->query('SELECT COUNT(*) FROM tasks')->fetchColumn();
$enrollments   = (int) $pdo->query('SELECT COUNT(*) FROM project_members')->fetchColumn();  // <- "Enrollments"
$applications  = (int) $pdo->query('SELECT COUNT(*) FROM task_comments')->fetchColumn();     // <- "Applications"

// Tasks by status (fill zeros for missing categories)
$statusOrder = ['todo' => 'To Do', 'in_progress' => 'In Progress', 'review' => 'Review', 'done' => 'Done'];
$statusCounts = array_fill_keys(array_keys($statusOrder), 0);
foreach ($pdo->query('SELECT status, COUNT(*) c FROM tasks GROUP BY status') as $r) {
    if (isset($statusCounts[$r['status']])) $statusCounts[$r['status']] = (int) $r['c'];
}

// Tasks by priority
$prioOrder = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'];
$prioCounts = array_fill_keys(array_keys($prioOrder), 0);
foreach ($pdo->query('SELECT priority, COUNT(*) c FROM tasks GROUP BY priority') as $r) {
    if (isset($prioCounts[$r['priority']])) $prioCounts[$r['priority']] = (int) $r['c'];
}

/* ---------- DEMO trend series (illustrative) ---------- */
$months = [];
for ($i = 5; $i >= 0; $i--) { $months[] = date('M', strtotime("first day of -$i month")); }
$revenue     = [3200, 3980, 4510, 5230, 6100, 6840];   // demo MRR ($)
$growthUsers = [8, 14, 19, 27, 34, 41];                // demo new users / mo
$growthTasks = [24, 41, 58, 96, 132, 168];             // demo new tasks / mo
$mrr = end($revenue);
$revGrowthPct = round((($revenue[5] - $revenue[4]) / $revenue[4]) * 100);

$activeTheme = $_SESSION['user']['theme_pref'] ?? $_COOKIE['tasknova_theme'] ?? 'light';

$pageTitle = 'Analytics — Admin — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<style>
  .kpi-card{position:relative;overflow:hidden;background:var(--surface);border:1px solid var(--border);
    border-radius:var(--radius);padding:20px;box-shadow:var(--shadow-sm);transition:transform .2s var(--ease),box-shadow .2s var(--ease);}
  .kpi-card:hover{transform:translateY(-4px);box-shadow:var(--shadow-md);}
  .kpi-card::after{content:"";position:absolute;right:-24px;top:-24px;width:96px;height:96px;border-radius:50%;
    background:var(--kpi,linear-gradient(135deg,#6366F1,#4F46E5));opacity:.12;}
  .kpi-ic{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;color:#fff;font-size:1.15rem;
    background:var(--kpi,linear-gradient(135deg,#6366F1,#4F46E5));box-shadow:0 6px 16px rgba(79,70,229,.28);}
  .kpi-val{font-family:var(--font-display);font-size:1.85rem;font-weight:700;line-height:1;margin-top:14px;}
  .kpi-label{color:var(--text-muted);font-size:.85rem;margin-top:4px;}
  .kpi-trend{font-size:.74rem;font-weight:600;padding:3px 8px;border-radius:20px;display:inline-flex;align-items:center;gap:4px;}
  .trend-up{background:rgba(16,185,129,.14);color:#059669;} .trend-flat{background:var(--slate-100);color:var(--slate-600);}
  [data-theme="dark"] .trend-flat{background:#1D2A44;color:var(--slate-400);}
  .chart-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:22px;box-shadow:var(--shadow-sm);height:100%;}
  .chart-wrap{position:relative;height:300px;}
  .chart-wrap.sm{height:260px;}
  .demo-tag{font-size:.66rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--slate-400);
    border:1px solid var(--border);border-radius:20px;padding:2px 8px;}
</style>

<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
      <h2 class="page-title mb-0">Analytics</h2>
      <a href="<?= APP_URL ?>/admin/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to admin</a>
    </div>
    <p class="text-muted mb-4">Workspace metrics at a glance. Counts are live; revenue &amp; monthly growth trends are illustrative demo data.</p>

    <!-- KPI CARDS -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="kpi-card" style="--kpi:linear-gradient(135deg,#A78BFA,#7C3AED)">
          <div class="d-flex justify-content-between align-items-start">
            <div class="kpi-ic" style="background:linear-gradient(135deg,#A78BFA,#7C3AED)"><i class="bi bi-currency-dollar"></i></div>
            <span class="kpi-trend trend-up"><i class="bi bi-arrow-up-short"></i><?= $revGrowthPct ?>%</span>
          </div>
          <div class="kpi-val">$<?= number_format($mrr) ?></div>
          <div class="kpi-label">Revenue / mo <span class="demo-tag">demo</span></div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="kpi-card" style="--kpi:linear-gradient(135deg,#6366F1,#4F46E5)">
          <div class="d-flex justify-content-between align-items-start">
            <div class="kpi-ic"><i class="bi bi-people-fill"></i></div>
            <span class="kpi-trend trend-up"><i class="bi bi-check2"></i><?= $usersActive ?> active</span>
          </div>
          <div class="kpi-val"><?= $usersTotal ?></div>
          <div class="kpi-label">Total users · <?= $usersVerified ?> verified</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="kpi-card" style="--kpi:linear-gradient(135deg,#2DD4BF,#14B8A6)">
          <div class="d-flex justify-content-between align-items-start">
            <div class="kpi-ic" style="background:linear-gradient(135deg,#2DD4BF,#14B8A6)"><i class="bi bi-diagram-3-fill"></i></div>
            <span class="kpi-trend trend-flat"><?= $projectsTotal ?> projects</span>
          </div>
          <div class="kpi-val"><?= $enrollments ?></div>
          <div class="kpi-label">Enrollments (memberships)</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="kpi-card" style="--kpi:linear-gradient(135deg,#FBBF24,#F59E0B)">
          <div class="d-flex justify-content-between align-items-start">
            <div class="kpi-ic" style="background:linear-gradient(135deg,#FBBF24,#F59E0B)"><i class="bi bi-chat-left-text-fill"></i></div>
            <span class="kpi-trend trend-flat"><?= $tasksTotal ?> tasks</span>
          </div>
          <div class="kpi-val"><?= $applications ?></div>
          <div class="kpi-label">Applications (task comments)</div>
        </div>
      </div>
    </div>

    <!-- CHART ROW 1: pie + bar -->
    <div class="row g-3 mb-3">
      <div class="col-lg-5">
        <div class="chart-card">
          <h6 class="card-heading mb-3">Tasks by status</h6>
          <div class="chart-wrap sm"><canvas id="statusPie"></canvas></div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="chart-card">
          <h6 class="card-heading mb-3">Tasks by priority</h6>
          <div class="chart-wrap sm"><canvas id="priorityBar"></canvas></div>
        </div>
      </div>
    </div>

    <!-- CHART ROW 2: line + revenue -->
    <div class="row g-3">
      <div class="col-lg-7">
        <div class="chart-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="card-heading mb-0">Monthly growth</h6><span class="demo-tag">demo trend</span>
          </div>
          <div class="chart-wrap"><canvas id="growthLine"></canvas></div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="chart-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="card-heading mb-0">Revenue</h6><span class="demo-tag">demo trend</span>
          </div>
          <div class="chart-wrap"><canvas id="revenueArea"></canvas></div>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
window.ANALYTICS = {
  theme: <?= json_encode($activeTheme) ?>,
  status:   { labels: <?= json_encode(array_values($statusOrder)) ?>, data: <?= json_encode(array_values($statusCounts)) ?> },
  priority: { labels: <?= json_encode(array_values($prioOrder)) ?>,   data: <?= json_encode(array_values($prioCounts)) ?> },
  months:       <?= json_encode($months) ?>,
  growthUsers:  <?= json_encode($growthUsers) ?>,
  growthTasks:  <?= json_encode($growthTasks) ?>,
  revenue:      <?= json_encode($revenue) ?>,
};
</script>
<script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script defer src="<?= APP_URL ?>/assets/js/analytics.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
