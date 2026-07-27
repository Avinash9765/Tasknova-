<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$type = $_GET['type'] ?? '';

if ($type === 'status') {
    $stmt = $pdo->prepare(
        'SELECT status, COUNT(*) AS cnt FROM tasks WHERE assigned_to=? GROUP BY status'
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    $map = ['todo' => 0, 'in_progress' => 0, 'review' => 0, 'done' => 0];
    foreach ($rows as $r) { $map[$r['status']] = (int) $r['cnt']; }

    echo json_encode([
        'labels' => ['To Do', 'In Progress', 'Review', 'Done'],
        'data'   => array_values($map),
    ]);
    exit;
}

if ($type === 'trend') {
    $labels = [];
    $data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $labels[] = date('D', strtotime($date));
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM tasks WHERE assigned_to=? AND status="done" AND DATE(updated_at)=?'
        );
        $stmt->execute([$userId, $date]);
        $data[] = (int) $stmt->fetchColumn();
    }
    echo json_encode(['labels' => $labels, 'data' => $data]);
    exit;
}

echo json_encode(['error' => 'Unknown chart type']);
