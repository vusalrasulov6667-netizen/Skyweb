<?php
/**
 * SkyWeb Şikayət və Təklif — idempotent schema migration.
 * İstifadə: php database/migrate_feedback.php
 * Web: yalnız giriş etmiş admin üçün (mövcud sayt auth sistemi ilə).
 * Heç bir cədvəl silinmir və mövcud məlumat dəyişdirilmir.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/admin.php';
    if (!sky_admin_is_logged_in()) {
        http_response_code(403);
        exit('Forbidden');
    }
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/feedback.php';

try {
    $pdo = sky_feedback_ensure_schema();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $ok = true;
    foreach (['sky_feedback_threads', 'sky_feedback_messages'] as $table) {
        try {
            $pdo->query('SELECT 1 FROM ' . $table . ' LIMIT 1');
            echo "OK: $table\n";
        } catch (Throwable $e) {
            $ok = false;
            echo "MISSING: $table\n";
        }
    }
    echo $ok
        ? "OK: feedback schema ready ($driver)\n"
        : "ERROR: feedback schema incomplete\n";
    exit($ok ? 0 : 1);
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
