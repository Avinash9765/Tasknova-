<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 10');
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll();

    $unread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $unread->execute([$userId]);

    echo json_encode(['success' => true, 'notifications' => $notifications, 'unread_count' => (int) $unread->fetchColumn()]);
    exit;
}

if ($action === 'mark_read') {
    $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$userId]);
    echo json_encode(['success' => true]);
    exit;
}

// ---- Notifications Center: mark a single one read ----
if ($action === 'mark_one') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success' => false]); exit; }
    $id = (int) ($_POST['notification_id'] ?? 0);
    $pdo->prepare('UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?')->execute([$id, $userId]);
    echo json_encode(['success' => true]);
    exit;
}

// ---- Notifications Center: clear all ----
if ($action === 'clear') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success' => false]); exit; }
    $pdo->prepare('DELETE FROM notifications WHERE user_id=?')->execute([$userId]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
