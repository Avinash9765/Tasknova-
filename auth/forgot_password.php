<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

$sent = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid session token.';
    } else {
        $email = strtolower(clean($_POST['email'] ?? ''));
        $stmt = $pdo->prepare('SELECT user_id, full_name FROM users WHERE email=? AND is_verified=1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always show success (avoid user enumeration) but only actually send if user exists
        if ($user) {
            $otp = generate_otp();
            $expires = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
            $pdo->prepare('INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) VALUES (?, ?, "password_reset", ?)')
                ->execute([$user['user_id'], $otp, $expires]);
            dev_note_otp($otp);
            send_email($email, 'Reset your TaskNova password', otp_email_template($user['full_name'], $otp));
            $_SESSION['reset_user_id'] = (int) $user['user_id'];
            $_SESSION['reset_email'] = $email;
        }
        $sent = true;
    }
}

$pageTitle = 'Forgot password — TaskNova';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-page auth-page-centered">
  <div class="auth-card">
    <div class="d-flex align-items-center justify-content-end mb-2">
      <?php $widgetVariant = 'default'; require __DIR__ . '/../includes/theme_lang_widget.php'; ?>
    </div>
    <h3><?= htmlspecialchars(t('auth.forgot_title')) ?></h3>
    <p class="text-muted mb-4"><?= htmlspecialchars(t('auth.forgot_sub')) ?></p>

    <?php if ($sent): ?>
      <div class="alert alert-success"><?= htmlspecialchars(t('auth.forgot_sent')) ?></div>
      <a href="<?= APP_URL ?>/auth/reset_password.php" class="btn btn-primary w-100"><?= htmlspecialchars(t('auth.have_code')) ?></a>
    <?php else: ?>
      <?php if ($errors): ?><div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div><?php endif; ?>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.email_label')) ?></label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100"><?= htmlspecialchars(t('auth.send_code')) ?></button>
      </form>
    <?php endif; ?>
    <p class="text-center mt-4 mb-0"><a href="<?= APP_URL ?>/auth/login.php"><?= htmlspecialchars(t('auth.back_to_sign_in')) ?></a></p>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
