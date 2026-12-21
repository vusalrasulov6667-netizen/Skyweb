<?php
/**
 * SkyWeb Satış Elanları — small JSON endpoint (favourites).
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => el_t('Yalnız POST sorğuları qəbul olunur.')]);
    exit;
}

$action = (string) ($_POST['action'] ?? '');
$csrf = (string) ($_POST['csrf'] ?? '');
if (!csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => el_t('Təhlükəsizlik xətası. Səhifəni yeniləyin.')]);
    exit;
}

$user = el_user();
if (!$user) {
    echo json_encode(['ok' => false, 'login' => true, 'login_url' => el_login_url()]);
    exit;
}

$userId = (int) $user['id'];

try {
    $pdo = el_db();

    if ($action === 'favorite') {
        $adId = (int) ($_POST['ad_id'] ?? 0);
        if ($adId <= 0) {
            echo json_encode(['ok' => false, 'error' => el_t('Elan tapılmadı.')]);
            exit;
        }
        $st = $pdo->prepare("SELECT id FROM sky_ads WHERE id = ? AND status IN ('active','sold') LIMIT 1");
        $st->execute([$adId]);
        if (!$st->fetchColumn()) {
            echo json_encode(['ok' => false, 'error' => el_t('Elan tapılmadı.')]);
            exit;
        }
        $st = $pdo->prepare('SELECT id FROM sky_favorites WHERE user_id = ? AND ad_id = ? LIMIT 1');
        $st->execute([$userId, $adId]);
        $favId = $st->fetchColumn();
        if ($favId) {
            $st = $pdo->prepare('DELETE FROM sky_favorites WHERE id = ?');
            $st->execute([(int) $favId]);
            $fav = false;
        } else {
            $st = $pdo->prepare('INSERT INTO sky_favorites (user_id, ad_id, created_at) VALUES (?, ?, ?)');
            $st->execute([$userId, $adId, date('Y-m-d H:i:s')]);
            $fav = true;
        }
        echo json_encode(['ok' => true, 'favorited' => $fav]);
        exit;
    }

    echo json_encode(['ok' => false, 'error' => el_t('Naməlum əməliyyat.')]);
} catch (Throwable $e) {
    error_log('[elanlar/ajax] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => el_t('Sistem xətası baş verdi.')]);
}
