<?php
/**
 * SKYWEB.AZ — Saytdan birbaşa info@skyweb.az ünvanına mesaj
 * POST /api/message.php
 *
 * Body (JSON): csrf, name, email, subject, message
 *  1) Məktubu SMTP ilə info@skyweb.az ünvanına göndərir
 *  2) Müraciəti business_orders cədvəlinə də yazır (itməsin)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mail.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'message' => sky_literal_translate('Method Not Allowed')]));
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => __('mail_required', 'Bütün xanaları doldurun.'), 'message_key' => 'mail_required']));
}

if (!csrf_verify((string) ($data['csrf'] ?? ''))) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => __('mail_error', 'Xəta baş verdi. Yenidən cəhd edin.'), 'message_key' => 'mail_error']));
}

$name    = trim(strip_tags((string) ($data['name'] ?? '')));
$email   = trim((string) ($data['email'] ?? ''));
$subject = trim(strip_tags((string) ($data['subject'] ?? '')));
$message = trim(strip_tags((string) ($data['message'] ?? '')));
$honeypot = trim((string) ($data['website'] ?? ''));

if ($honeypot !== '') {
    // Bot — sükutla uğurlu cavab qaytarırıq.
    echo json_encode(['success' => true, 'message' => __('mail_success', 'Məktubunuz göndərildi! Tezliklə cavab verəcəyik.'), 'message_key' => 'mail_success']);
    exit;
}

if ($name === '' || $subject === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    die(json_encode(['success' => false, 'message' => __('mail_required', 'Bütün xanaları doldurun və e-poçt ünvanını düzgün yazın.'), 'message_key' => 'mail_required']));
}

if (mb_strlen($name, 'UTF-8') > 120 || mb_strlen($subject, 'UTF-8') > 200 || mb_strlen($message, 'UTF-8') > 5000) {
    http_response_code(422);
    die(json_encode(['success' => false, 'message' => __('mail_error', 'Xəta baş verdi. Yenidən cəhd edin.'), 'message_key' => 'mail_error']));
}

$to = defined('SITE_EMAIL') ? SITE_EMAIL : 'info@skyweb.az';
$mailSubject = '[Skyweb.az] ' . $subject;
$mailBody = "Saytdan yeni mesaj\n"
    . "----------------------------------------\n"
    . "Ad: " . $name . "\n"
    . "E-poçt: " . $email . "\n"
    . "Mövzu: " . $subject . "\n"
    . "Tarix: " . date('Y-m-d H:i:s') . "\n"
    . "----------------------------------------\n\n"
    . $message . "\n";

// 1) Əvvəlcə bazaya yaz (admin paneldə itməsin)
$stored = false;
try {
    $pdo = db();
    $stmt = $pdo->prepare("
        INSERT INTO business_orders
          (contact_name, contact_phone, contact_email, service_type, requirements, status)
        VALUES (:name, :phone, :email, :service, :req, 'new')
    ");
    $stmt->execute([
        ':name'    => $name,
        ':phone'   => '',
        ':email'   => $email,
        ':service' => 'custom',
        ':req'     => $subject . "\n\n" . $message,
    ]);
    $stored = true;
} catch (Throwable $e) {
    error_log('[Message API] DB: ' . $e->getMessage());
}

// 2) Cavabı dərhal göndər, sonra SMTP göndərişini tamamla (timeout istifadəçini bloklamasın).
$successPayload = json_encode([
    'success' => true,
    'message' => __('mail_success', 'Məktubunuz göndərildi! Tezliklə cavab verəcəyik.'),
    'message_key' => 'mail_success',
]);
$failPayload = json_encode([
    'success' => false,
    'message' => __('mail_error', 'Xəta baş verdi. Yenidən cəhd edin.'),
    'message_key' => 'mail_error',
]);

if ($stored) {
    echo $successPayload;
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        @litespeed_finish_request();
    }
    try {
        sky_mail_send($to, $mailSubject, $mailBody);
    } catch (Throwable $e) {
        error_log('[Message API] mail: ' . $e->getMessage());
    }
} else {
    $result = sky_mail_send($to, $mailSubject, $mailBody);
    $mailSent = !empty($result['ok']) && (($result['via'] ?? '') !== 'log');
    if (!$mailSent) {
        http_response_code(500);
        echo $failPayload;
    } else {
        echo $successPayload;
    }
}
