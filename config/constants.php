<?php
declare(strict_types=1);

// Load host-specific secrets (DB creds, APP_URL) if present. This file is
// git-ignored so your production password is never committed. See
// config/config.local.php.example. It uses putenv(), so the getenv() calls
// below pick the values up automatically.
if (is_file(__DIR__ . '/config.local.php')) { require_once __DIR__ . '/config.local.php'; }

// ---- App ----
define('APP_NAME', 'TaskNova');
// APP_URL_OVERRIDE / APP_ENV_OVERRIDE come from config.local.php (constants, so
// they work on hosts that ignore putenv). Env vars and local defaults follow.
define('APP_URL', defined('APP_URL_OVERRIDE') ? APP_URL_OVERRIDE : (getenv('APP_URL') ?: 'http://localhost/tasknova'));
define('APP_ENV', defined('APP_ENV_OVERRIDE') ? APP_ENV_OVERRIDE : (getenv('APP_ENV') ?: 'development')); // development | production

// ---- Security ----
define('OTP_EXPIRY_MINUTES', 10);
define('RESET_TOKEN_EXPIRY_MINUTES', 30);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('SESSION_LIFETIME', 60 * 60 * 2); // 2 hours

// ---- Uploads ----
define('AVATAR_UPLOAD_DIR', __DIR__ . '/../uploads/avatars/');
define('AVATAR_MAX_SIZE', 2 * 1024 * 1024); // 2MB
define('ATTACHMENT_UPLOAD_DIR', __DIR__ . '/../uploads/attachments/');
define('ATTACHMENT_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// ---- Mail (SMTP — fill in via environment variables on the server) ----
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM', getenv('SMTP_FROM') ?: 'no-reply@tasknova.app');
define('SMTP_FROM_NAME', 'TaskNova');

// ---- HTTP email API (Brevo) — the reliable way to send mail on hosts that
// block SMTP (e.g. InfinityFree). It uses HTTPS (port 443), which is not
// firewalled. Set BREVO_API_KEY_OVERRIDE + MAIL_FROM_OVERRIDE (a Brevo-verified
// sender address) in config.local.php. When a key is present, send_email()
// uses this instead of SMTP. ----
define('BREVO_API_KEY',  defined('BREVO_API_KEY_OVERRIDE') ? BREVO_API_KEY_OVERRIDE : (getenv('BREVO_API_KEY') ?: ''));
define('MAIL_FROM_EMAIL', defined('MAIL_FROM_OVERRIDE') ? MAIL_FROM_OVERRIDE : (getenv('MAIL_FROM') ?: SMTP_FROM));
define('MAIL_FROM_NAME',  defined('MAIL_FROM_NAME_OVERRIDE') ? MAIL_FROM_NAME_OVERRIDE : (getenv('MAIL_FROM_NAME') ?: SMTP_FROM_NAME));

// ---- Error display (never show raw errors in production) ----
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(0);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}
