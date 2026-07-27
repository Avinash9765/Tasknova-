<?php
/**
 * TaskNova — Sticky Notes API (per-user personal notes).
 * Actions: list (GET), save (create/update, POST), delete (POST).
 * Every write verifies the note belongs to the signed-in user.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
const NOTE_COLORS = ['yellow', 'green', 'blue', 'pink', 'purple', 'orange'];

if ($action === 'list') {
    $stmt = $pdo->prepare('SELECT note_id, body, color, updated_at FROM sticky_notes WHERE user_id = ? ORDER BY updated_at DESC');
    $stmt->execute([$userId]);
    echo json_encode(['success' => true, 'notes' => $stmt->fetchAll()]);
    exit;
}

// writes require CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

if ($action === 'save') {
    $noteId = (int) ($_POST['note_id'] ?? 0);
    $body   = (string) ($_POST['body'] ?? '');
    if (mb_strlen($body) > 5000) { $body = mb_substr($body, 0, 5000); }
    $color  = (string) ($_POST['color'] ?? 'yellow');
    if (!in_array($color, NOTE_COLORS, true)) { $color = 'yellow'; }

    if ($noteId > 0) {
        // update only if owned
        $own = $pdo->prepare('SELECT note_id FROM sticky_notes WHERE note_id = ? AND user_id = ?');
        $own->execute([$noteId, $userId]);
        if (!$own->fetch()) { echo json_encode(['success' => false, 'message' => 'Note not found.']); exit; }
        $upd = $pdo->prepare('UPDATE sticky_notes SET body = ?, color = ? WHERE note_id = ? AND user_id = ?');
        $upd->execute([$body, $color, $noteId, $userId]);
        echo json_encode(['success' => true, 'note_id' => $noteId]);
        exit;
    }
    $ins = $pdo->prepare('INSERT INTO sticky_notes (user_id, body, color) VALUES (?, ?, ?)');
    $ins->execute([$userId, $body, $color]);
    echo json_encode(['success' => true, 'note_id' => (int) $pdo->lastInsertId(), 'created' => true]);
    exit;
}

if ($action === 'delete') {
    $noteId = (int) ($_POST['note_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM sticky_notes WHERE note_id = ? AND user_id = ?');
    $del->execute([$noteId, $userId]);
    echo json_encode(['success' => $del->rowCount() > 0]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
