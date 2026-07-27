<?php
/**
 * Run ONCE from CLI (or browser, then delete this file) to create the first admin:
 *   php database/seed_admin.php
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$name  = 'System Admin';
$email = 'admin@tasknova.app';
$plainPassword = 'Admin@123'; // change immediately after first login

$hash = password_hash($plainPassword, PASSWORD_BCRYPT);

$stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->execute([$email]);

if ($stmt->fetch()) {
    echo "Admin already exists.\n";
} else {
    $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role_id, is_verified) VALUES (?, ?, ?, 1, 1)'
    )->execute([$name, $email, $hash]);
    echo "Admin created:\n  email: {$email}\n  password: {$plainPassword}\n  ⚠ Change this password immediately.\n";
}
