<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['reset_user_id'])) {
    header('Location: ' . APP_URL . '/auth/forgot_password.php');
    exit;
}
$userId = (int) $_SESSION['reset_user_id'];
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid session token.';
    } else {
        $code = clean($_POST['otp'] ?? '');
        $newPass = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare(
            'SELECT * FROM otp_verifications WHERE user_id=? AND purpose="password_reset" AND is_used=0 ORDER BY otp_id DESC LIMIT 1'
        );
        $stmt->execute([$userId]);
        $record = $stmt->fetch();

        if (!$record) {
            $errors[] = 'No pending reset request found.';
        } elseif (strtotime($record['expires_at']) < time()) {
            $errors[] = 'This code has expired. Please request a new one.';
        } elseif (!hash_equals($record['otp_code'], $code)) {
            $errors[] = 'Incorrect verification code.';
        } elseif (!is_strong_password($newPass)) {
            $errors[] = 'Password must be 8+ characters and include upper, lower, number, and special character.';
        } elseif ($newPass !== $confirm) {
            $errors[] = 'Passwords do not match.';
        } else {
            $pdo->prepare('UPDATE otp_verifications SET is_used=1 WHERE otp_id=?')->execute([$record['otp_id']]);
            $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')
                ->execute([password_hash($newPass, PASSWORD_BCRYPT), $userId]);
            log_activity($pdo, $userId, 'password_reset');
            unset($_SESSION['reset_user_id'], $_SESSION['reset_email']);
            $success = true;
        }
    }
}

$pageTitle = 'Set new password — TaskNova';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-page auth-page-centered">
  <div class="auth-card">
    <div class="d-flex align-items-center justify-content-end mb-2">
      <?php $widgetVariant = 'default'; require __DIR__ . '/../includes/theme_lang_widget.php'; ?>
    </div>
    <h3><?= htmlspecialchars(t('auth.reset_title')) ?></h3>
    <?php if ($success): ?>
      <div class="alert alert-success">Your password has been reset. You can now <a href="<?= APP_URL ?>/auth/login.php"><?= htmlspecialchars(t('auth.sign_in_link')) ?></a>.</div>
    <?php else: ?>
      <p class="text-muted mb-3"><?= htmlspecialchars(t('auth.reset_sub')) ?></p>
      <?php if (APP_ENV !== 'production' && !empty($_SESSION['dev_last_otp'])): ?>
        <div class="alert alert-info"><?= htmlspecialchars(t('auth.dev_mode_hint')) ?> <strong><?= htmlspecialchars($_SESSION['dev_last_otp']) ?></strong></div>
      <?php endif; ?>
      <?php if ($errors): ?><div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div><?php endif; ?>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.otp_label')) ?></label>
          <input type="text" name="otp" maxlength="6" class="form-control otp-input" required>
        </div>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.new_password')) ?></label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.confirm_password')) ?></label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100"><?= htmlspecialchars(t('auth.reset_button')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
