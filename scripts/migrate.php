<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/config/database.php';

if (APP_ENV !== 'production') {
    fwrite(STDERR, "Set SMEIC_ENV=production and use a temporary migration database account.\n");
    exit(1);
}

foreach (['SMEIC_DB_HOST', 'SMEIC_DB_NAME', 'SMEIC_DB_USER', 'SMEIC_DB_PASS'] as $name) {
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        fwrite(STDERR, "Missing required environment variable: {$name}\n");
        exit(1);
    }
}
if (strtolower((string)getenv('SMEIC_DB_USER')) === 'root') {
    fwrite(STDERR, "Use a dedicated temporary migration account, not the database root account.\n");
    exit(1);
}

smeic_run_schema_migrations(db());
fwrite(STDOUT, "Database migrations completed.\n");
