<?php
/**
 * TaskNova — AI Assistant API (rule-based, data-backed).
 *
 * Answers natural-language questions about the signed-in user's real
 * tasks & projects. No external API required: it classifies the message
 * into an intent, then runs an access-scoped query and composes a reply.
 *
 * Every query is limited to tasks the user can see (assignee, creator,
 * project owner, or project member) — the same rule used elsewhere.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$msgRaw = trim((string) ($_POST['message'] ?? $_GET['message'] ?? ''));
$q = mb_strtolower($msgRaw);

/** Tasks visible to this user, with optional extra WHERE + params appended. */
function visible_tasks(PDO $pdo, int $uid, string $extra = '', array $params = [], string $order = 't.due_date IS NULL, t.due_date ASC', int $limit = 50): array
{
    $sql = 'SELECT DISTINCT t.task_id, t.title, t.status, t.priority, t.due_date, p.project_name
            FROM tasks t
            JOIN projects p ON p.project_id = t.project_id
            WHERE (t.assigned_to = ? OR t.created_by = ? OR p.owner_id = ?
                   OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.project_id AND pm.user_id = ?))';
    $args = [$uid, $uid, $uid, $uid];
    if ($extra !== '') { $sql .= ' AND ' . $extra; $args = array_merge($args, $params); }
    $sql .= ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return $stmt->fetchAll();
}

/** Detect intent from the lowered message. First match wins. */
function detect_intent(string $q): string
{
    $has = fn(array $words) => array_reduce($words, fn($c, $w) => $c || str_contains($q, $w), false);

    if ($q === '' )                                              return 'help';
    if ($has(['hello', 'hi ', 'hey', 'help', 'what can you']))  return 'help';
    if ($has(['overdue', 'late', 'past due', 'missed']))        return 'overdue';
    if ($has(['today', 'due today']))                           return 'today';
    if ($has(['week', 'upcoming', 'soon', 'coming up']))        return 'upcoming';
    if ($has(['urgent', 'high priority', 'important', 'critical'])) return 'priority';
    if ($has(['work on', 'focus', 'what should i', 'next', 'suggest', 'recommend'])) return 'focus';
    if ($has(['project']))                                      return 'projects';
    if ($has(['done', 'completed', 'finished']))               return 'done';
    if ($has(['progress', 'in progress', 'doing']))            return 'in_progress';
    if ($has(['summary', 'overview', 'stats', 'how many', 'status', 'my tasks', 'tasks'])) return 'summary';
    return 'unknown';
}

/** Render a compact task list into the reply payload's `items`. */
function task_items(array $tasks): array
{
    $out = [];
    foreach ($tasks as $t) {
        $out[] = [
            'id'       => (int) $t['task_id'],
            'title'    => $t['title'],
            'meta'     => trim(($t['project_name'] ?? '') . ' · ' . ucfirst(str_replace('_', ' ', $t['status'])) . ' · ' . ucfirst($t['priority'])),
            'due'      => $t['due_date'],
            'priority' => $t['priority'],
            'link'     => '/tasks/view.php?id=' . (int) $t['task_id'],
        ];
    }
    return $out;
}

$intent = detect_intent($q);
$today  = date('Y-m-d');
$reply  = '';
$items  = [];
$suggestions = ['What should I work on?', "What's overdue?", 'Due this week', 'Project overview'];

