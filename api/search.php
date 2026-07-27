<?php
/**
 * TaskNova — Global search (powers the Command Palette ⌘/Ctrl+K).
 * Access-scoped fuzzy search across the user's tasks and projects.
 * Positional params throughout (safe to repeat the user id / term).
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$q = trim((string) ($_GET['q'] ?? ''));

if ($q === '' || mb_strlen($q) < 1) {
    echo json_encode(['success' => true, 'query' => $q, 'tasks' => [], 'projects' => []]);
    exit;
}
$like = '%' . $q . '%';

// Tasks the user can see, matching title/description
$tstmt = $pdo->prepare(
    'SELECT t.task_id, t.title, t.status, t.priority, p.project_name
     FROM tasks t
     JOIN projects p ON p.project_id = t.project_id
     WHERE (t.title LIKE ? OR t.description LIKE ?)
       AND (t.assigned_to = ? OR t.created_by = ? OR p.owner_id = ?
            OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.project_id AND pm.user_id = ?))
     ORDER BY (t.title LIKE ?) DESC, t.updated_at DESC
     LIMIT 6'
);
$tstmt->execute([$like, $like, $userId, $userId, $userId, $userId, $q . '%']);
$tasks = array_map(fn($t) => [
    'id'       => (int) $t['task_id'],
    'title'    => $t['title'],
    'status'   => $t['status'],
    'priority' => $t['priority'],
    'project'  => $t['project_name'],
    'link'     => '/tasks/view.php?id=' . (int) $t['task_id'],
], $tstmt->fetchAll());

// Projects the user owns or is a member of
$pstmt = $pdo->prepare(
    'SELECT DISTINCT p.project_id, p.project_name, p.status, p.updated_at
     FROM projects p
     LEFT JOIN project_members pm ON pm.project_id = p.project_id AND pm.user_id = ?
     WHERE (p.project_name LIKE ? OR p.description LIKE ?)
       AND (p.owner_id = ? OR pm.user_id IS NOT NULL)
     ORDER BY p.updated_at DESC
     LIMIT 5'
);
$pstmt->execute([$userId, $like, $like, $userId]);
$projects = array_map(fn($p) => [
    'id'     => (int) $p['project_id'],
    'title'  => $p['project_name'],
    'status' => $p['status'],
    'link'   => '/projects/index.php?highlight=' . (int) $p['project_id'],
], $pstmt->fetchAll());

echo json_encode(['success' => true, 'query' => $q, 'tasks' => $tasks, 'projects' => $projects]);
