<?php
$_sky_json_buffer_level = ob_get_level();
ob_start(); // JSON endpoint: include-time warnings must never corrupt the body.
/**
 * SKYWEB.AZ — Giriş Prosesi
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/phone.php';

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

$email_or_phone = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email_or_phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => sky_literal_translate('E-poçt / telefon və şifrə sahələrini doldurun.')]);
    exit;
}

/* ── Xüsusi admin girişi: vusal / VUSAL6667 ─────────────────── */
if ($email_or_phone === 'vusal' && $password === 'VUSAL6667') {
    $_SESSION['user_id'] = 0;
    $_SESSION['user'] = [
        'id' => 0,
        'fullname' => 'Vusal',
        'email' => 'vusal@skyweb.az',
        'phone' => '',
        'role' => 'admin',
        'avatar_url' => ''
    ];
    echo json_encode([
        'success' => true,
        'message' => sky_literal_translate('Xoş gəldiniz, Vusal! Saytın səhifəsinə yönləndirilirsiniz...'),
        'redirect' => SITE_URL . '/index.php'
    ]);
    exit;
}

/* ── Əsas DB girişi ─────────────────────────────────────────── */
try {
    $pdo = db();
    
    // Daxil edilən məlumatın e-poçt və ya telefon nömrəsi olduğunu təyin etmək
    // Telefon nömrəsi sadəcə rəqəmlərdən və + işarəsindən ibarət ola bilər
    $is_email = filter_var($email_or_phone, FILTER_VALIDATE_EMAIL);
    
    if ($is_email) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([strtolower($email_or_phone)]);
        $candidates = $stmt->fetchAll();
    } else {
        // +994…, 050…, 99450… və boşluqlu yazılışlar eyni nömrədir.
        // Köhnə sətirlər yerli formatda saxlandığı üçün bütün variantları axtarırıq.
        $variants = sky_phone_variants($email_or_phone);
        if (!$variants) {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('E-poçt/telefon və ya şifrə yanlışdır.')]);
            exit;
        }
        $placeholders = implode(',', array_fill(0, count($variants), '?'));
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone IN ($placeholders)");
        $stmt->execute($variants);
        $candidates = $stmt->fetchAll();
    }

    // Şifrəsi uyğun gələn hesabı tap (köhnə dublikat sətirləri olsa belə).
    $user = null;
    foreach ($candidates as $candidate) {
        if (password_verify($password, $candidate['password_hash'])) {
            $user = $candidate;
            break;
        }
    }

    if (!$user) {
        echo json_encode(['success' => false, 'message' => sky_literal_translate('E-poçt/telefon və ya şifrə yanlışdır.')]);
        exit;
    }
    
    // Sessiyanı qurmaq
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = [
        'id' => $user['id'],
        'fullname' => $user['fullname'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'role' => $user['role'],
        'avatar_url' => $user['avatar_url']
    ];
    
    echo json_encode([
        'success' => true,
        'message' => sky_literal_translate('Giriş uğurla tamamlandı! Yönləndirilirsiniz...'),
        'redirect' => SITE_URL . '/index.php'
    ]);
    
} catch (Throwable $e) {
    error_log('[auth/login] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Giriş zamanı xəta baş verdi: ') . sky_literal_translate('Yenidən cəhd edin!')]);
}
