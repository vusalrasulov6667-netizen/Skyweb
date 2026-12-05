<?php
/**
 * SKYWEB.AZ — Autobiography Profanity Check API
 * POST /api/autobio-check.php
 * Checks autobiography text for offensive content before generation/download.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/profanity.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Yanlış sorğu metodu.']);
    exit;
}

$raw = file_get_contents('php://input');
$decoded = json_decode($raw, true);
$text = $decoded['text'] ?? '';

// Boş məzmun yoxlanır (heç nə söz yoxlanır).
$check = sky_check_profanity((string) $text);

if (!$check['clean']) {
    sky_block_ip(sky_get_real_ip(), $check['reason']);
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => sky_profanity_message('Göndərdiyiniz avtobioqrafiya məzmunu təhlükəsizlik qaydalarına ziddir. IP ünvanınız bloklanmışdır: %s', $check['reason']),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Məzmun yoxlanıldı və təhlükəsizdir.',
], JSON_UNESCAPED_UNICODE);
