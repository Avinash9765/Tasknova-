<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

if (!verify_csrf($_POST['csrf_token'] ?? '')) { echo json_encode(['success' => false]); exit; }

$theme = in_array($_POST['theme'] ?? '', ['light', 'dark', 'bright'], true) ? $_POST['theme'] : 'light';

setcookie('tasknova_theme', $theme, [
    'expires'  => time() + 60 * 60 * 24 * 365,
    'path'     => '/',
    'secure'   => (APP_ENV === 'production'),
    'httponly' => false,
    'samesite' => 'Lax',
]);

if (is_logged_in()) {
    $userId = (int) $_SESSION['user_id'];
    $pdo->prepare('UPDATE users SET theme_pref=? WHERE user_id=?')->execute([$theme, $userId]);
    $_SESSION['user']['theme_pref'] = $theme;
}

echo json_encode(['success' => true]);
