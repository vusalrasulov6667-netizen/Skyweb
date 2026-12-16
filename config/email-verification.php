<?php
/**
 * SKYWEB.AZ — E-poçt təsdiqi və bərpa kodları
 *
 * Qaydalar:
 *  - Qeydiyyat yalnız Gmail ünvanı ilə mümkündür (@gmail.com / @googlemail.com).
 *  - Kod 6 rəqəmli, 20 dəqiqə etibarlıdır, bazada hash ilə saxlanılır.
 *  - Bir e-poçt + məqsəd üçün yalnız bir aktiv kod olur; yeni kod köhnəni silir.
 *  - 60 saniyə gözləmə (cooldown), maksimum 5 yanlış cəhd.
 *  - Həm MySQL/MariaDB, həm də SQLite fallback ilə işləyir.
 */

require_once __DIR__ . '/mail.php';

if (!defined('SKY_EV_TTL_SECONDS')) define('SKY_EV_TTL_SECONDS', 1200); // 20 dəqiqə
if (!defined('SKY_EV_RESEND_COOLDOWN')) define('SKY_EV_RESEND_COOLDOWN', 60);
if (!defined('SKY_EV_MAX_ATTEMPTS')) define('SKY_EV_MAX_ATTEMPTS', 5);

/**
 * Yalnız Gmail ünvanlarını qəbul edir.
 */
if (!function_exists('sky_ev_gmail_ok')) {
    function sky_ev_gmail_ok(string $email): bool
    {
        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $domain = substr(strrchr($email, '@'), 1);
        return in_array($domain, ['gmail.com', 'googlemail.com'], true);
    }
}

if (!function_exists('sky_ev_is_sqlite')) {
    function sky_ev_is_sqlite(PDO $pdo): bool
    {
        return strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'sqlite';
    }
}

/**
 * Lazımi cədvəl/sütunların mövcudluğunu təmin edir (idempotent).
 */
if (!function_exists('sky_ev_ensure_schema')) {
    function sky_ev_ensure_schema(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $sqlite = sky_ev_is_sqlite($pdo);

        // Cədvəl ilk dəfə yaradılırsa, bu yeni qaydadan əvvəlki istifadəçilər
        // avtomatik təsdiqlənmiş sayılır (onların Gmail-i olmaya bilər).
        $tableExisted = true;
        try {
            if ($sqlite) {
                $q = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='email_verification_codes'");
                $tableExisted = (bool) ($q && $q->fetch());
            } else {
                $q = $pdo->query("SHOW TABLES LIKE 'email_verification_codes'");
                $tableExisted = (bool) ($q && $q->fetch());
            }
        } catch (Throwable $e) {
            $tableExisted = true; // bilinmirsə, köhnə istifadəçilərə toxunmuruq
        }

        try {
            if ($sqlite) {
                $pdo->exec("CREATE TABLE IF NOT EXISTS email_verification_codes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    email TEXT NOT NULL,
                    purpose TEXT NOT NULL DEFAULT 'register',
                    code_hash TEXT NOT NULL,
                    attempts INTEGER NOT NULL DEFAULT 0,
                    expires_at TEXT NOT NULL,
                    created_at TEXT NOT NULL
                )");
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_evc_email_purpose ON email_verification_codes (email, purpose)");

                $cols = [];
                foreach ($pdo->query("PRAGMA table_info(users)") as $row) {
                    $cols[strtolower((string) ($row['name'] ?? ''))] = true;
                }
                if (!isset($cols['is_verified'])) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN is_verified INTEGER NOT NULL DEFAULT 0");
                }
                if (!isset($cols['email_verified_at'])) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN email_verified_at TEXT NULL");
                }
            } else {
                $pdo->exec("CREATE TABLE IF NOT EXISTS email_verification_codes (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(191) NOT NULL,
                    purpose VARCHAR(20) NOT NULL DEFAULT 'register',
                    code_hash VARCHAR(128) NOT NULL,
                    attempts INT UNSIGNED NOT NULL DEFAULT 0,
                    expires_at DATETIME NOT NULL,
                    created_at DATETIME NOT NULL,
                    INDEX idx_evc_email_purpose (email, purpose)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                $hasVerifiedAt = $pdo->query("SHOW COLUMNS FROM users LIKE 'email_verified_at'")->fetch();
                if (!$hasVerifiedAt) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL DEFAULT NULL");
                }
                $hasIsVerified = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_verified'")->fetch();
                if (!$hasIsVerified) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN is_verified TINYINT(1) UNSIGNED NOT NULL DEFAULT 0");
                }
            }

            if (!$tableExisted) {
                $now = date('Y-m-d H:i:s');
                try {
                    $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, email_verified_at = COALESCE(email_verified_at, created_at, ?) WHERE is_verified = 0 AND email <> ''");
                    $stmt->execute([$now]);
                } catch (Throwable $e2) {
                    $pdo->prepare("UPDATE users SET is_verified = 1 WHERE is_verified = 0 AND email <> ''")->execute();
                }
            }
        } catch (Throwable $e) {
            error_log('[email-verification] schema: ' . $e->getMessage());
        }

        $done = true;
    }
}

