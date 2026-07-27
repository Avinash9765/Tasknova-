<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

if (is_logged_in()) { header('Location: ' . APP_URL . '/dashboard/index.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    } else {
        $name     = clean($_POST['full_name'] ?? '');
        $email    = strtolower(clean($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['confirm_password'] ?? '');

        if ($name === '' || strlen($name) < 2) $errors[] = 'Please enter your full name.';
        if (!is_valid_email($email)) $errors[] = 'Please enter a valid email address.';
        if (!is_strong_password($password)) $errors[] = 'Password must be 8+ characters and include upper, lower, number, and special character.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT user_id, is_verified FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $existing = $stmt->fetch();

            if ($existing && (int)$existing['is_verified'] === 1) {
                $errors[] = 'An account with this email already exists. Try logging in.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);

                if ($existing) {
                    $userId = (int) $existing['user_id'];
                    $upd = $pdo->prepare('UPDATE users SET full_name=?, password_hash=? WHERE user_id=?');
                    $upd->execute([$name, $hash, $userId]);
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, 3)'
                    );
                    $ins->execute([$name, $email, $hash]);
                    $userId = (int) $pdo->lastInsertId();
                }

                // Generate + store OTP
                $otp = generate_otp();
                $expires = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
                $pdo->prepare(
                    'INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) VALUES (?, ?, "registration", ?)'
                )->execute([$userId, $otp, $expires]);

                dev_note_otp($otp);
                send_email($email, 'Verify your TaskNova account', otp_email_template($name, $otp));
                log_activity($pdo, $userId, 'register_attempt', $email);

                $_SESSION['pending_verify_user_id'] = $userId;
                $_SESSION['pending_verify_email'] = $email;
                header('Location: ' . APP_URL . '/auth/verify_otp.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Create your account — TaskNova';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-page">
  <div class="auth-visual d-none d-lg-flex">
    <div class="auth-visual-content">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <a href="<?= APP_URL ?>/" class="auth-brand mb-0"><i class="bi bi-diagram-3-fill"></i> TaskNova</a>
        <?php $widgetVariant = 'onDark'; require __DIR__ . '/../includes/theme_lang_widget.php'; ?>
      </div>
      <h2><?= htmlspecialchars(t('auth.join_title')) ?></h2>
      <p><?= htmlspecialchars(t('auth.join_sub')) ?></p>
    </div>
  </div>
  <div class="auth-form-side">
    <div class="auth-card">
      <div class="d-flex align-items-center justify-content-between d-lg-none mb-3">
        <a href="<?= APP_URL ?>/" class="text-decoration-none fw-bold"><i class="bi bi-diagram-3-fill text-primary"></i> TaskNova</a>
        <?php $widgetVariant = 'default'; require __DIR__ . '/../includes/theme_lang_widget.php'; ?>
      </div>
      <h3><?= htmlspecialchars(t('auth.register_title')) ?></h3>
      <p class="text-muted mb-4"><?= htmlspecialchars(t('auth.register_sub')) ?></p>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?></ul>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate id="registerForm">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.name_label')) ?></label>
          <input type="text" name="full_name" class="form-control" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.email_label')) ?></label>
          <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.password_label')) ?></label>
          <input type="password" name="password" id="password" class="form-control" required>
          <div class="form-text">8+ characters, with upper, lower, number &amp; special character.</div>
        </div>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.confirm_password')) ?></label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100"><?= htmlspecialchars(t('auth.register_button')) ?></button>
      </form>
      <p class="text-center mt-4 mb-0"><?= htmlspecialchars(t('auth.have_account')) ?> <a href="<?= APP_URL ?>/auth/login.php"><?= htmlspecialchars(t('auth.sign_in_link')) ?></a></p>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
