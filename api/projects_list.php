<?php
/**
 * TaskNova — AJAX Projects list (live search + filter + pagination)
 * Maps <- "Course Search". Returns only projects the user owns or is a member of.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId  = (int) $_SESSION['user_id'];
$search  = trim((string) ($_GET['search'] ?? ''));
$status  = $_GET['status'] ?? '';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;
$offset  = ($page - 1) * $perPage;

$allowedStatuses = ['active', 'on_hold', 'completed', 'archived'];

// Access scope: owner OR member. Distinct placeholders (real prepared stmts
// forbid reusing a named param).
$where  = ['(p.owner_id = :uid1 OR pm.user_id = :uid2)'];
$params = [':uid1' => $userId, ':uid2' => $userId];

if ($search !== '') {
    $where[] = '(p.project_name LIKE :search1 OR p.description LIKE :search2)';
    $params[':search1'] = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
}
if (in_array($status, $allowedStatuses, true)) {
    $where[] = 'p.status = :status';
    $params[':status'] = $status;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

// total (distinct projects) for pagination
$countStmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT p.project_id)
     FROM projects p
     LEFT JOIN project_members pm ON pm.project_id = p.project_id
     $whereSql"
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$sql = "SELECT p.project_id, p.project_name, p.description, p.status, p.due_date,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id) AS task_count,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.project_id AND t.status='done') AS done_count
        FROM projects p
        LEFT JOIN project_members pm ON pm.project_id = p.project_id
        $whereSql
        GROUP BY p.project_id
        ORDER BY p.updated_at DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$projects = $stmt->fetchAll();

// enrich each row with a computed progress percentage
foreach ($projects as &$p) {
    $tc = (int) $p['task_count'];
    $p['progress'] = $tc > 0 ? (int) round(((int) $p['done_count'] / $tc) * 100) : 0;
}
unset($p);

echo json_encode([
    'success'     => true,
    'projects'    => $projects,
    'total'       => $total,
    'page'        => $page,
    'total_pages' => (int) ceil($total / $perPage),
]);
