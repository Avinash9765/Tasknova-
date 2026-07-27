<?php
/**
 * TaskNova — Goals API. list / create / delete personal goals.
 * Progress is computed live from the user's tasks (see goal_progress()).
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

/** Attach live progress to each goal row. */
function goals_with_progress(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT goal_id, title, metric, target, period FROM goals WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$userId]);
    $out = [];
    foreach ($stmt->fetchAll() as $g) {
        $current = goal_progress($pdo, $userId, $g['metric'], $g['period']);
        $target  = max(1, (int) $g['target']);
        $out[] = [
            'goal_id' => (int) $g['goal_id'],
            'title'   => $g['title'],
            'metric'  => $g['metric'],
            'period'  => $g['period'],
            'target'  => $target,
            'current' => $current,
            'pct'     => min(100, (int) round($current / $target * 100)),
            'done'    => $current >= $target,
        ];
    }
    return $out;
}

if ($action === 'list') {
    echo json_encode(['success' => true, 'goals' => goals_with_progress($pdo, $userId)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

if ($action === 'create') {
    $title  = trim((string) ($_POST['title'] ?? ''));
    $metric = (string) ($_POST['metric'] ?? 'tasks_done');
    $period = (string) ($_POST['period'] ?? 'week');
    $target = (int) ($_POST['target'] ?? 5);
    if (!in_array($metric, GOAL_METRICS, true)) { $metric = 'tasks_done'; }
    if (!in_array($period, GOAL_PERIODS, true)) { $period = 'week'; }
    $target = max(1, min(999, $target));
    if ($title === '') { $title = ($metric === 'tasks_created' ? 'Create' : 'Complete') . " {$target} tasks this {$period}"; }
    if (mb_strlen($title) > 150) { $title = mb_substr($title, 0, 150); }

    // sane cap so a user can't create unlimited rows
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM goals WHERE user_id = ?');
    $cnt->execute([$userId]);
    if ((int) $cnt->fetchColumn() >= 12) { echo json_encode(['success' => false, 'message' => 'Goal limit reached (12).']); exit; }

    $ins = $pdo->prepare('INSERT INTO goals (user_id, title, metric, target, period) VALUES (?, ?, ?, ?, ?)');
    $ins->execute([$userId, $title, $metric, $target, $period]);
    echo json_encode(['success' => true, 'goals' => goals_with_progress($pdo, $userId)]);
    exit;
}

if ($action === 'delete') {
    $goalId = (int) ($_POST['goal_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM goals WHERE goal_id = ? AND user_id = ?');
    $del->execute([$goalId, $userId]);
    echo json_encode(['success' => $del->rowCount() > 0, 'goals' => goals_with_progress($pdo, $userId)]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
