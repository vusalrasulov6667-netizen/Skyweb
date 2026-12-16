<?php
$_sky_json_buffer_level = ob_get_level();
ob_start(); // JSON endpoint: include-time warnings must never corrupt the body.
/**
 * SKYWEB.AZ — E-poçt Təsdiqi Prosesi
 * action: verify | resend
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/email-verification.php';

while (ob_get_level() > $_sky_json_buffer_level) { ob_end_clean(); }
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Yanlış sorğu metodu.')]);
    exit;
}

$csrf = $_POST['csrf'] ?? '';
if (!csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Təhlükəsizlik xətası (CSRF). Səhifəni yeniləyin.')]);
    exit;
}

$action = trim((string) ($_POST['action'] ?? 'verify'));
$email = strtolower(trim((string) ($_POST['email'] ?? ($_SESSION['pending_verify_email'] ?? ''))));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => __('auth_verify_email_required', 'E-poçt ünvanı tapılmadı. Yenidən qeydiyyatdan keçin.')]);
    exit;
}

try {
    $pdo = db();
    sky_ev_ensure_schema($pdo);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => __('auth_verify_not_found', 'Bu e-poçt ünvanı ilə hesab tapılmadı.')]);
        exit;
    }

    $alreadyVerified = (!isset($user['is_verified']) || (int) $user['is_verified'] === 1);

    if ($action === 'resend') {
        if ($alreadyVerified) {
            echo json_encode([
                'success' => true,
                'message' => __('auth_verify_already', 'Bu hesab artıq təsdiqlənib. Giriş edə bilərsiniz.'),
                'redirect' => SITE_URL . '/auth/login.php'
            ]);
            exit;
        }

        $wait = sky_ev_resend_wait($pdo, $email, 'register');
        if ($wait > 0) {
            echo json_encode([
                'success' => false,
                'wait' => $wait,
                'message' => str_replace('{sec}', (string) $wait, __('auth_verify_resend_wait', 'Yeni kod göndərmək üçün {sec} saniyə gözləyin.'))
            ]);
            exit;
        }

        sky_ev_send_code($pdo, $email, 'register');
        echo json_encode([
            'success' => true,
            'message' => __('auth_verify_code_resent', 'Yeni təsdiq kodu Gmail ünvanınıza göndərildi.'),
            'cooldown' => SKY_EV_RESEND_COOLDOWN,
            'expires_in' => SKY_EV_TTL_SECONDS
        ]);
        exit;
    }

    // action: verify
    if ($alreadyVerified) {
        echo json_encode([
            'success' => true,
            'message' => __('auth_verify_already', 'Bu hesab artıq təsdiqlənib. Giriş edə bilərsiniz.'),
            'redirect' => SITE_URL . '/auth/login.php'
        ]);
        exit;
    }

    $code = preg_replace('/\D/', '', (string) ($_POST['code'] ?? ''));
    if (strlen($code) !== 6) {
        echo json_encode(['success' => false, 'message' => __('auth_verify_code_invalid', 'Zəhmət olmasa 6 rəqəmli kodu tam daxil edin.')]);
        exit;
    }

    $check = sky_ev_verify_code($pdo, $email, 'register', $code);
    if (empty($check['ok'])) {
        $err = (string) ($check['error'] ?? '');
        if ($err === 'expired') {
            $msg = __('auth_verify_code_expired', 'Kodun müddəti bitib. Yeni kod göndərin.');
        } elseif ($err === 'too_many') {
            $msg = __('auth_verify_too_many', 'Çox sayda yanlış cəhd. Yeni kod göndərin.');
        } elseif ($err === 'wrong') {
            $msg = __('auth_verify_code_wrong', 'Təsdiq kodu yanlışdır.');
        } else {
            $msg = __('auth_verify_code_expired', 'Kodun müddəti bitib. Yeni kod göndərin.');
        }
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    // Uğurlu təsdiq: hesabı aktivləşdir və daxil et.
    sky_ev_mark_verified($pdo, $email);
    sky_ev_delete_codes($pdo, $email, 'register');
    unset($_SESSION['pending_verify_email']);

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
        'message' => __('auth_verify_success', 'Hesabınız təsdiqləndi! Yönləndirilirsiniz...'),
        'redirect' => SITE_URL . '/index.php'
    ]);
    exit;

} catch (Throwable $e) {
    error_log('[auth/verify-email] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Sistem xətası baş verdi: ') . sky_literal_translate('Yenidən cəhd edin!')]);
}
