<?php
/**
 * SKYWEB.AZ — Canlı Viktorina API
 *
 * GET  ?action=state&room=CODE          → otağın ictimai vəziyyəti
 * POST JSON {action, room, ...}        → join / answer / contact / create / questions / add-question / start / next / finish / list
 *
 * Aparıcı əməliyyatları giriş + CSRF + otaq sahibi yoxlanışı tələb edir.
 * Biznes qatı config/live-quiz.php-dədir; bu fayl yalnız HTTP qabıdır.
 */
$_sky_json_buffer_level = ob_get_level();
ob_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/live-quiz.php';

while (ob_get_level() > $_sky_json_buffer_level) { ob_end_clean(); }
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$body = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $raw = (string) file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) $body = $decoded;
}

$action = (string) ($_GET['action'] ?? $body['action'] ?? 'state');
$csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

$ctx = [
    'post' => ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST',
    'host_id' => isLoggedIn() ? (int) ($_SESSION['user_id'] ?? 0) : 0,
    'csrf_ok' => $csrfHeader !== '' && csrf_verify($csrfHeader),
    'base_url' => SITE_URL,
];

[$status, $payload] = sky_live_handle($action, $body, $ctx);
http_response_code($status);
echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
