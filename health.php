<?php
/**
 * Minimal, secret-free runtime health check.
 * Used to diagnose deployed environments (Railway) where config/secrets.php
 * is intentionally absent. Never exposes credentials or connection strings.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$names = [
    'DATABASE_URL', 'MYSQL_PUBLIC_URL', 'JAWSDB_URL', 'CLEARDB_DATABASE_URL',
    'MYSQLHOST', 'MYSQLPORT', 'MYSQLUSER', 'MYSQLDATABASE', 'MYSQLPASSWORD',
    'PGHOST', 'PGPORT', 'PGUSER', 'PGDATABASE', 'PGPASSWORD',
    'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS',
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

require_once __DIR__ . '/config/database.php';

echo json_encode([
    'ok' => true,
    'php' => PHP_VERSION,
    'driver' => DB_DRIVER,
    'secrets_file' => is_file(__DIR__ . '/config/secrets.php'),
    'db_host_set' => (DB_HOST !== '' && DB_HOST !== 'localhost'),
    'db_name_set' => (DB_NAME !== ''),
    'env_present' => $present,
    'pdo_drivers' => PDO::getAvailableDrivers(),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
