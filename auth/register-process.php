<?php
$_sky_json_buffer_level = ob_get_level();
ob_start(); // JSON endpoint: include-time warnings must never corrupt the body.
/**
 * SKYWEB.AZ — Qeydiyyat Prosesi
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/phone.php';
require_once __DIR__ . '/../config/email-verification.php';

// Discard anything printed while loading config/lang and keep JSON clean.
while (ob_get_level() > $_sky_json_buffer_level) { ob_end_clean(); }
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Yanlış sorğu metodu.')]);
    exit;
}

// CSRF yoxlanışı
$csrf = $_POST['csrf'] ?? '';
if (!csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Təhlükəsizlik xətası (CSRF). Səhifəni yeniləyin.')]);
    exit;
}

$fullname = trim($_POST['fullname'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';
$role = 'user';

// Sadə validasiyalar
if (empty($fullname) || empty($email) || empty($phone) || empty($password) || empty($password_confirm)) {
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Zəhmət olmasa bütün məcburi sahələri doldurun.')]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Düzgün e-poçt ünvanı daxil edin.')]);
    exit;
}

// Qeydiyyat yalnız Gmail ünvanı ilə mümkündür — bərpa kodu həmin ünvana gedəcək.
if (!sky_ev_gmail_ok($email)) {
    echo json_encode(['success' => false, 'message' => __('auth_gmail_required', 'Qeydiyyat üçün yalnız Gmail ünvanı qəbul olunur (məs. ad@gmail.com).')]);
    exit;
}

// Telefon vahid formata salınır: 994XXXXXXXXX (köhnə formalar oxunur)
$phone_variants = sky_phone_variants($phone);
$phone_cleaned = sky_phone_normalize($phone);
if ($phone_cleaned === '' || !$phone_variants) {
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Düzgün telefon nömrəsi daxil edin (Məs. +994 50 123 45 67).')]);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Şifrə minimum 6 simvoldan ibarət olmalıdır.')]);
    exit;
}

if ($password !== $password_confirm) {
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Şifrələr eyni deyil.')]);
    exit;
}

try {
    $pdo = db();
    
    // E-poçt və ya Telefon dublikat yoxlanışı (nömrənin bütün yazılışları)
    $placeholders = implode(',', array_fill(0, count($phone_variants), '?'));
    $stmt = $pdo->prepare("SELECT email, phone FROM users WHERE email = ? OR phone IN ($placeholders)");
    $stmt->execute(array_merge([$email], $phone_variants));
    $existingUser = $stmt->fetch();

    if ($existingUser) {
        if (strcasecmp((string) $existingUser['email'], $email) === 0) {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('Bu e-poçt ünvanı ilə artıq qeydiyyatdan keçilib.')]);
        } else {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('Bu telefon nömrəsi ilə artıq qeydiyyatdan keçilib.')]);
        }
        exit;
    }
    
    // Şifrənin heşlənməsi
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Default preset avatar
    $avatar_preset = 'preset:avatar1';
    
    // 6 rəqəmli təsdiq kodu (20 dəqiqə) üçün sxemi əvvəlcədən hazırla —
    // cədvəl ilk dəfə yaranırsa köhnə istifadəçilər təsdiqlənmiş sayılır.
    sky_ev_ensure_schema($pdo);

    // Verilənlər bazasına yazmaq — hesab təsdiq koduna qədər aktiv deyil
    $stmt = $pdo->prepare("INSERT INTO users (fullname, email, phone, password_hash, role, avatar_url, is_verified) VALUES (?, ?, ?, ?, ?, ?, 0)");
    $stmt->execute([$fullname, $email, $phone_cleaned, $password_hash, $role, $avatar_preset]);
    
    $userId = $pdo->lastInsertId();

    // Kod yaradılır və Gmail ünvanına göndərilir.
    $send = sky_ev_send_code($pdo, $email, 'register');
    if (empty($send['ok'])) {
        error_log('[auth/register] verification mail failed: ' . ($send['error'] ?? 'unknown'));
    }

    $_SESSION['pending_verify_email'] = $email;
    unset($_SESSION['user_id'], $_SESSION['user']);

    echo json_encode([
        'success' => true,
        'require_verification' => true,
        'email' => $email,
        'message' => __('auth_verify_code_sent', 'Təsdiq kodu Gmail ünvanınıza göndərildi. Kodu daxil edərək qeydiyyatı tamamlayın.'),
        'redirect' => SITE_URL . '/auth/verify-email.php?email=' . rawurlencode($email)
    ]);
    
} catch (Throwable $e) {
    error_log('[auth/register] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Sistem xətası baş verdi: ') . sky_literal_translate('Yenidən cəhd edin!')]);
}
