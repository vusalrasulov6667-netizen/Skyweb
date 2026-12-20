<?php
/**
 * SkyWeb Satış Elanları — idempotent schema migration (CLI or web, admin only).
 * Usage: php database/migrate_classifieds.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    if (!isLoggedIn() || !currentUser() || (currentUser()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Forbidden');
    }
}

require_once __DIR__ . '/../elanlar/bootstrap.php';

try {
    $pdo = el_db();
    $tables = ['sky_ads', 'sky_ad_images', 'sky_favorites', 'sky_messages', 'sky_stores'];
    $ok = true;
    foreach ($tables as $t) {
        try {
            $pdo->query('SELECT 1 FROM ' . $t . ' LIMIT 1');
        } catch (Throwable $e) {
            $ok = false;
            echo "MISSING: $t\n";
        }
    }
    echo $ok ? "OK: classifieds schema ready (" . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . ")\n" : "Schema incomplete\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
