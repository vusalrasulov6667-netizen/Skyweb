<?php
/**
 * SKYWEB.AZ — Dynamic client i18n dictionary endpoint.
 *
 * Replaces the old generated assets/js/sky-i18n-data.js file, which was
 * gitignored and could survive deployments in a stale state without the
 * mail_* keys. The payload is built directly from lang/{az,en,ru,tr}.php on
 * every request, so markup can never be overwritten with raw translation keys.
 */
require_once __DIR__ . '/config/i18n-payload.php';

$json = json_encode(
    sky_i18n_payload(),
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
);

header('Content-Type: application/javascript; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($json === false) {
    http_response_code(500);
    header('Cache-Control: no-store');
    echo "window.__SKY_I18N_DATA__ = {dicts:{},reverse:{},literals:{},ab:{}};\n"
       . sky_i18n_assign_js() . "\n";
    exit;
}

$sig = md5($json);
$etag = '"' . $sig . '"';
$versioned = isset($_GET['v']) && is_string($_GET['v']) && preg_match('/^[a-f0-9]{32}$/', $_GET['v']);
header('ETag: ' . $etag);
header('Cache-Control: ' . ($versioned ? 'public, max-age=31536000, immutable' : 'no-cache'));

if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    exit;
}

echo 'window.__SKY_I18N_DATA__ = ' . $json . ";\n" . sky_i18n_assign_js() . "\n";
