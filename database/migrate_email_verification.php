<?php
/**
 * SKYWEB.AZ — E-poçt təsdiqi miqrasiyası
 *
 * Nə edir:
 *   1) `users.email_verified_at` sütununu (və lazımsa `is_verified`-i) əlavə edir.
 *   2) `email_verification_codes` cədvəlini yaradır.
 *   3) Mövcud istifadəçiləri bir dəfə avtomatik təsdiqlənmiş sayır ki, yeni
 *      qayda onları kilidləməsin (is_verified=0 olan köhnə sətirlər).
 *
 * İşə salmaq (yalnız CLI):
 *   php database/migrate_email_verification.php
 *
 * Skript idempotentdir — təkrar işə salmaq təhlükəsizdir.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/email-verification.php';

try {
    $pdo = db();
    sky_ev_ensure_schema($pdo);
    echo "[1] Schema OK (" . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . ")\n";

    $now = date('Y-m-d H:i:s');
    try {
        $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, email_verified_at = COALESCE(email_verified_at, created_at, ?) WHERE is_verified = 0 AND email <> ''");
        $stmt->execute([$now]);
    } catch (Throwable $e) {
        $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE is_verified = 0 AND email <> ''");
        $stmt->execute();
    }
    echo "[2] Existing users marked verified: " . $stmt->rowCount() . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
