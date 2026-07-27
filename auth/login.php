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
        $email    = strtolower(clean($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // brute-force throttle
        $attemptsKey = 'login_attempts_' . md5($email);
        $lockKey = 'login_lock_' . md5($email);
        if (!empty($_SESSION[$lockKey]) && $_SESSION[$lockKey] > time()) {
            $errors[] = 'Too many failed attempts. Try again in a few minutes.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE u.email = ?'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
                if ($_SESSION[$attemptsKey] >= MAX_LOGIN_ATTEMPTS) {
                    $_SESSION[$lockKey] = time() + (LOGIN_LOCKOUT_MINUTES * 60);
                    $errors[] = 'Too many failed attempts. Account temporarily locked.';
                } else {
                    $errors[] = 'Invalid email or password.';
                }
                log_activity($pdo, $user['user_id'] ?? null, 'login_failed', $email);
            } elseif ((int)$user['is_verified'] !== 1) {
                $errors[] = 'Please verify your email before logging in.';
            } elseif ($user['status'] === 'suspended') {
                $errors[] = 'This account has been suspended. Contact your administrator.';
            } else {
                unset($_SESSION[$attemptsKey], $_SESSION[$lockKey]);
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['user'] = [
                    'user_id'    => (int) $user['user_id'],
                    'full_name'  => $user['full_name'],
                    'email'      => $user['email'],
                    'avatar'     => $user['avatar'],
                    'role_name'  => $user['role_name'],
                    'theme_pref' => $user['theme_pref'],
                ];

                $pdo->prepare(
                    'INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent) VALUES (?, ?, ?, ?)'
                )->execute([session_id(), $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);

                log_activity($pdo, (int)$user['user_id'], 'login_success');
                header('Location: ' . APP_URL . '/dashboard/index.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Sign in — TaskNova';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-page">
  <div class="auth-visual d-none d-lg-flex">
    <div class="auth-visual-content">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <a href="<?= APP_URL ?>/" class="auth-brand mb-0"><i class="bi bi-diagram-3-fill"></i> TaskNova</a>
        <?php $widgetVariant = 'onDark'; require __DIR__ . '/../includes/theme_lang_widget.php'; ?>
      </div>
      <h2><?= htmlspecialchars(t('auth.welcome_back')) ?></h2>
      <p><?= htmlspecialchars(t('auth.welcome_back_sub')) ?></p>
    </div>
  </div>
  <div class="auth-form-side">
    <div class="auth-card">
      <div class="d-flex align-items-center justify-content-between d-lg-none mb-3">
        <a href="<?= APP_URL ?>/" class="text-decoration-none fw-bold"><i class="bi bi-diagram-3-fill text-primary"></i> TaskNova</a>
        <?php $widgetVariant = 'default'; require __DIR__ . '/../includes/theme_lang_widget.php'; ?>
      </div>
      <h3><?= htmlspecialchars(t('auth.sign_in_title')) ?></h3>
      <p class="text-muted mb-4"><?= htmlspecialchars(t('auth.sign_in_sub')) ?></p>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?></ul>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars(t('auth.email_label')) ?></label>
          <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <div class="d-flex justify-content-between">
            <label class="form-label"><?= htmlspecialchars(t('auth.password_label')) ?></label>
            <a href="<?= APP_URL ?>/auth/forgot_password.php" class="small"><?= htmlspecialchars(t('auth.forgot_password')) ?></a>
          </div>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100"><?= htmlspecialchars(t('auth.sign_in_button')) ?></button>
      </form>
      <p class="text-center mt-4 mb-0"><?= htmlspecialchars(t('auth.no_account')) ?> <a href="<?= APP_URL ?>/auth/register.php"><?= htmlspecialchars(t('auth.create_one')) ?></a></p>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
