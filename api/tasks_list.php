<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId   = (int) $_SESSION['user_id'];
$search   = trim((string) ($_GET['search'] ?? ''));
$status   = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$project  = (int) ($_GET['project_id'] ?? 0);
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 8;
$offset   = ($page - 1) * $perPage;

$where  = ['t.assigned_to = :uid'];
$params = [':uid' => $userId];

if ($search !== '') {
    $where[] = '(t.title LIKE :search1 OR t.description LIKE :search2)';
    $params[':search1'] = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
}
if ($status !== '') { $where[] = 't.status = :status'; $params[':status'] = $status; }
if ($priority !== '') { $where[] = 't.priority = :priority'; $params[':priority'] = $priority; }
if ($project > 0) { $where[] = 't.project_id = :project_id'; $params[':project_id'] = $project; }

$whereSql = 'WHERE ' . implode(' AND ', $where);

// total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks t $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$sql = "SELECT t.*, p.project_name FROM tasks t
        JOIN projects p ON p.project_id = t.project_id
        $whereSql
        ORDER BY t.updated_at DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$tasks = $stmt->fetchAll();

echo json_encode([
    'success'     => true,
    'tasks'       => $tasks,
    'total'       => $total,
    'page'        => $page,
    'total_pages' => (int) ceil($total / $perPage),
]);
