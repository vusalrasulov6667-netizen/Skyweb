<?php
/**
 * Minimal, secret-free runtime health check.
 * Used to diagnose deployed environments (Railway) where config/secrets.php
 * is intentionally absent. Never exposes credentials or connection strings.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$names = [
    'DATABASE_URL', 'DATABASE_PUBLIC_URL', 'DATABASE_HOST', 'DATABASE_PORT',
    'DATABASE_USER', 'DATABASE_PASSWORD', 'DATABASE_NAME', 'DB_URL', 'DB_DSN',
    'MYSQL_PUBLIC_URL', 'MYSQL_URL', 'MYSQL_HOST', 'MYSQL_PORT', 'MYSQL_USER',
    'MYSQL_PASSWORD', 'JAWSDB_URL', 'JAWSDB_TLS_URL', 'CLEARDB_DATABASE_URL',
    'MYSQLHOST', 'MYSQLPORT', 'MYSQLUSER', 'MYSQLDATABASE', 'MYSQLPASSWORD',
    'POSTGRES_URL', 'POSTGRES_PUBLIC_URL', 'PG_URL',
    'PGHOST', 'PGPORT', 'PGUSER', 'PGDATABASE', 'PGPASSWORD',
    'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_PASSWORD',
    'SKY_SECRET_DB_HOST', 'SKY_DB_HOST', 'SKY_DB_DSN',
];

$present = [];
foreach ($names as $name) {
    $value = getenv($name);
    if ($value === false || $value === '') {
        if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
            $value = $_ENV[$name];
        } elseif (isset($_SERVER[$name]) && $_SERVER[$name] !== '') {
            $value = $_SERVER[$name];
        } else {
            $value = false;
        }
    }
    $present[$name] = ($value !== false && $value !== '');
}

// Env *names* only (never values) — enough to see whether a DB plugin exists.
$allEnv = getenv();
if (!is_array($allEnv)) { $allEnv = []; }
$allEnv += (isset($_SERVER) && is_array($_SERVER)) ? $_SERVER : [];
$dbKeys = array_values(array_filter(array_keys($allEnv), static function ($key) {
    return preg_match('/(DB|DATABASE|MYSQL|POSTGRES|PG|JAWSDB|CLEARDB|VOLUME|MOUNT|PERSIST)/i', (string) $key) === 1;
}));
sort($dbKeys);

require_once __DIR__ . '/config/database.php';

echo json_encode([
    'ok' => true,
    'php' => PHP_VERSION,
    'driver' => DB_DRIVER,
    'db_backend' => in_array(DB_DRIVER, PDO::getAvailableDrivers(), true) ? DB_DRIVER : 'sqlite-fallback',
    'secrets_file' => is_file(__DIR__ . '/config/secrets.php'),
    'volume_path_set' => (getenv('RAILWAY_VOLUME_MOUNT_PATH') !== false && getenv('RAILWAY_VOLUME_MOUNT_PATH') !== ''),
    'db_host_set' => (DB_HOST !== '' && DB_HOST !== 'localhost'),
    'db_name_set' => (DB_NAME !== ''),
    'env_present' => $present,
    'db_env_keys' => array_values(array_unique($dbKeys)),
    'pdo_drivers' => PDO::getAvailableDrivers(),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
