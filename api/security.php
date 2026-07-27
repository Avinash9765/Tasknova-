<?php
/**
 * TaskNova — Security actions API.
 * Revoke a tracked session (or all other sessions) for the signed-in
 * user. Only ever touches rows owned by the current user; the live
 * session cannot revoke itself. Each revoke is written to the audit log.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$userId  = (int) $_SESSION['user_id'];
$current = session_id();
$action  = $_POST['action'] ?? '';

if ($action === 'revoke_session') {
    $sid = (string) ($_POST['session_id'] ?? '');
    if ($sid === '' || $sid === $current) {
        echo json_encode(['success' => false, 'message' => 'You cannot revoke your current session.']);
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE session_id = ? AND user_id = ?');
    $stmt->execute([$sid, $userId]);
    $n = $stmt->rowCount();
    if ($n > 0) { log_activity($pdo, $userId, 'session_revoked', 'Revoked a device session'); }
    echo json_encode(['success' => $n > 0, 'revoked' => $n, 'message' => $n > 0 ? 'Session revoked.' : 'Session not found.']);
    exit;
}

if ($action === 'revoke_others') {
    $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE user_id = ? AND session_id <> ?');
    $stmt->execute([$userId, $current]);
    $n = $stmt->rowCount();
    if ($n > 0) { log_activity($pdo, $userId, 'sessions_revoked_all', "Signed out {$n} other session(s)"); }
    echo json_encode(['success' => true, 'revoked' => $n, 'message' => $n > 0 ? "Signed out {$n} other session(s)." : 'No other sessions to sign out.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
