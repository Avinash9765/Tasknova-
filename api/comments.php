<?php
/**
 * TaskNova — Task comments API (team collaboration).
 * Actions: list (GET), add (POST). Access limited to the task's
 * assignee, creator, project owner, or a project member.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

/** Can this user see/comment on the task? (positional params — safe to repeat) */
function user_can_access_task(PDO $pdo, int $taskId, int $userId): bool
{
    $stmt = $pdo->prepare(
        'SELECT t.task_id FROM tasks t
         JOIN projects p ON p.project_id = t.project_id
         LEFT JOIN project_members pm ON pm.project_id = p.project_id
         WHERE t.task_id = ? AND (t.assigned_to = ? OR t.created_by = ? OR p.owner_id = ? OR pm.user_id = ?)
         LIMIT 1'
    );
    $stmt->execute([$taskId, $userId, $userId, $userId, $userId]);
    return (bool) $stmt->fetch();
}

if ($action === 'list') {
    $taskId = (int) ($_GET['task_id'] ?? 0);
    if (!user_can_access_task($pdo, $taskId, $userId)) { echo json_encode(['success' => false, 'message' => 'Access denied.']); exit; }

    $stmt = $pdo->prepare(
        'SELECT c.comment_id, c.body, c.created_at, c.user_id, u.full_name, u.avatar
         FROM task_comments c JOIN users u ON u.user_id = c.user_id
         WHERE c.task_id = ? ORDER BY c.created_at ASC'
    );
    $stmt->execute([$taskId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) { $r['is_me'] = ((int) $r['user_id'] === $userId); }
    unset($r);

    echo json_encode(['success' => true, 'comments' => $rows]);
    exit;
}

if ($action === 'add') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']); exit; }

    $taskId = (int) ($_POST['task_id'] ?? 0);
    $body   = trim((string) ($_POST['body'] ?? ''));
    if (!user_can_access_task($pdo, $taskId, $userId)) { echo json_encode(['success' => false, 'message' => 'Access denied.']); exit; }
    if ($body === '') { echo json_encode(['success' => false, 'message' => 'Comment cannot be empty.']); exit; }
    if (mb_strlen($body) > 2000) { $body = mb_substr($body, 0, 2000); }

    $ins = $pdo->prepare('INSERT INTO task_comments (task_id, user_id, body) VALUES (?, ?, ?)');
    $ins->execute([$taskId, $userId, $body]);
    $commentId = (int) $pdo->lastInsertId();

    // Notify the task's assignee + creator (excluding the commenter)
    $t = $pdo->prepare('SELECT title, assigned_to, created_by FROM tasks WHERE task_id = ?');
    $t->execute([$taskId]);
    if ($task = $t->fetch()) {
        $me = current_user()['full_name'] ?? 'Someone';
        $notify = array_unique(array_filter([$task['assigned_to'], $task['created_by']], fn($id) => (int) $id !== $userId && $id !== null));
        foreach ($notify as $uid) {
            push_notification($pdo, (int) $uid, 'New comment', "{$me} commented on \"{$task['title']}\".", '/tasks/view.php?id=' . $taskId);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Comment added.',
        'comment' => [
            'comment_id' => $commentId,
            'body'       => $body,
            'created_at' => date('Y-m-d H:i:s'),
            'full_name'  => current_user()['full_name'] ?? 'You',
            'avatar'     => current_user()['avatar'] ?? 'assets/img/default-avatar.png',
            'is_me'      => true,
        ],
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