if (!function_exists('sky_ev_generate_code')) {
    function sky_ev_generate_code(): string
    {
        return sprintf('%06d', random_int(0, 999999));
    }
}

if (!function_exists('sky_ev_hash_code')) {
    function sky_ev_hash_code(string $code): string
    {
        $salt = bin2hex(random_bytes(8));
        return $salt . ':' . hash('sha256', $salt . $code);
    }
}

if (!function_exists('sky_ev_code_matches')) {
    function sky_ev_code_matches(string $code, string $stored): bool
    {
        $parts = explode(':', $stored, 2);
        if (count($parts) !== 2) {
            return false;
        }
        [$salt, $hash] = $parts;
        return hash_equals($hash, hash('sha256', $salt . $code));
    }
}

/**
 * Yeni kod yaradır, köhnələri silir və hash-i bazaya yazır.
 * @return string 6 rəqəmli kod (açıq mətn — yalnız göndərmək üçün)
 */
if (!function_exists('sky_ev_create_code')) {
    function sky_ev_create_code(PDO $pdo, string $email, string $purpose): string
    {
        sky_ev_ensure_schema($pdo);
        $email = strtolower(trim($email));
        $purpose = preg_replace('/[^a-z_]/', '', strtolower($purpose)) ?: 'register';

        $pdo->prepare("DELETE FROM email_verification_codes WHERE email = ? AND purpose = ?")
            ->execute([$email, $purpose]);

        $code = sky_ev_generate_code();
        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + SKY_EV_TTL_SECONDS);

        $stmt = $pdo->prepare("INSERT INTO email_verification_codes (email, purpose, code_hash, attempts, expires_at, created_at) VALUES (?, ?, ?, 0, ?, ?)");
        $stmt->execute([$email, $purpose, sky_ev_hash_code($code), $expires, $now]);

        return $code;
    }
}

