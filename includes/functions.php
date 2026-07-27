<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';

/* ---------------------------------------------------------
 * SESSION (secure cookie params must be set BEFORE session_start())
 * ------------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => (APP_ENV === 'production'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/i18n.php';

/* ---------------------------------------------------------
 * CSRF PROTECTION
 * ------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

/* ---------------------------------------------------------
 * SANITIZATION / VALIDATION
 * ------------------------------------------------------- */
function clean(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function is_valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/** Enforce: 8+ chars, 1 upper, 1 lower, 1 digit, 1 special */
function is_strong_password(string $password): bool
{
    return (bool) preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password);
}

/* ---------------------------------------------------------
 * AUTH GUARDS
 * ------------------------------------------------------- */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit;
    }
}

function require_role(array $allowedRoles): void
{
    require_login();
    $role = $_SESSION['user']['role_name'] ?? '';
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        die('403 — You do not have permission to access this page.');
    }
}

/* ---------------------------------------------------------
 * FLASH MESSAGES
 * ------------------------------------------------------- */
function flash(string $key, ?string $message = null)
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

/* ---------------------------------------------------------
 * OTP GENERATION
 * ------------------------------------------------------- */
function generate_otp(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/** Surfaces the OTP directly in the UI outside production, so local dev
 *  doesn't depend on real email delivery being configured. */
function dev_note_otp(string $otp): void
{
    if (APP_ENV !== 'production') {
        $_SESSION['dev_last_otp'] = $otp;
    }
}

/* ---------------------------------------------------------
 * ACTIVITY LOG
 * ------------------------------------------------------- */
function log_activity(PDO $pdo, ?int $userId, string $action, string $details = ''): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}

/* --- Goal helpers (shared by goals page + api/goals.php) --- */
const GOAL_METRICS = ['tasks_done', 'tasks_created'];
const GOAL_PERIODS = ['week', 'month', 'all'];

/** Start timestamp for a goal's period, or null for all-time. */
function goal_period_start(string $period): ?string
{
    $today = new DateTimeImmutable('today');
    if ($period === 'week')  return $today->modify('-' . (((int) $today->format('N')) - 1) . ' days')->format('Y-m-d 00:00:00');
    if ($period === 'month') return $today->format('Y-m-01 00:00:00');
    return null; // all-time
}

/** Current progress count for a goal metric within its period. */
function goal_progress(PDO $pdo, int $userId, string $metric, string $period): int
{
    $start = goal_period_start($period);
    if ($metric === 'tasks_created') {
        $sql = 'SELECT COUNT(*) FROM tasks WHERE created_by = ?' . ($start ? ' AND created_at >= ?' : '');
    } else { // tasks_done (default)
        $sql = 'SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = "done"' . ($start ? ' AND updated_at >= ?' : '');
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($start ? [$userId, $start] : [$userId]);
    return (int) $stmt->fetchColumn();
}

/* ---------------------------------------------------------
 * NOTIFICATIONS
 * ------------------------------------------------------- */
function push_notification(PDO $pdo, int $userId, string $title, string $message, ?string $link = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $title, $message, $link]);
}

/* ---------------------------------------------------------
 * SIMPLE MAILER WRAPPER
 * Sends via PHPMailer + SMTP whenever SMTP_USER/SMTP_PASS are configured;
 * otherwise falls back to logging the email (local dev with no SMTP set up).
 * ------------------------------------------------------- */
function send_email(string $to, string $subject, string $htmlBody): bool
{
    // Preferred on shared hosts that block SMTP (InfinityFree): send via Brevo's
    // HTTPS API (port 443, not firewalled). Falls through to SMTP, then logging.
    if (defined('BREVO_API_KEY') && BREVO_API_KEY !== '') {
        return send_email_brevo($to, $subject, $htmlBody);
    }

    if (SMTP_USER === '' || SMTP_PASS === '') {
        error_log("---- DEV EMAIL to {$to} ----\nSubject: {$subject}\n{$htmlBody}\n----------------------------");
        return true;
    }

    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) SMTP_PORT;

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

/* ---------------------------------------------------------
 * Send email via Brevo's transactional HTTP API (HTTPS/443).
 * Works on hosts that firewall SMTP ports, e.g. InfinityFree.
 * Returns true on 2xx, false otherwise (and logs the failure).
 * ------------------------------------------------------- */
function send_email_brevo(string $to, string $subject, string $htmlBody): bool
{
    $payload = json_encode([
        'sender'      => ['email' => MAIL_FROM_EMAIL, 'name' => MAIL_FROM_NAME],
        'to'          => [['email' => $to]],
        'subject'     => $subject,
        'htmlContent' => $htmlBody,
    ]);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . BREVO_API_KEY,
        ],
        CURLOPT_TIMEOUT        => 20,
    ]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($code >= 200 && $code < 300) {
        return true;
    }
    error_log("Brevo email failed (HTTP {$code}): " . ($err ?: $resp));
    return false;
}

function otp_email_template(string $name, string $otp): string
{
    return "
    <div style='font-family:Inter,Arial,sans-serif;max-width:480px;margin:auto;padding:32px;border:1px solid #e5e7eb;border-radius:12px'>
        <h2 style='color:#4F46E5;margin-bottom:4px'>TaskNova</h2>
        <p>Hi " . htmlspecialchars($name) . ",</p>
        <p>Your verification code is:</p>
        <div style='font-size:32px;font-weight:700;letter-spacing:8px;background:#0B1120;color:#fff;padding:16px;border-radius:8px;text-align:center'>{$otp}</div>
        <p style='color:#64748b;font-size:13px;margin-top:16px'>This code expires in " . OTP_EXPIRY_MINUTES . " minutes. If you didn't request this, you can ignore this email.</p>
    </div>";
}
