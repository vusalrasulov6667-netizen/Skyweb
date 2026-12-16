<?php
$_sky_json_buffer_level = ob_get_level();
ob_start(); // JSON endpoint: include-time warnings must never corrupt the body.
/**
 * SKYWEB.AZ — Şifrə Bərpa Prosesi
 * Kod qeydiyyat zamanı göstərilən Gmail ünvanına göndərilir, 20 dəqiqə etibarlıdır.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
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

// CSRF check
$csrf = $_POST['csrf'] ?? '';
if (!csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Təhlükəsizlik xətası (CSRF). Səhifəni yeniləyin.')]);
    exit;
}

$action = trim($_POST['action'] ?? '');

try {
    $pdo = db();
    sky_ev_ensure_schema($pdo);

    if ($action === 'send_code') {
        $email = strtolower(trim($_POST['email'] ?? ''));

        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('Zəhmət olmasa e-poçt ünvanınızı daxil edin.')]);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('Düzgün e-poçt ünvanı daxil edin.')]);
            exit;
        }

        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('Bu e-poçt ünvanı ilə qeydiyyatdan keçmiş istifadəçi tapılmadı.')]);
            exit;
        }

        // Spam qoruması: eyni ünvana 60 saniyədə bir kod.
        $wait = sky_ev_resend_wait($pdo, $email, 'reset');
        if ($wait > 0) {
            echo json_encode([
                'success' => false,
                'wait' => $wait,
                'message' => str_replace('{sec}', (string) $wait, __('auth_verify_resend_wait', 'Yeni kod göndərmək üçün {sec} saniyə gözləyin.'))
            ]);
            exit;
        }

        sky_ev_send_code($pdo, $email, 'reset');

        echo json_encode([
            'success' => true,
            'message' => sky_literal_translate('Bərpa təsdiq kodu e-poçt ünvanınıza göndərildi. Zəhmət olmasa yoxlayın.')
        ]);
        exit;

    } elseif ($action === 'verify_code') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $code = trim($_POST['code'] ?? '');

        if (empty($email) || empty($code)) {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('E-poçt və təsdiq kodu daxil edilməlidir.')]);
            exit;
        }

        $check = sky_ev_verify_code($pdo, $email, 'reset', $code);
        if (empty($check['ok'])) {
            $err = (string) ($check['error'] ?? '');
            if ($err === 'too_many') {
                $msg = __('auth_verify_too_many', 'Çox sayda yanlış cəhd. Yeni kod göndərin.');
            } else {
                $msg = sky_literal_translate('Daxil etdiyiniz təsdiq kodu yanlışdır və ya müddəti bitib.');
            }
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }

        // Store verification flags in session; kod artıq istifadə olunub.
        sky_ev_delete_codes($pdo, $email, 'reset');
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_verified'] = true;

        echo json_encode([
            'success' => true,
            'message' => sky_literal_translate('Təsdiq kodu doğrulandı! İndi yeni şifrənizi təyin edə bilərsiniz.')
        ]);
        exit;

    } elseif ($action === 'reset_password') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        // Verify session flags
        if (empty($_SESSION['reset_verified']) || $_SESSION['reset_verified'] !== true || empty($_SESSION['reset_email']) || $_SESSION['reset_email'] !== $email) {
            echo json_encode(['success' => false, 'message' => sky_literal_translate('İcazəsiz əməliyyat. Yenidən cəhd edin.')]);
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

        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Update user password in DB (+ e-poçt sahibliyi sübut olundu)
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, is_verified = 1, email_verified_at = ? WHERE email = ?");
        $stmt->execute([$password_hash, date('Y-m-d H:i:s'), $email]);

        // Clear password resets (legacy table + new table)
        $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
        sky_ev_delete_codes($pdo, $email);

        // Unset session flags
        unset($_SESSION['reset_verified'], $_SESSION['reset_email']);

        echo json_encode([
            'success' => true,
            'message' => sky_literal_translate('Şifrəniz uğurla yeniləndi! Giriş səhifəsinə yönləndirilirsiniz...'),
            'redirect' => 'login.php'
        ]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => sky_literal_translate('Naməlum fəaliyyət.')]);
        exit;
    }

} catch (Throwable $e) {
    error_log('[auth/forgot-password] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => sky_literal_translate('Xəta baş verdi: ') . sky_literal_translate('Yenidən cəhd edin!')]);
}