switch ($intent) {
    case 'help':
        $reply = "Hi! I'm your TaskNova assistant. I can look across your projects and tasks and answer things like:\n"
               . "• “What's overdue?”  • “What should I work on next?”\n"
               . "• “What's due this week?”  • “Show my urgent tasks”\n"
               . "• “Give me a summary”  • “Project overview”";
        break;

    case 'overdue':
        $tasks = visible_tasks($pdo, $userId, 't.due_date < ? AND t.status <> "done"', [$today]);
        $items = task_items($tasks);
        $reply = $tasks
            ? 'You have ' . count($tasks) . ' overdue ' . (count($tasks) === 1 ? 'task' : 'tasks') . '. Oldest first:'
            : "Nothing overdue — you're on top of things. 🎉";
        break;

    case 'today':
        $tasks = visible_tasks($pdo, $userId, 't.due_date = ? AND t.status <> "done"', [$today]);
        $items = task_items($tasks);
        $reply = $tasks
            ? count($tasks) . ' ' . (count($tasks) === 1 ? 'task is' : 'tasks are') . ' due today:'
            : 'Nothing due today. A good day to get ahead. 🙂';
        break;

    case 'upcoming':
        $end = date('Y-m-d', strtotime('+7 days'));
        $tasks = visible_tasks($pdo, $userId, 't.due_date BETWEEN ? AND ? AND t.status <> "done"', [$today, $end]);
        $items = task_items($tasks);
        $reply = $tasks
            ? count($tasks) . ' ' . (count($tasks) === 1 ? 'task is' : 'tasks are') . ' due in the next 7 days:'
            : 'Nothing due in the next 7 days.';
        break;

    case 'priority':
        $tasks = visible_tasks($pdo, $userId, 't.priority IN ("high","urgent") AND t.status <> "done"', [], "FIELD(t.priority,'urgent','high'), t.due_date IS NULL, t.due_date ASC");
        $items = task_items($tasks);
        $reply = $tasks
            ? count($tasks) . ' high-priority ' . (count($tasks) === 1 ? 'task' : 'tasks') . ' still open:'
            : 'No open high-priority tasks. Nicely done.';
        break;

    case 'focus':
        // Smart pick: overdue + urgent first, then due soon — the "what next" answer.
        $end = date('Y-m-d', strtotime('+3 days'));
        $tasks = visible_tasks(
            $pdo, $userId,
            't.status <> "done" AND (t.due_date < ? OR t.priority IN ("high","urgent") OR t.due_date <= ?)',
            [$today, $end],
            "(t.due_date < '" . $today . "') DESC, FIELD(t.priority,'urgent','high','medium','low'), t.due_date IS NULL, t.due_date ASC",
            5
        );
        $items = task_items($tasks);
        $reply = $tasks
            ? "Here's where I'd start — overdue and urgent work first:"
            : "You're all clear — nothing urgent, overdue, or due soon. Maybe plan ahead? ✨";
        break;

    case 'done':
        $tasks = visible_tasks($pdo, $userId, 't.status = "done"', [], 't.updated_at DESC', 10);
        $items = task_items($tasks);
        $reply = $tasks ? 'Recently completed:' : "No completed tasks yet — plenty to celebrate soon.";
        break;

    case 'in_progress':
        $tasks = visible_tasks($pdo, $userId, 't.status = "in_progress"');
        $items = task_items($tasks);
        $reply = $tasks ? count($tasks) . ' ' . (count($tasks) === 1 ? 'task is' : 'tasks are') . ' in progress:' : 'Nothing is in progress right now.';
        break;

    case 'projects':
        $stmt = $pdo->prepare(
            'SELECT DISTINCT p.project_id, p.project_name, p.status, p.created_at,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id) AS total,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id AND t.status = "done") AS done
             FROM projects p
             LEFT JOIN project_members pm ON pm.project_id = p.project_id AND pm.user_id = ?
             WHERE p.owner_id = ? OR pm.user_id IS NOT NULL
             ORDER BY p.created_at DESC LIMIT 20'
        );
        $stmt->execute([$userId, $userId]);
        $projects = $stmt->fetchAll();
        foreach ($projects as $p) {
            $pct = $p['total'] > 0 ? round(($p['done'] / $p['total']) * 100) : 0;
            $items[] = [
                'id'    => (int) $p['project_id'],
                'title' => $p['project_name'],
                'meta'  => ucfirst(str_replace('_', ' ', $p['status'])) . " · {$p['done']}/{$p['total']} done · {$pct}%",
                'link'  => '/projects/index.php',
            ];
        }
        $reply = $projects ? 'You have ' . count($projects) . ' ' . (count($projects) === 1 ? 'project' : 'projects') . ':' : "You're not part of any projects yet.";
        break;

    case 'summary':
    default:
        // Counts by status across all visible tasks.
        $all = visible_tasks($pdo, $userId, '', [], 't.due_date IS NULL, t.due_date ASC', 500);
        $by = ['todo' => 0, 'in_progress' => 0, 'review' => 0, 'done' => 0];
        $overdue = 0;
        foreach ($all as $t) {
            $by[$t['status']] = ($by[$t['status']] ?? 0) + 1;
            if ($t['due_date'] && $t['due_date'] < $today && $t['status'] !== 'done') $overdue++;
        }
        $total = count($all);
        if ($intent === 'unknown') {
            $reply = "I'm not sure I caught that, but here's your snapshot. Try “what's overdue?” or “what should I work on?”\n\n";
        }
        $open = $total - $by['done'];
        $reply .= $total
            ? "You have {$total} tasks — {$open} open ({$by['todo']} to do, {$by['in_progress']} in progress, {$by['review']} in review) and {$by['done']} done."
              . ($overdue ? "  ⚠️ {$overdue} " . ($overdue === 1 ? 'is' : 'are') . " overdue." : '')
            : "You don't have any tasks yet. Create a project and add your first task to get started!";
        break;
}

echo json_encode([
    'success'     => true,
    'intent'      => $intent,
    'reply'       => $reply,
    'items'       => $items,
    'suggestions' => $suggestions,
    'app_url'     => APP_URL,
]);
