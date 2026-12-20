<?php
/**
 * SKYWEB.AZ — Global Konfiqurasiya
 */

// Lokal sekretlər (git-ə daxil olmur). Fayl yoxdursa, aşağıdakı təhlükəsiz
// defaultlar istifadə olunur — sayt işləməyə davam edir.
if (is_file(__DIR__ . '/secrets.php')) {
    require_once __DIR__ . '/secrets.php';
}

// Sayt URL (trailing slash olmadan)
// Host dinamikdir: sayt həm `localhost`, həm `127.0.0.1`, həm də LAN IP (məs. 192.168.x.x)
// ünvanı ilə açılanda linklər, CSS/JS və redirect-lər həmin ünvana uyğun qurulur.
$skyScheme = 'http';
if ((!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
    $skyScheme = 'https';
}

$skyHost = preg_replace('/[^A-Za-z0-9\.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
if ($skyHost === '' || $skyHost === null) {
    $skyHost = 'localhost';
}

// Layihənin veb kökü (məs. /sky) — DOCUMENT_ROOT ilə fayl sistemindən hesablanır.
$skyBasePath = '/sky';
$skyDocRoot  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$skyAppRoot  = realpath(dirname(__DIR__));
if ($skyDocRoot && $skyAppRoot && stripos($skyAppRoot, $skyDocRoot) === 0) {
    $skyBasePath = '/' . trim(str_replace('\\', '/', substr($skyAppRoot, strlen($skyDocRoot))), '/');
    if ($skyBasePath === '/') {
        $skyBasePath = '';
    }
}

define('SITE_URL', $skyScheme . '://' . $skyHost . $skyBasePath);
define('SITE_NAME',     'Skyweb.az');
define('SITE_TAGLINE',  'Rəqəmsal Gələcəyin Ekosistemi');
define('SITE_EMAIL',    'info@skyweb.az');
define('SITE_PHONE',            '+994 50 769 25 66');
define('SITE_PHONE_TEL',        '+994507692566');
define('SITE_WHATSAPP',         '+994 55 270 21 25');
define('SITE_WHATSAPP_DIGITS',  '994552702125');

// Platforma keçidləri ("Skyweb Hər Cihazda Yanınızda!" bloku + footer)
// Tətbiqlər mağazada dərc olunduqdan sonra PLAY / APPLE ünvanlarını
// real listing linkləri ilə əvəz etmək kifayətdir.
define('SKY_LINK_WAP',   'https://skyweb.az/wap');
define('SKY_LINK_WEB',   'https://skyweb.az/app');
define('SKY_LINK_PLAY',  'https://play.google.com/store/apps');
define('SKY_LINK_APPLE', 'https://www.apple.com/app-store/');

// Versiya
define('APP_VERSION',   '1.0.0');
define('APP_ENV',       'production'); // 'production' | 'development'

// Komisiya faizi (Freelance iş)
define('COMMISSION_PCT', 15.0);

// Yüklənmə limitləri
define('MAX_UPLOAD_MB',  10);

// Session konfiqurasiyası
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', $skyScheme === 'https' ? 1 : 0);
ini_set('session.use_strict_mode', 1);
// Sessiyanı layihə içindəki yazıla bilən qovluqda saxla — bu sayתה
// refresh olduqda sessiya silinməz və istifadəçi daxil olmaqla qalır.
$sessionSaveDir = dirname(__DIR__) . '/sessions';
if (!is_dir($sessionSaveDir) && !@mkdir($sessionSaveDir, 0775, true) && !is_dir($sessionSaveDir)) {
    // fallback: sistem default session yolu
}
ini_set('session.save_path', $sessionSaveDir);
// PHP defolt olaraq sessiya faylını 24 dəqiqə (1440 san) sonra silir —
// admin panelə girəndən yarım saat sonra footer-dəki idarəetmə düymələri
// yoxa çıxırdı. İndi sessiya 1 gün saxlanılır.
ini_set('session.gc_maxlifetime', '86400');
ini_set('session.cookie_lifetime', '86400');
ini_set('session.cookie_path', '/');
ini_set('session.cookie_samesite', 'Lax');

if (session_status() === PHP_SESSION_NONE) {
    // Private/auth/API endpoints stay no-store. Public pages use no-cache so
    // the browser can still keep them in the back-forward cache (bfcache).
    $skyScriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $skyPrivateArea = (bool) preg_match('#/(?:admin|auth|api)(?:/|$)#i', $skyScriptName);
    session_cache_limiter($skyPrivateArea ? 'nocache' : '');
    session_start();
    if (!$skyPrivateArea && !headers_sent()) {
        header('Cache-Control: no-cache, must-revalidate');
    }
}

// Xəta bildirimi (dev mode)
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);
}

// Zaman zonası
date_default_timezone_set('Asia/Baku');

// Köməkçi funksiyalar — e() və sky_asset_ver() config/lang.php-də təyin olunur.
function redirect(string $path): void {
    header('Location: ' . SITE_URL . '/' . ltrim($path, '/'));
    exit;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(string $token): bool {
    $stored = $_SESSION['csrf_token'] ?? '';
    // Boş token boş sessiya ilə üst-üstə düşməsin — bu, CSRF qorumasını keçirdi.
    return $stored !== '' && $token !== '' && hash_equals($stored, $token);
}

// Multi-Language (i18n) Engine
require_once __DIR__ . '/lang.php';

// Profanity & offensive content filter (lang yükləndikten sonra şəkildə)
require_once __DIR__ . '/profanity.php';

