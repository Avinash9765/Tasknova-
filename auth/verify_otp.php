<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['pending_verify_user_id'])) {
    header('Location: ' . APP_URL . '/auth/register.php');
    exit;
}
$userId = (int) $_SESSION['pending_verify_user_id'];
$email  = $_SESSION['pending_verify_email'] ?? '';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid session token.';
    } else {
        $code = clean($_POST['otp'] ?? '');
        $stmt = $pdo->prepare(
            'SELECT * FROM otp_verifications WHERE user_id=? AND purpose="registration" AND is_used=0 ORDER BY otp_id DESC LIMIT 1'
        );
        $stmt->execute([$userId]);
        $record = $stmt->fetch();

        if (!$record) {
            $errors[] = 'No pending verification found. Please request a new code.';
        } elseif (strtotime($record['expires_at']) < time()) {
            $errors[] = 'This code has expired. Please request a new one.';
        } elseif (!hash_equals($record['otp_code'], $code)) {
            $errors[] = 'Incorrect verification code.';
        } else {
            $pdo->prepare('UPDATE otp_verifications SET is_used=1 WHERE otp_id=?')->execute([$record['otp_id']]);
            $pdo->prepare('UPDATE users SET is_verified=1 WHERE user_id=?')->execute([$userId]);
            push_notification($pdo, $userId, 'Welcome to TaskNova 🎉', 'Your account is verified. Start by creating your first project.');
            log_activity($pdo, $userId, 'email_verified');
            unset($_SESSION['pending_verify_user_id'], $_SESSION['pending_verify_email']);
            $success = true;
        }
    }
}

$pageTitle = 'Verify your email — TaskNova';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-page auth-page-centered">
  <div class="auth-card text-center">
    <div class="d-flex align-items-center justify-content-end mb-2">
      <?php $widgetVariant = 'default'; require __DIR__ . '/../includes/theme_lang_widget.php'; ?>
    </div>
    <i class="bi bi-envelope-check display-4 text-primary"></i>
    <h3 class="mt-3"><?= htmlspecialchars(t('auth.verify_title')) ?></h3>
    <p class="text-muted"><?= htmlspecialchars(t('auth.verify_sub')) ?> <strong><?= htmlspecialchars($email) ?></strong></p>

    <?php if ($success): ?>
      <div class="alert alert-success">Email verified! You can now <a href="<?= APP_URL ?>/auth/login.php"><?= htmlspecialchars(t('auth.sign_in_link')) ?></a>.</div>
    <?php else: ?>
      <?php if (APP_ENV !== 'production' && !empty($_SESSION['dev_last_otp'])): ?>
        <div class="alert alert-info" id="devOtpHint"><?= htmlspecialchars(t('auth.dev_mode_hint')) ?> <strong><?= htmlspecialchars($_SESSION['dev_last_otp']) ?></strong></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger"><?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
      <?php endif; ?>
      <form method="POST" id="otpForm">
        <?= csrf_field() ?>
        <div class="otp-input-group mb-3">
          <input type="text" name="otp" class="form-control otp-input" maxlength="6" pattern="\d{6}" required autofocus placeholder="000000">
        </div>
        <button type="submit" class="btn btn-primary w-100"><?= htmlspecialchars(t('auth.verify_button')) ?></button>
      </form>
      <button id="resendOtp" class="btn btn-link mt-3" data-user-id="<?= $userId ?>"><?= htmlspecialchars(t('auth.resend_code')) ?></button>
      <div id="resendMsg" class="small text-muted"></div>
    <?php endif; ?>
  </div>
</div>
<script>
const DEV_MODE_HINT = <?= json_encode(t('auth.dev_mode_hint')) ?>;
</script>
<script>
document.getElementById('resendOtp')?.addEventListener('click', async function () {
  const btn = this;
  const msg = document.getElementById('resendMsg');
  btn.disabled = true;
  const formData = new FormData();
  formData.append('user_id', btn.dataset.userId);
  try {
    const res = await fetch(`<?= APP_URL ?>/api/resend_otp.php`, { method: 'POST', body: formData });
    const data = await res.json();
    msg.textContent = data.message;
    msg.className = data.success ? 'small text-success' : 'small text-danger';
    if (data.dev_otp) {
      let hint = document.getElementById('devOtpHint');
      if (!hint) {
        hint = document.createElement('div');
        hint.id = 'devOtpHint';
        hint.className = 'alert alert-info';
        document.getElementById('otpForm').before(hint);
      }
      hint.innerHTML = `${DEV_MODE_HINT} <strong>${data.dev_otp}</strong>`;
    }
  } catch (e) {
    msg.textContent = 'Something went wrong. Please try again.';
  }
  setTimeout(() => { btn.disabled = false; }, 60000);
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
