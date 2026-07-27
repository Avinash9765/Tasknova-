<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

$userId = (int) ($_POST['user_id'] ?? 0);
if (!$userId || empty($_SESSION['pending_verify_user_id']) || $userId !== (int)$_SESSION['pending_verify_user_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$stmt = $pdo->prepare('SELECT full_name, email FROM users WHERE user_id=?');
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit;
}

// Rate limit: max 1 resend per 60s
if (!empty($_SESSION['last_otp_resend']) && time() - $_SESSION['last_otp_resend'] < 60) {
    echo json_encode(['success' => false, 'message' => 'Please wait before requesting another code.']);
    exit;
}

$otp = generate_otp();
$expires = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
$pdo->prepare('INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) VALUES (?, ?, "registration", ?)')
    ->execute([$userId, $otp, $expires]);

dev_note_otp($otp);
send_email($user['email'], 'Your new TaskNova verification code', otp_email_template($user['full_name'], $otp));
$_SESSION['last_otp_resend'] = time();

$response = ['success' => true, 'message' => 'A new code has been sent.'];
if (APP_ENV !== 'production') {
    $response['dev_otp'] = $otp;
}
echo json_encode($response);
