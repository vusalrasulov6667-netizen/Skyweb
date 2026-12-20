<?php
/**
 * SKYWEB.AZ — Contact Form API Endpoint
 * POST /api/contact.php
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

if (!$data) {
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => sky_literal_translate('Yanlış format')]));
}

// CSRF yoxlaması — form artıq tokeni göndərir.
if (!csrf_verify((string) ($data['csrf'] ?? ''))) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => sky_literal_translate('Təhlükəsizlik xətası')]));
}

// Sanitize
$name    = trim(strip_tags($data['name']    ?? ''));
$phone   = trim(strip_tags($data['phone']   ?? ''));
$email   = trim(strip_tags($data['email']   ?? ''));
$service = trim(strip_tags($data['service'] ?? 'other'));
$message = trim(strip_tags($data['message'] ?? ''));

if (strlen($name) < 2 || strlen($phone) < 7) {
    http_response_code(422);
    die(json_encode(['success' => false, 'message' => __('contact_error', 'Ad və telefon məcburidir')]));
}

try {
    $pdo = db();
    $stmt = $pdo->prepare("
        INSERT INTO business_orders
          (contact_name, contact_phone, contact_email, service_type, requirements, status)
        VALUES (:name, :phone, :email, :service, :message, 'new')
    ");
    $stmt->execute([
        ':name'    => $name,
        ':phone'   => $phone,
        ':email'   => $email ?: null,
        ':service' => in_array($service, ['skywork','business','smm','game','cv','other']) ? $service : 'other',
        ':message' => $message ?: null,
    ]);

    // Cavabı dərhal göndər; e-poçt bildirişi cavab bağlandıqdan sonra icra olunur.
    echo json_encode(['success' => true, 'message' => __('contact_success', 'Müraciətiniz uğurla göndərildi!')]);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        @litespeed_finish_request();
    }

    // Admin paneldəki info@skyweb.az poçt qutusuna da bildiriş göndər.
    try {
        $mailBody = "Saytın əlaqə formundan yeni müraciət\n"
            . "Ad: {$name}\nTelefon: {$phone}\nE-poçt: " . ($email !== '' ? $email : '-') . "\n"
            . "Xidmət: {$service}\n\n{$message}\n";
        sky_mail_send((defined('SITE_EMAIL') ? SITE_EMAIL : 'info@skyweb.az'), '[Skyweb.az] Yeni əlaqə müraciəti: ' . $name, $mailBody);
    } catch (Throwable $e) {
        error_log('[Contact API] mail: ' . $e->getMessage());
    }

} catch (Throwable $e) {
    error_log('[Contact API] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => __('contact_error', 'Müraciət saxlanılmadı. Yenidən cəhd edin.')]);
}
