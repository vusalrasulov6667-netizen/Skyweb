<?php
/**
 * SkyGym — şəxsi nəticə jurnalı API (yalnız sahibinə).
 * JSON: {ok, card, stats, months, message}
 */

$_sky_buf = ob_get_level();
ob_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/fitness-progress.php';
while (ob_get_level() > $_sky_buf) {
    ob_end_clean();
}

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$raw = (string) file_get_contents('php://input');
$in = json_decode($raw, true);
if (!is_array($in)) {
    $in = $_POST;
}

$lang = (string) ($in['lang'] ?? current_lang());
if (!in_array($lang, ['az', 'en', 'ru', 'tr'], true)) {
    $lang = 'az';
}
$T = fp_text($lang);

$identity = fp_identity();
if ($identity['key'] === '') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => $T['err_auth']], JSON_UNESCAPED_UNICODE);
    exit;
}

$csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($in['csrf'] ?? ''));
if (!csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => $T['err_csrf']], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = (string) ($in['action'] ?? 'save');

if ($action === 'delete') {
    $id = (string) ($in['id'] ?? '');
    if ($id === '' || !fp_delete_entry($identity['key'], $id)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $T['err_save']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $entries = fp_entries($identity['key']);
    echo json_encode([
        'ok'     => true,
        'id'     => $id,
        'stats'  => fp_stats_html($entries, $lang),
        'months' => fp_months_html($entries, $lang),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/* --- Yeni qeyd --- */
$image = null;
$dataUrl = (string) ($in['image'] ?? '');
if ($dataUrl !== '') {
    $image = fp_data_url_to_bin($dataUrl);
}

$result = fp_add_entry($identity['key'], $in, $image);
if (isset($result['error'])) {
    $msg = [
        'image'  => $T['err_image'],
        'fields' => $T['err_fields'],
        'save'   => $T['err_save'],
    ][$result['error']] ?? $T['err_save'];

    http_response_code($result['error'] === 'fields' ? 422 : 400);
    echo json_encode(['ok' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

$entry = $result['entry'];
$entries = fp_entries($identity['key']);
$prev = null;
foreach ($entries as $e) {
    if ((string) ($e['id'] ?? '') === (string) $entry['id']) {
        break;
    }
    $prev = $e;
}

echo json_encode([
    'ok'     => true,
    'id'     => $entry['id'],
    'month'  => substr((string) $entry['date'], 0, 7),
    'card'   => fp_card_html($entry, $prev, $lang),
    'stats'  => fp_stats_html($entries, $lang),
    'months' => fp_months_html($entries, $lang),
], JSON_UNESCAPED_UNICODE);
