<?php
/**
 * SkyGym — şəxsi nəticə şəkli.
 * Şəkil yalnız sahibinə verilir; başqa heç kim (məşqçi də) aça bilməz.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/fitness-progress.php';

$fail = static function (int $code): void {
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo 'Not found';
    exit;
};

$identity = fp_identity();
if ($identity['key'] === '') {
    $fail(404);
}

$id = (string) ($_GET['id'] ?? '');
if ($id === '' || !preg_match('/^[a-f0-9]{6,32}$/', $id)) {
    $fail(404);
}

$entry = null;
foreach (fp_all() as $e) {
    if ((string) ($e['id'] ?? '') === $id) {
        $entry = $e;
        break;
    }
}

if ($entry === null || !hash_equals($identity['key'], (string) ($entry['owner'] ?? ''))) {
    $fail(404);
}

$file = (string) ($entry['file'] ?? '');
if (!preg_match('/^[a-f0-9]{8,}\.jpg$/', $file)) {
    $fail(404);
}

$path = fp_photo_dir() . '/' . $file;
if (!is_file($path)) {
    $fail(404);
}

header('Content-Type: image/jpeg');
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: inline; filename="progress.jpg"');
header('Cache-Control: private, max-age=0, no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

readfile($path);
