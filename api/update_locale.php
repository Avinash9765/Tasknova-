<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

if (!verify_csrf($_POST['csrf_token'] ?? '')) { echo json_encode(['success' => false]); exit; }

$locale = $_POST['locale'] ?? '';
if (!isset(AVAILABLE_LOCALES[$locale])) { echo json_encode(['success' => false]); exit; }

$_SESSION['locale'] = $locale;
setcookie('tasknova_locale', $locale, [
    'expires'  => time() + 60 * 60 * 24 * 365,
    'path'     => '/',
    'secure'   => (APP_ENV === 'production'),
    'httponly' => false,
    'samesite' => 'Lax',
]);

if (is_logged_in()) {
    $userId = (int) $_SESSION['user_id'];
    $pdo->prepare('UPDATE users SET locale=? WHERE user_id=?')->execute([$locale, $userId]);
    $_SESSION['user']['locale'] = $locale;
}

echo json_encode(['success' => true]);