if (!function_exists('sky_ev_latest')) {
    function sky_ev_latest(PDO $pdo, string $email, string $purpose): ?array
    {
        sky_ev_ensure_schema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM email_verification_codes WHERE email = ? AND purpose = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([strtolower(trim($email)), $purpose]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

/**
 * Yenidən göndərmə üçün gözləmə müddəti (saniyə). 0 = göndərmək olar.
 */
if (!function_exists('sky_ev_resend_wait')) {
    function sky_ev_resend_wait(PDO $pdo, string $email, string $purpose): int
    {
        $row = sky_ev_latest($pdo, $email, $purpose);
        if (!$row) {
            return 0;
        }
        $created = strtotime((string) $row['created_at']);
        if ($created === false) {
            return 0;
        }
        $wait = ($created + SKY_EV_RESEND_COOLDOWN) - time();
        return $wait > 0 ? (int) $wait : 0;
    }
}

/**
 * Kodu yoxlayır.
 * @return array{ok:bool,error:string} error: ''|'none'|'expired'|'too_many'|'wrong'
 */
if (!function_exists('sky_ev_verify_code')) {
    function sky_ev_verify_code(PDO $pdo, string $email, string $purpose, string $code): array
    {
        $email = strtolower(trim($email));
        $code = trim($code);
        if ($code === '' || !preg_match('/^\d{6}$/', $code)) {
            return ['ok' => false, 'error' => 'none'];
        }

        $row = sky_ev_latest($pdo, $email, $purpose);
        if (!$row) {
            return ['ok' => false, 'error' => 'none'];
        }

        if ((int) $row['attempts'] >= SKY_EV_MAX_ATTEMPTS) {
            $pdo->prepare("DELETE FROM email_verification_codes WHERE id = ?")->execute([$row['id']]);
            return ['ok' => false, 'error' => 'too_many'];
        }

        $expires = strtotime((string) $row['expires_at']);
        if ($expires === false || $expires <= time()) {
            $pdo->prepare("DELETE FROM email_verification_codes WHERE id = ?")->execute([$row['id']]);
            return ['ok' => false, 'error' => 'expired'];
        }

        if (!sky_ev_code_matches($code, (string) $row['code_hash'])) {
            $stmt = $pdo->prepare("UPDATE email_verification_codes SET attempts = attempts + 1 WHERE id = ?");
            $stmt->execute([$row['id']]);
            $left = SKY_EV_MAX_ATTEMPTS - ((int) $row['attempts'] + 1);
            if ($left <= 0) {
                $pdo->prepare("DELETE FROM email_verification_codes WHERE id = ?")->execute([$row['id']]);
                return ['ok' => false, 'error' => 'too_many'];
            }
            return ['ok' => false, 'error' => 'wrong'];
        }

        return ['ok' => true, 'error' => ''];
    }
}

if (!function_exists('sky_ev_delete_codes')) {
    function sky_ev_delete_codes(PDO $pdo, string $email, ?string $purpose = null): void
    {
        $email = strtolower(trim($email));
        if ($purpose === null) {
            $pdo->prepare("DELETE FROM email_verification_codes WHERE email = ?")->execute([$email]);
        } else {
            $pdo->prepare("DELETE FROM email_verification_codes WHERE email = ? AND purpose = ?")->execute([$email, $purpose]);
        }
    }
}

if (!function_exists('sky_ev_mark_verified')) {
    function sky_ev_mark_verified(PDO $pdo, string $email): void
    {
        sky_ev_ensure_schema($pdo);
        $email = strtolower(trim($email));
        try {
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, email_verified_at = ? WHERE email = ?");
            $stmt->execute([date('Y-m-d H:i:s'), $email]);
        } catch (Throwable $e) {
            // email_verified_at sütunu olmayan köhnə bazada yalnız is_verified yenilə
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE email = ?");
            $stmt->execute([$email]);
        }
    }
}

/**
 * Təsdiq / bərpa e-poçtunun mətnini hazırlayır (aktiv dilə uyğun).
 */
if (!function_exists('sky_ev_mail_text')) {
    function sky_ev_mail_text(string $purpose, string $code): array
    {
        $lang = function_exists('current_lang') ? current_lang() : 'az';
        $minutes = (int) (SKY_EV_TTL_SECONDS / 60);

        $T = [
            'az' => [
                'register' => [
                    'subject' => 'Skyweb.az — Qeydiyyat təsdiq kodu',
                    'body' => "Salam!\n\nSkyweb.az hesabınızı təsdiqləmək üçün kodunuz: %s\n\nBu kod %d dəqiqə ərzində etibarlıdır.\nŞifrənizi unutsanız, bərpa kodu da bu ünvana göndəriləcək.\n\nSkyweb.az",
                ],
                'reset' => [
                    'subject' => 'Skyweb.az — Şifrə bərpa kodu',
                    'body' => "Salam!\n\nSkyweb.az hesabınız üçün şifrə bərpa kodu: %s\n\nBu kod %d dəqiqə ərzində etibarlıdır.\nKodu heç kimlə paylaşmayın.\n\nSkyweb.az",
                ],
            ],
            'en' => [
                'register' => [
                    'subject' => 'Skyweb.az — Registration verification code',
                    'body' => "Hello!\n\nYour Skyweb.az verification code: %s\n\nThis code is valid for %d minutes.\nIf you ever forget your password, the recovery code will also be sent to this address.\n\nSkyweb.az",
                ],
                'reset' => [
                    'subject' => 'Skyweb.az — Password reset code',
                    'body' => "Hello!\n\nYour Skyweb.az password reset code: %s\n\nThis code is valid for %d minutes.\nNever share the code with anyone.\n\nSkyweb.az",
                ],
            ],
            'ru' => [
                'register' => [
                    'subject' => 'Skyweb.az — Код подтверждения регистрации',
                    'body' => "Здравствуйте!\n\nВаш код подтверждения Skyweb.az: %s\n\nКод действителен %d минут.\nЕсли вы забудете пароль, код восстановления также будет отправлен на этот адрес.\n\nSkyweb.az",
                ],
                'reset' => [
                    'subject' => 'Skyweb.az — Код восстановления пароля',
                    'body' => "Здравствуйте!\n\nКод восстановления пароля Skyweb.az: %s\n\nКод действителен %d минут.\nНикому не сообщайте код.\n\nSkyweb.az",
                ],
            ],
            'tr' => [
                'register' => [
                    'subject' => 'Skyweb.az — Kayıt doğrulama kodu',
                    'body' => "Merhaba!\n\nSkyweb.az doğrulama kodunuz: %s\n\nBu kod %d dakika geçerlidir.\nŞifrenizi unutursanız, kurtarma kodu da bu adrese gönderilecektir.\n\nSkyweb.az",
                ],
                'reset' => [
                    'subject' => 'Skyweb.az — Şifre sıfırlama kodu',
                    'body' => "Merhaba!\n\nSkyweb.az şifre sıfırlama kodunuz: %s\n\nBu kod %d dakika geçerlidir.\nKodu kimseyle paylaşmayın.\n\nSkyweb.az",
                ],
            ],
        ];

        $t = $T[$lang][$purpose] ?? $T['az'][$purpose] ?? $T['az']['register'];
        return [
            'subject' => $t['subject'],
            'body' => sprintf($t['body'], $code, $minutes),
        ];
    }
}

/**
 * Kod yaradır və e-poçtu göndərir.
 * @return array{ok:bool,sent_via:string,error:string}
 */
if (!function_exists('sky_ev_send_code')) {
    function sky_ev_send_code(PDO $pdo, string $email, string $purpose): array
    {
        $code = sky_ev_create_code($pdo, $email, $purpose);
        $mail = sky_ev_mail_text($purpose, $code);
        $res = sky_mail_send($email, $mail['subject'], $mail['body']);
        return [
            'ok' => !empty($res['ok']),
            'sent_via' => (string) ($res['via'] ?? ''),
            'error' => (string) ($res['error'] ?? ''),
        ];
    }
}
