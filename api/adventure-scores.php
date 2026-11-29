<?php
/**
 * SKYWEB.AZ — SkyWeb Macərası leaderboard.
 *
 * GET  ?action=top  -> { top: [...], me: {...}|null }
 * POST action=save   -> saves the player's best score (requires login + CSRF).
 *
 * Storage: data/adventure-scores.json (file-based, LOCK_EX, best score per user).
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/score-store.php';

define('ADVENTURE_SCORES_FILE', dirname(__DIR__) . '/data/adventure-scores.json');

$body = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = (string) file_get_contents('php://input');
    $body = json_decode($raw, true);
}
$action = $_GET['action'] ?? (is_array($body) && isset($body['action']) ? $body['action'] : 'top');
$viewerId = isLoggedIn() ? (int) ($_SESSION['user_id'] ?? 0) : 0;

if ($action === 'save') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'method']);
        exit;
    }
    if (!$viewerId) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'login_required']);
        exit;
    }
    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($token === '' || !csrf_verify($token)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'csrf']);
        exit;
    }

    $score = is_array($body) ? (int) ($body['score'] ?? 0) : 0;
    $score = min(1000000, max(0, $score));

    $data = sky_scores_load(ADVENTURE_SCORES_FILE);
    $user = currentUser() ?: [];
    $name = sky_scores_clean_name($user['fullname'] ?? ('Oyunçu #' . $viewerId));
    if ($name === '') $name = 'Oyunçu #' . $viewerId;

    $key = (string) $viewerId;
    $old = isset($data['users'][$key]) && is_array($data['users'][$key])
        ? (int) ($data['users'][$key]['score'] ?? 0)
        : 0;
    if ($score > $old) {
        $data['users'][$key] = [
            'name' => $name,
            'score' => $score,
            'updated_at' => date('c'),
        ];
        if (!sky_scores_save(ADVENTURE_SCORES_FILE, $data)) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'storage']);
            exit;
        }
    }

    echo json_encode(['ok' => true] + sky_scores_leaderboard($data, $viewerId), JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(sky_scores_leaderboard(sky_scores_load(ADVENTURE_SCORES_FILE), $viewerId), JSON_UNESCAPED_UNICODE);
