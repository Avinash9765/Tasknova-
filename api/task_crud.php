<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
require_login();

$userId = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

/** Verify the acting user has access to a project (owner or member) */
function user_can_access_project(PDO $pdo, int $projectId, int $userId): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM projects p LEFT JOIN project_members pm ON pm.project_id = p.project_id
         WHERE p.project_id = ? AND (p.owner_id = ? OR pm.user_id = ?)'
    );
    $stmt->execute([$projectId, $userId, $userId]);
    return (int) $stmt->fetchColumn() > 0;
}

switch ($action) {

    case 'create': {
        if (!verify_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

        $title    = clean($_POST['title'] ?? '');
        $desc     = clean($_POST['description'] ?? '');
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $priority = in_array($_POST['priority'] ?? '', ['low','medium','high','urgent'], true) ? $_POST['priority'] : 'medium';
        $status   = in_array($_POST['status'] ?? '', ['todo','in_progress','review','done'], true) ? $_POST['status'] : 'todo';
        $dueDate  = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        if ($title === '' || !user_can_access_project($pdo, $projectId, $userId)) {
            echo json_encode(['success' => false, 'message' => 'Invalid task data.']); exit;
        }

        $attachmentPath = null;
        if (!empty($_FILES['attachment']['name'])) {
            $attachmentPath = handle_upload($_FILES['attachment'], ATTACHMENT_UPLOAD_DIR, ATTACHMENT_MAX_SIZE);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO tasks (project_id, title, description, assigned_to, created_by, priority, status, due_date, attachment)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$projectId, $title, $desc, $userId, $userId, $priority, $status, $dueDate, $attachmentPath]);

        push_notification($pdo, $userId, 'Task created', "\"{$title}\" was added to your list.");
        log_activity($pdo, $userId, 'task_created', $title);

        echo json_encode(['success' => true, 'message' => 'Task created successfully.']);
        break;
    }

    case 'update': {
        if (!verify_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

        $taskId = (int) ($_POST['task_id'] ?? 0);
        $check = $pdo->prepare('SELECT project_id FROM tasks WHERE task_id=? AND (assigned_to=? OR created_by=?)');
        $check->execute([$taskId, $userId, $userId]);
        $task = $check->fetch();
        if (!$task) { echo json_encode(['success' => false, 'message' => 'Task not found or access denied.']); exit; }

        $title    = clean($_POST['title'] ?? '');
        $desc     = clean($_POST['description'] ?? '');
        $priority = in_array($_POST['priority'] ?? '', ['low','medium','high','urgent'], true) ? $_POST['priority'] : 'medium';
        $status   = in_array($_POST['status'] ?? '', ['todo','in_progress','review','done'], true) ? $_POST['status'] : 'todo';
        $dueDate  = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        $stmt = $pdo->prepare(
            'UPDATE tasks SET title=?, description=?, priority=?, status=?, due_date=? WHERE task_id=?'
        );
        $stmt->execute([$title, $desc, $priority, $status, $dueDate, $taskId]);

        echo json_encode(['success' => true, 'message' => 'Task updated successfully.']);
        break;
    }

    case 'delete': {
        if (!verify_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

        $taskId = (int) ($_POST['task_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE task_id=? AND (assigned_to=? OR created_by=?)');
        $stmt->execute([$taskId, $userId, $userId]);

        echo json_encode(['success' => $stmt->rowCount() > 0, 'message' => $stmt->rowCount() ? 'Task deleted.' : 'Task not found.']);
        break;
    }

    case 'get': {
        $taskId = (int) ($_GET['task_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM tasks WHERE task_id=? AND (assigned_to=? OR created_by=?)');
        $stmt->execute([$taskId, $userId, $userId]);
        $task = $stmt->fetch();
        echo json_encode(['success' => (bool) $task, 'task' => $task ?: null]);
        break;
    }

    // Lightweight status-only update — used by the Kanban board drag-and-drop.
    case 'set_status': {
        if (!verify_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Invalid CSRF token']); exit; }

        $taskId = (int) ($_POST['task_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['todo','in_progress','review','done'], true) ? $_POST['status'] : '';
        if ($status === '') { echo json_encode(['success'=>false,'message'=>'Invalid status.']); exit; }

        // Only the assignee or creator may move the task
        $check = $pdo->prepare('SELECT task_id FROM tasks WHERE task_id=? AND (assigned_to=? OR created_by=?)');
        $check->execute([$taskId, $userId, $userId]);
        if (!$check->fetch()) { echo json_encode(['success'=>false,'message'=>'Task not found or access denied.']); exit; }

        $pdo->prepare('UPDATE tasks SET status=? WHERE task_id=?')->execute([$status, $taskId]);
        echo json_encode(['success'=>true, 'message'=>'Task moved.']);
        break;
    }

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}

/** Shared secure file upload handler */
function handle_upload(array $file, string $targetDir, int $maxSize): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $maxSize) return null;
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) return null;

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = $targetDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) return null;

    return 'uploads/attachments/' . $filename;
}
