<?php
/**
 * SKYWEB.AZ — Verilənlər Bazası Konfiqurasyonu
 * PDO bağlantısı + xəta idarəetməsi
 */

// Real dəyərlər git-ə daxil olmayan config/secrets.php faylından gəlir.
// Railway kimi hostlarda secrets.php deploy olunmur (.gitignore), buna görə
// mühit dəyişənləri də dəstəklənir — əks halda qeydiyyat/giriş 503 verir.
if (is_file(__DIR__ . '/secrets.php')) {
    require_once __DIR__ . '/secrets.php';
}

/**
 * Mühit dəyişənini oxuyur (getenv / $_ENV / $_SERVER).
 * Dəyər yoxdursa boş string qaytarır; heç vaxt parolu çölə vermir.
 */
function sky_db_env(array $names): string {
    foreach ($names as $name) {
        $sources = [getenv($name), $_ENV[$name] ?? null, $_SERVER[$name] ?? null];
        foreach ($sources as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
    }
    return '';
}

$skyDbDriver = 'mysql';
$skyDbHost   = defined('SKY_SECRET_DB_HOST') ? (string) SKY_SECRET_DB_HOST : 'localhost';
$skyDbPort   = defined('SKY_SECRET_DB_PORT') ? (string) SKY_SECRET_DB_PORT : '3306';
$skyDbName   = defined('SKY_SECRET_DB_NAME') ? (string) SKY_SECRET_DB_NAME : 'skyweb_db';
$skyDbUser   = defined('SKY_SECRET_DB_USER') ? (string) SKY_SECRET_DB_USER : 'root';
$skyDbPass   = defined('SKY_SECRET_DB_PASS') ? (string) SKY_SECRET_DB_PASS : '';
$skyDbCharset= defined('SKY_SECRET_DB_CHARSET') ? (string) SKY_SECRET_DB_CHARSET : 'utf8mb4';

// 1) Bir URL ilə gələn bağlantı (Railway DATABASE_URL, JawsDB, ClearDB və s.)
$skyDbUrl = sky_db_env(['DATABASE_URL', 'MYSQL_PUBLIC_URL', 'JAWSDB_URL', 'CLEARDB_DATABASE_URL']);
$skyDbUrlUsed = false;
if ($skyDbUrl !== '') {
    $parts = parse_url($skyDbUrl);
    if (is_array($parts) && !empty($parts['host'])) {
        $scheme = strtolower((string) ($parts['scheme'] ?? 'mysql'));
        $skyDbDriver = in_array($scheme, ['postgres', 'postgresql', 'pgsql'], true) ? 'pgsql' : 'mysql';
        $skyDbHost = (string) $parts['host'];
        $skyDbPort = !empty($parts['port']) ? (string) $parts['port'] : ($skyDbDriver === 'pgsql' ? '5432' : '3306');
        $skyDbUser = isset($parts['user']) ? rawurldecode((string) $parts['user']) : '';
        $skyDbPass = isset($parts['pass']) ? rawurldecode((string) $parts['pass']) : '';
        $skyDbName = !empty($parts['path']) ? ltrim((string) $parts['path'], '/') : $skyDbName;
        if ($skyDbDriver === 'pgsql') {
            $skyDbCharset = 'utf8';
        }
        $skyDbUrlUsed = true;
    }
}

// 2) Ayrı-ayrı dəyişənlər (Railway MySQL/Postgres plugin-ləri bunları verir)
if (!$skyDbUrlUsed) {
    $envHost = sky_db_env(['MYSQLHOST', 'PGHOST', 'DB_HOST']);
    $envPort = sky_db_env(['MYSQLPORT', 'PGPORT', 'DB_PORT']);
    $envName = sky_db_env(['MYSQLDATABASE', 'PGDATABASE', 'DB_NAME']);
    $envUser = sky_db_env(['MYSQLUSER', 'PGUSER', 'DB_USER']);
    $envPass = sky_db_env(['MYSQLPASSWORD', 'PGPASSWORD', 'DB_PASS', 'DB_PASSWORD']);
    if ($envHost !== '') { $skyDbHost = $envHost; }
    if ($envPort !== '') { $skyDbPort = $envPort; }
    if ($envName !== '') { $skyDbName = $envName; }
    if ($envUser !== '') { $skyDbUser = $envUser; }
    if ($envPass !== '') { $skyDbPass = $envPass; }
    if (sky_db_env(['PGHOST']) !== '' && !defined('SKY_SECRET_DB_HOST')) {
        $skyDbDriver = 'pgsql';
        $skyDbPort = $envPort !== '' ? $envPort : '5432';
        $skyDbCharset = 'utf8';
    }
}

if (!defined('DB_DRIVER'))   define('DB_DRIVER',   $skyDbDriver);
if (!defined('DB_HOST'))     define('DB_HOST',     $skyDbHost);
if (!defined('DB_PORT'))     define('DB_PORT',     $skyDbPort);
if (!defined('DB_NAME'))     define('DB_NAME',     $skyDbName);
if (!defined('DB_USER'))     define('DB_USER',     $skyDbUser);
if (!defined('DB_PASS'))     define('DB_PASS',     $skyDbPass);
if (!defined('DB_CHARSET'))  define('DB_CHARSET',  $skyDbCharset);

/**
 * Tək PDO instansiyası qaytarır (Singleton)
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $drivers   = PDO::getAvailableDrivers();
        $lastError = '';
        $options   = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        /* 1) Əsas bağlantı (MySQL / Postgres). Railway PHP-sində pdo_mysql
              olmadığı üçün driver yoxlanır və lazımsız xəta atılmır. */
        if (in_array(DB_DRIVER, $drivers, true)) {
            try {
                if (DB_DRIVER === 'pgsql') {
                    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', DB_HOST, DB_PORT, DB_NAME);
                } else {
                    $dsn = sprintf(
                        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                        DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
                    );
                    $options[PDO::ATTR_EMULATE_PREPARES] = false;
                }
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                $lastError = $e->getMessage();
            }
        } else {
            $lastError = 'PDO driver "' . DB_DRIVER . '" is not available.';
        }

        /* 2) Deploy fallback: MySQL mövcud deyilsə və ya bağlantı kəsilibsə,
              repoya daxil edilmiş SQLite bazasından istifadə edirik.
              Bu, Railway üzərində qeydiyyat/girişin işləməsini təmin edir. */
        if ($pdo === null && in_array('sqlite', $drivers, true)) {
            $sqliteFile = __DIR__ . '/../database/skyweb.sqlite';

            /* Railway Volume (əgər layihədə qurulubsa) — qeydiyyatlar
               deploy-lar arasında saxlanılır. Volume yoxdursa repodakı
               surət istifadə edilir. */
            $volume = sky_db_env(['RAILWAY_VOLUME_MOUNT_PATH', 'VOLUME_PATH']);
            if ($volume !== '' && is_dir($volume)) {
                $persistent = rtrim($volume, '/\\') . DIRECTORY_SEPARATOR . 'skyweb.sqlite';
                if (!is_file($persistent) && is_file($sqliteFile)) {
                    @copy($sqliteFile, $persistent);
                }
                if (is_file($persistent)) {
                    $sqliteFile = $persistent;
                }
            }

            if (is_file($sqliteFile)) {
                try {
                    $pdo = new PDO('sqlite:' . $sqliteFile, null, null, $options);
                    error_log('[Skyweb DB] SQLite fallback in use: ' . basename($sqliteFile));
                } catch (PDOException $e) {
                    $lastError .= ' | SQLite: ' . $e->getMessage();
                }
            }
        }

        if ($pdo === null) {
            // Production-da log-a yaz, istifadəçiyə ümumi mesaj göstər
            error_log('[Skyweb DB Error] ' . $lastError);

            /* API / AJAX sorğuları JSON gözləyir — onlara JSON qaytarırıq.
               Adi brauzer səhifələri isə oxunaqlı mesaj görür (əvvəl raw JSON çıxırdı). */
            $path     = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            $isAjax   = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
            $accepts  = strpos(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json') !== false;
            $isApi    = strpos($path, '/api/') !== false;

            http_response_code(503);

            if ($isAjax || $accepts || $isApi) {
                header('Content-Type: application/json; charset=utf-8');
                die(json_encode(['error' => 'Database service unavailable.']));
            }

            header('Content-Type: text/html; charset=utf-8');

            /* Layihə kökü: /sky/auth/login-process.php → /sky */
            $base = rtrim(str_replace('\\', '/', dirname(dirname($path))), '/');
            if ($base === '' || $base === '.') {
                $base = '';
            }

            die('<!DOCTYPE html><html lang="az"><head><meta charset="utf-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>Hesab sistemi hazırda əlçatmazdır — Skyweb.az</title>'
                . '<style>'
                . 'body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
                . 'background:#050b18;color:#e6f1ff;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;padding:1.5rem}'
                . '.box{max-width:560px;background:rgba(255,255,255,.03);border:1px solid rgba(0,229,255,.25);'
                . 'border-radius:16px;padding:2rem;box-shadow:0 20px 60px rgba(0,0,0,.5)}'
                . 'h1{margin:0 0 .6rem;font-size:1.35rem;color:#00e5ff}'
                . 'p{margin:.5rem 0;line-height:1.65;font-size:.95rem;color:#9fb3c8}'
                . '.btns{display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1.4rem}'
                . 'a{display:inline-block;padding:.6rem 1.1rem;border-radius:9px;text-decoration:none;'
                . 'font-size:.9rem;font-weight:600;border:1px solid rgba(0,229,255,.45);color:#00e5ff}'
                . 'a.primary{background:linear-gradient(135deg,#00e5ff,#0284c7);color:#03121f;border:none}'
                . '</style></head><body><div class="box">'
                . '<h1>Hesab sistemi hazırda əlçatmazdır</h1>'
                . '<p>Saytın istifadəçi hesabları (qeydiyyat / «Daxil ol») verilənlər bazasına bağlıdır və '
                . 'baza hazırda qurulmayıb. Buna görə bu forma ilə giriş mümkün deyil.</p>'
                . '<p><strong style="color:#e6f1ff">Admin panelinə giriş</strong> ayrıdır və bazaya ehtiyac duymur: '
                . '<code style="color:#7dd3fc">/admin/</code></p>'
                . '<p style="font-size:.85rem;color:#64748b">User accounts are unavailable while the database is not set up. '
                . 'The admin panel at <code>/admin/</code> works independently.</p>'
                . '<div class="btns"><a class="primary" href="' . htmlspecialchars($base, ENT_QUOTES) . '/admin/">Admin panelinə keç</a>'
                . '<a href="' . htmlspecialchars($base, ENT_QUOTES) . '/index.php">Ana səhifə</a></div>'
                . '</div></body></html>');
        }
    }
    return $pdo;
}
