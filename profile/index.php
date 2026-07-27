<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'profile') {
        $name = clean($_POST['full_name'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        if ($name === '') { $errors[] = 'Name is required.'; }
        else {
            $avatarPath = null;
            if (!empty($_FILES['avatar']['name'])) {
                $file = $_FILES['avatar'];
                if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= AVATAR_MAX_SIZE) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);
                    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    if (isset($allowed[$mime])) {
                        $filename = 'avatar_' . $userId . '_' . time() . '.' . $allowed[$mime];
                        if (!is_dir(AVATAR_UPLOAD_DIR)) mkdir(AVATAR_UPLOAD_DIR, 0755, true);
                        move_uploaded_file($file['tmp_name'], AVATAR_UPLOAD_DIR . $filename);
                        $avatarPath = 'uploads/avatars/' . $filename;
                    } else {
                        $errors[] = 'Avatar must be a JPG, PNG, or WEBP image.';
                    }
                }
            }

            if (empty($errors)) {
                if ($avatarPath) {
                    $pdo->prepare('UPDATE users SET full_name=?, phone=?, avatar=? WHERE user_id=?')
                        ->execute([$name, $phone, $avatarPath, $userId]);
                    $_SESSION['user']['avatar'] = $avatarPath;
                } else {
                    $pdo->prepare('UPDATE users SET full_name=?, phone=? WHERE user_id=?')
                        ->execute([$name, $phone, $userId]);
                }
                $_SESSION['user']['full_name'] = $name;
                $success = 'Profile updated successfully.';
            }
        }
    }

    if ($formType === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id=?');
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current, $hash)) $errors[] = 'Current password is incorrect.';
        elseif (!is_strong_password($new)) $errors[] = 'New password does not meet strength requirements.';
        elseif ($new !== $confirm) $errors[] = 'New passwords do not match.';
        else {
            $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')
                ->execute([password_hash($new, PASSWORD_BCRYPT), $userId]);
            log_activity($pdo, $userId, 'password_changed');
            $success = 'Password changed successfully.';
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id=?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

$pageTitle = 'My Profile — TaskNova';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>
<div class="app-shell">
  <div class="container-fluid px-4 py-4">
    <h2 class="page-title mb-4"><?= htmlspecialchars(t('profile.heading')) ?></h2>

    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo htmlspecialchars($e).'<br>'; ?></div><?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-5">
        <div class="app-card text-center">
          <img src="<?= APP_URL . '/' . htmlspecialchars($user['avatar']) ?>" class="avatar-lg mb-3" alt="avatar">
          <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="form_type" value="profile">
            <div class="mb-3 text-start">
              <label class="form-label"><?= htmlspecialchars(t('profile.name_label')) ?></label>
              <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
            </div>
            <div class="mb-3 text-start">
              <label class="form-label"><?= htmlspecialchars(t('profile.phone_label')) ?></label>
              <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
            </div>
            <div class="mb-3 text-start">
              <label class="form-label"><?= htmlspecialchars(t('profile.avatar_label')) ?></label>
              <input type="file" name="avatar" class="form-control">
            </div>
            <div class="mb-3 text-start">
              <label class="form-label"><?= htmlspecialchars(t('profile.email_label')) ?></label>
              <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
            </div>
            <button type="submit" class="btn btn-primary w-100"><?= htmlspecialchars(t('profile.save_changes')) ?></button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="app-card">
          <h6 class="card-heading"><?= htmlspecialchars(t('profile.change_password')) ?></h6>
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="form_type" value="password">
            <div class="mb-3">
              <label class="form-label"><?= htmlspecialchars(t('profile.current_password')) ?></label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><?= htmlspecialchars(t('auth.new_password')) ?></label>
              <input type="password" name="new_password" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><?= htmlspecialchars(t('auth.confirm_password')) ?></label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-outline-primary"><?= htmlspecialchars(t('profile.update_password')) ?></button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
