<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if (is_logged_in()) {
    $pdo->prepare('DELETE FROM user_sessions WHERE session_id=?')->execute([session_id()]);
    log_activity($pdo, (int)$_SESSION['user_id'], 'logout');
}

$_SESSION = [];
session_destroy();
header('Location: ' . APP_URL . '/auth/login.php');
exit;
