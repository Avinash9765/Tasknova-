<?php
/**
 * TaskNova — Database Connection (PDO, prepared-statement ready)
 * Uses environment variables when available (safer for InfinityFree/production),
 * falls back to local dev defaults.
 */

declare(strict_types=1);

// Host-specific secrets (git-ignored); see config/config.local.php.example.
if (is_file(__DIR__ . '/config.local.php')) { require_once __DIR__ . '/config.local.php'; }

// Prefer constants from config.local.php (works even where putenv/getenv don't),
// then fall back to environment variables, then local-dev defaults.
$DB_HOST = defined('DB_HOST') ? DB_HOST : (getenv('DB_HOST') ?: 'localhost');
$DB_NAME = defined('DB_NAME') ? DB_NAME : (getenv('DB_NAME') ?: 'tasknova');
$DB_USER = defined('DB_USER') ? DB_USER : (getenv('DB_USER') ?: 'root');
$DB_PASS = defined('DB_PASS') ? DB_PASS : (getenv('DB_PASS') ?: '');

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
        ]
    );
} catch (PDOException $e) {
    error_log('DB Connection Error: ' . $e->getMessage());
    http_response_code(500);
    die('Service temporarily unavailable. Please try again later.');
}
