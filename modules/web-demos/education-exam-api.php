<?php
/**
 * Sky EDU — sınaq imtahanı API.
 * action=leaderboard (GET) — reytinq cədvəli
 * action=submit (POST JSON) — imtahanı yoxlayır, nəticəni saxlayır, cavabları açıqlayır
 */

$_sky_buf = ob_get_level();
ob_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/education-exam.php';
while (ob_get_level() > $_sky_buf) {
    ob_end_clean();
}

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$subjects = sky_edu_exam_subjects();

function sky_edu_exam_public_board(array $rows, int $limit = 20): array
{
    $out = [];
    foreach (array_slice($rows, 0, $limit) as $r) {
        $out[] = [
            'id'       => $r['id'],
            'rank'     => $r['rank'],
            'name'     => $r['name'],
            'subject'  => $r['subject'],
            'score'    => $r['score'],
            'total'    => $r['total'],
            'percent'  => $r['percent'],
            'at'       => $r['at'],
        ];
    }
    return $out;
}

$action = (string) ($_GET['action'] ?? 'leaderboard');
$raw = (string) file_get_contents('php://input');
$in = json_decode($raw, true);
if (!is_array($in)) {
    $in = $_POST;
}
if (!empty($in['action'])) {
    $action = (string) $in['action'];
}

if ($action === 'leaderboard') {
    $rows = sky_edu_exam_leaderboard();
    echo json_encode([
        'ok'          => true,
        'leaderboard' => sky_edu_exam_public_board($rows, 20),
        'participants'=> count($rows),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action !== 'submit') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'code' => 'bad_action'], JSON_UNESCAPED_UNICODE);
    exit;
}

$csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($in['csrf'] ?? ''));
if (!csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'code' => 'csrf'], JSON_UNESCAPED_UNICODE);
    exit;
}

$name = sky_edu_exam_clean_name($in['name'] ?? '');
$phone = sky_edu_exam_clean_phone($in['phone'] ?? '');
$subjectKey = (string) ($in['subject'] ?? '');
$answers = $in['answers'] ?? [];

if ($name === '' || (function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name)) < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'code' => 'name'], JSON_UNESCAPED_UNICODE);
    exit;
}
$phoneDigits = preg_replace('/\D+/', '', $phone) ?: '';
if (strlen($phoneDigits) < 7) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'code' => 'phone'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!isset($subjects[$subjectKey])) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'code' => 'subject'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!is_array($answers)) {
    $answers = [];
}

$questions = $subjects[$subjectKey]['questions'];
$total = count($questions);
$score = 0;
$details = [];
foreach ($questions as $i => $q) {
    $chosen = isset($answers[$i]) && is_numeric($answers[$i]) ? (int) $answers[$i] : -1;
    if ($chosen < 0 || $chosen >= count($q['options'])) {
        $chosen = -1;
    }
    $isCorrect = ($chosen === (int) $q['answer']);
    if ($isCorrect) {
        $score++;
    }
    $details[] = [
        'q'          => $q['q'],
        'options'    => $q['options'],
        'chosen'     => $chosen,
        'answer'     => (int) $q['answer'],
        'correct'    => $isCorrect,
        'explain'    => $q['explain'],
    ];
}

$percent = (int) round(($score / max(1, $total)) * 100);
$entry = [
    'id'      => bin2hex(random_bytes(8)),
    'name'    => $name,
    'phone'   => $phone,
    'subject' => $subjectKey,
    'score'   => $score,
    'total'   => $total,
    'percent' => $percent,
    'at'      => date('c'),
];
$saved = sky_edu_exam_save_result($entry);

$all = sky_edu_exam_leaderboard();
$rank = 0;
foreach ($all as $r) {
    if ($r['id'] === $entry['id']) {
        $rank = (int) $r['rank'];
        break;
    }
}
// Subject daxili reytinq
$subjRows = array_values(array_filter($all, static function ($r) use ($subjectKey) {
    return $r['subject'] === $subjectKey;
}));
$subjRank = 0;
$place = 0;
$prevKey = null;
$prevPlace = 0;
foreach ($subjRows as $r) {
    $key = $r['percent'] . '|' . $r['score'];
    $place++;
    if ($key !== $prevKey) {
        $prevKey = $key;
        $prevPlace = $place;
    }
    if ($r['id'] === $entry['id']) {
        $subjRank = $prevPlace;
        break;
    }
}

echo json_encode([
    'ok'              => true,
    'saved'           => $saved,
    'id'              => $entry['id'],
    'name'            => $name,
    'subject'         => $subjectKey,
    'score'           => $score,
    'total'           => $total,
    'percent'         => $percent,
    'rank'            => $rank,
    'participants'    => count($all),
    'subject_rank'    => $subjRank,
    'subject_total'   => count($subjRows),
    'details'         => $details,
    'leaderboard'     => sky_edu_exam_public_board($all, 20),
], JSON_UNESCAPED_UNICODE);
