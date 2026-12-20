<?php
$_sky_json_buffer_level = ob_get_level();
ob_start(); // JSON endpoint: include-time warnings must never corrupt the body.
/**
 * SKYWEB.AZ — Giriş Prosesi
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

$email_or_phone = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

/*
 * Admin girisi — saytin "Daxil ol" formasi ile.
 * Istifadeci adi SKY_ADMIN_USER ile eynidirse, admin paneline yonlendirir.
 * Ziyaretci ucun hec bir melumat gorunmur (soz yalniz formanin daxilindedir).
 */
require_once __DIR__ . '/../config/admin.php';
if ($email_or_phone !== '' && hash_equals(strtolower(SKY_ADMIN_USER), strtolower($email_or_phone))) {
    if (sky_admin_is_locked()) {
        echo json_encode(['success' => false, 'message' => sky_literal_translate('Cox sayda ugursuz cehd. Bir az sonra yeniden cehd edin.')]);
        exit;
    }
    if ($password !== '' && sky_admin_verify_password($password)) {
        sky_admin_login_session();
        sky_admin_clear_failures();
        $_SESSION['user_id'] = 0;
        $_SESSION['user'] = [
            'id'         => 0,
            'fullname'   => SKY_ADMIN_USER,
            'email'      => '',
            'phone'      => '',
            'role'       => 'admin',
            'avatar_url' => '',
        ];
        echo json_encode([
            'success'  => true,
            'message'  => sky_literal_translate('Giris ugurla tamamlandi! Yonlendirilirsiniz...'),
            'redirect' => rtrim(SITE_URL, '/') . '/admin/',
        ]);
        exit;
    }
    sky_admin_register_failure();
    echo json_encode(['success' => false, 'message' => sky_literal_translate('E-poct/telefon ve ya sifre yanlisdir.')]);
    exit;
}

if (empty($email_or_phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => sky_literal_translate('E-poçt / telefon və şifrə sahələrini doldurun.')]);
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

    // E-poçtu təsdiqlənməmiş hesab girişə buraxılmır — təsdiq ekranına yönləndirilir.
    $isVerified = !isset($user['is_verified']) || (int) $user['is_verified'] === 1;
    if (!$isVerified) {
        $pendingEmail = strtolower(trim((string) $user['email']));
        try {
            sky_ev_ensure_schema($pdo);
            if (sky_ev_resend_wait($pdo, $pendingEmail, 'register') === 0) {
                sky_ev_send_code($pdo, $pendingEmail, 'register');
            }
        } catch (Throwable $e) {
            error_log('[auth/login] verification resend: ' . $e->getMessage());
        }
        $_SESSION['pending_verify_email'] = $pendingEmail;
        echo json_encode([
            'success' => false,
            'needs_verification' => true,
            'email' => $pendingEmail,
            'message' => __('auth_login_needs_verification', 'Hesabınız hələ təsdiqlənməyib. Gmail ünvanınıza göndərilən kodu daxil edin.'),
            'redirect' => SITE_URL . '/auth/verify-email.php?email=' . rawurlencode($pendingEmail)
        ]);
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
    
    // Təhlükəsiz "return" yönləndirməsi (yalnız sayt daxilindəki yol və ya SITE_URL altındakı ünvan)
    $skyRedirect = SITE_URL . '/index.php';
    $skyReturn = isset($_POST['return']) && is_string($_POST['return']) ? trim($_POST['return']) : '';
    if ($skyReturn !== '') {
        $skySiteBase = rtrim(SITE_URL, '/');
        $skyLocalPath = ($skyReturn[0] === '/' && !str_starts_with($skyReturn, '//') && !str_contains($skyReturn, '\\'));
        $skyFullPath = ($skySiteBase !== '' && str_starts_with($skyReturn, $skySiteBase . '/'));
        if ($skyLocalPath && $skySiteBase !== '') {
            $skyRedirect = $skySiteBase . $skyReturn;
        } elseif ($skyFullPath) {
            $skyRedirect = $skyReturn;
        }
    }

    echo json_encode([
        'success' => true,
        'message' => sky_literal_translate('Giriş uğurla tamamlandı! Yönləndirilirsiniz...'),
        'redirect' => $skyRedirect
    ]);
    
} catch (Throwable $e) {
    error_log('[auth/login] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Giriş zamanı xəta baş verdi: ') . sky_literal_translate('Yenidən cəhd edin!')]);
}
