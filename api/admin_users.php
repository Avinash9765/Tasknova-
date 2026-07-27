<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_role(['admin']);

$action = $_POST['action'] ?? '';
$targetUserId = (int) ($_POST['user_id'] ?? 0);

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit;
}

if ($action === 'update_role') {
    $role = $_POST['role'] ?? '';
    $roleStmt = $pdo->prepare('SELECT role_id FROM roles WHERE role_name=?');
    $roleStmt->execute([$role]);
    $roleId = $roleStmt->fetchColumn();

    if (!$roleId) { echo json_encode(['success' => false, 'message' => 'Invalid role.']); exit; }

    $pdo->prepare('UPDATE users SET role_id=? WHERE user_id=?')->execute([$roleId, $targetUserId]);
    log_activity($pdo, (int) $_SESSION['user_id'], 'role_updated', "user #{$targetUserId} -> {$role}");
    echo json_encode(['success' => true, 'message' => 'Role updated.']);
    exit;
}

if ($action === 'toggle_status') {
    $stmt = $pdo->prepare('SELECT status FROM users WHERE user_id=?');
    $stmt->execute([$targetUserId]);
    $current = $stmt->fetchColumn();
    $new = $current === 'active' ? 'suspended' : 'active';

    $pdo->prepare('UPDATE users SET status=? WHERE user_id=?')->execute([$new, $targetUserId]);
    log_activity($pdo, (int) $_SESSION['user_id'], 'status_toggled', "user #{$targetUserId} -> {$new}");
    echo json_encode(['success' => true, 'new_status' => $new]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
