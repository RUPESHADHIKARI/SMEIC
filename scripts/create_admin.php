<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/config/database.php';

if (APP_ENV !== 'production') {
    fwrite(STDERR, "Set SMEIC_ENV=production before creating the production administrator.\n");
    exit(1);
}

$email = trim((string)getenv('SMEIC_ADMIN_EMAIL'));
$password = (string)getenv('SMEIC_ADMIN_PASSWORD');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 16) {
    fwrite(STDERR, "Set a valid SMEIC_ADMIN_EMAIL and a unique SMEIC_ADMIN_PASSWORD of at least 16 characters.\n");
    exit(1);
}

$pdo = db();
$existing = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
if ($existing > 0) {
    fwrite(STDERR, "An administrator already exists; no account was changed.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (role, ref_id, email, password, force_password_change, is_active) VALUES ('admin', 0, ?, ?, 1, 1)");
$stmt->execute([$email, $hash]);
fwrite(STDOUT, "Initial administrator created. Remove SMEIC_ADMIN_EMAIL and SMEIC_ADMIN_PASSWORD from the environment now.\n");
