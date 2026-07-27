<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? 'create';

if ($action === 'create') {
    $name = clean($_POST['project_name'] ?? '');
    $desc = clean($_POST['description'] ?? '');
    $start = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $due = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

    if ($name === '') { echo json_encode(['success' => false, 'message' => 'Project name is required.']); exit; }

    $stmt = $pdo->prepare(
        'INSERT INTO projects (project_name, description, owner_id, start_date, due_date) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $desc, $userId, $start, $due]);
    log_activity($pdo, $userId, 'project_created', $name);

    echo json_encode(['success' => true, 'message' => 'Project created.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
