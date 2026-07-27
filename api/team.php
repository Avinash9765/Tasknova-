<?php
/**
 * TaskNova — Team management API.
 * Add / remove members on a project. Only the project owner (or an admin)
 * may modify a project's team; the owner can never be removed.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId  = (int) $_SESSION['user_id'];
$isAdmin = ((current_user()['role_name'] ?? '') === 'admin');
$action  = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

/** Current user may manage this project's team? */
function can_manage_project(PDO $pdo, int $projectId, int $userId, bool $isAdmin): array
{
    $stmt = $pdo->prepare('SELECT project_id, project_name, owner_id FROM projects WHERE project_id = ?');
    $stmt->execute([$projectId]);
    $p = $stmt->fetch();
    if (!$p) return [false, null];
    return [($isAdmin || (int) $p['owner_id'] === $userId), $p];
}

$projectId = (int) ($_POST['project_id'] ?? 0);
$targetId  = (int) ($_POST['user_id'] ?? 0);
[$allowed, $project] = can_manage_project($pdo, $projectId, $userId, $isAdmin);
if (!$project) { echo json_encode(['success' => false, 'message' => 'Project not found.']); exit; }
if (!$allowed) { echo json_encode(['success' => false, 'message' => 'Only the project owner can manage its team.']); exit; }

if ($action === 'add_member') {
    // target must be a real, active user and not the owner
    $u = $pdo->prepare('SELECT user_id, full_name, avatar FROM users WHERE user_id = ? AND status = "active"');
    $u->execute([$targetId]);
    $target = $u->fetch();
    if (!$target) { echo json_encode(['success' => false, 'message' => 'User not found.']); exit; }
    if ((int) $project['owner_id'] === $targetId) { echo json_encode(['success' => false, 'message' => 'The owner is already on the team.']); exit; }

    $ins = $pdo->prepare('INSERT IGNORE INTO project_members (project_id, user_id) VALUES (?, ?)');
    $ins->execute([$projectId, $targetId]);
    if ($ins->rowCount() === 0) { echo json_encode(['success' => false, 'message' => 'Already a member.']); exit; }

    log_activity($pdo, $userId, 'member_added', "Added a member to {$project['project_name']}");
    push_notification($pdo, $targetId, 'Added to a project',
        (current_user()['full_name'] ?? 'Someone') . " added you to \"{$project['project_name']}\".", '/projects/index.php');

    echo json_encode(['success' => true, 'message' => 'Member added.',
        'member' => ['user_id' => (int) $target['user_id'], 'full_name' => $target['full_name'], 'avatar' => $target['avatar']]]);
    exit;
}

if ($action === 'remove_member') {
    if ((int) $project['owner_id'] === $targetId) { echo json_encode(['success' => false, 'message' => 'The owner cannot be removed.']); exit; }
    $del = $pdo->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?');
    $del->execute([$projectId, $targetId]);
    if ($del->rowCount() > 0) { log_activity($pdo, $userId, 'member_removed', "Removed a member from {$project['project_name']}"); }
    echo json_encode(['success' => $del->rowCount() > 0, 'message' => 'Member removed.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
