<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT t.title, p.project_name, t.priority, t.status, t.due_date, t.created_at
     FROM tasks t JOIN projects p ON p.project_id = t.project_id
     WHERE t.assigned_to = ? ORDER BY t.due_date ASC'
);
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="tasknova_tasks_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Title', 'Project', 'Priority', 'Status', 'Due Date', 'Created At']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['title'], $r['project_name'], ucfirst($r['priority']),
        ucwords(str_replace('_', ' ', $r['status'])),
        $r['due_date'] ?: '', $r['created_at'],
    ]);
}
fclose($out);
exit;
