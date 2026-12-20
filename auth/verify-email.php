<?php
/**
 * SKYWEB.AZ — Gmail Təsdiq Səhifəsi
 * Qeydiyyatdan sonra 6 rəqəmli kod burada daxil edilir.
 */
require_once __DIR__ . '/../config/config.php';
if (isLoggedIn()) redirect('');

$verifyEmail = strtolower(trim((string) ($_GET['email'] ?? ($_SESSION['pending_verify_email'] ?? ''))));
if (!filter_var($verifyEmail, FILTER_VALIDATE_EMAIL)) {
    $verifyEmail = '';
}

/* Səhifənin öz mətnləri — 4 dil */
$VT = [
    'az' => [
        'title' => 'Hesabı təsdiqlə',
        'sub' => 'Qeydiyyat zamanı göstərdiyiniz Gmail ünvanına 6 rəqəmli təsdiq kodu göndərildi:',
        'no_email' => 'E-poçt ünvanı göstərilməyib. Yenidən qeydiyyatdan keçin və ya giriş edin.',
        'code_lbl' => 'Təsdiq kodu',
        'verify' => 'Hesabı təsdiqlə',
        'verifying' => 'Yoxlanılır...',
        'no_code' => 'Kodu almadınız?',
        'resend' => 'Yenidən göndər',
        'sending' => 'Göndərilir...',
        'back_login' => '← Giriş səhifəsinə qayıt',
        'back_register' => '← Qeydiyyat səhifəsinə qayıt',
        'code_new' => 'Yeni kod göndərildi.',
        'enter_6' => 'Zəhmət olmasa 6 rəqəmli kodu tam daxil edin.',
        'wrong' => 'Təsdiq kodu yanlışdır.',
        'net_err' => 'Şəbəkə xətası baş verdi. Yenidən cəhd edin.',
        'error' => 'Xəta baş verdi.',
        'expires' => 'Kod 20 dəqiqə ərzində etibarlıdır.',
    ],
    'en' => [
        'title' => 'Verify your account',
        'sub' => 'A 6-digit verification code was sent to the Gmail address you used during registration:',
        'no_email' => 'No email address specified. Please register again or sign in.',
        'code_lbl' => 'Verification code',
        'verify' => 'Verify account',
        'verifying' => 'Checking...',
        'no_code' => 'Didn’t get the code?',
        'resend' => 'Resend',
        'sending' => 'Sending...',
        'back_login' => '← Back to sign in',
        'back_register' => '← Back to registration',
        'code_new' => 'A new code was sent.',
        'enter_6' => 'Please enter the full 6-digit code.',
        'wrong' => 'Wrong verification code.',
        'net_err' => 'A network error occurred. Please try again.',
        'error' => 'Something went wrong.',
        'expires' => 'The code is valid for 20 minutes.',
    ],
    'ru' => [
        'title' => 'Подтвердите аккаунт',
        'sub' => '6-значный код подтверждения отправлен на Gmail-адрес, указанный при регистрации:',
        'no_email' => 'Email не указан. Зарегистрируйтесь снова или войдите.',
        'code_lbl' => 'Код подтверждения',
        'verify' => 'Подтвердить аккаунт',
        'verifying' => 'Проверка...',
        'no_code' => 'Не получили код?',
        'resend' => 'Отправить снова',
        'sending' => 'Отправка...',
        'back_login' => '← Вернуться ко входу',
        'back_register' => '← Назад к регистрации',
        'code_new' => 'Новый код отправлен.',
        'enter_6' => 'Пожалуйста, введите полный 6-значный код.',
        'wrong' => 'Неверный код подтверждения.',
        'net_err' => 'Произошла ошибка сети. Попробуйте снова.',
        'error' => 'Произошла ошибка.',
        'expires' => 'Код действителен 20 минут.',
    ],
    'tr' => [
        'title' => 'Hesabı doğrula',
        'sub' => 'Kayıt sırasında belirttiğiniz Gmail adresine 6 haneli doğrulama kodu gönderildi:',
        'no_email' => 'E-posta adresi belirtilmedi. Lütfen tekrar kayıt olun veya giriş yapın.',
        'code_lbl' => 'Doğrulama kodu',
        'verify' => 'Hesabı doğrula',
        'verifying' => 'Kontrol ediliyor...',
        'no_code' => 'Kodu almadınız mı?',
        'resend' => 'Yeniden gönder',
        'sending' => 'Gönderiliyor...',
        'back_login' => '← Giriş sayfasına dön',
        'back_register' => '← Kayıt sayfasına dön',
        'code_new' => 'Yeni kod gönderildi.',
        'enter_6' => 'Lütfen 6 haneli kodu tamamen girin.',
        'wrong' => 'Doğrulama kodu yanlış.',
        'net_err' => 'Ağ hatası oluştu. Lütfen tekrar deneyin.',
        'error' => 'Bir hata oluştu.',
        'expires' => 'Kod 20 dakika geçerlidir.',
    ],
];
$vt = $VT[current_lang()] ?? $VT['az'];
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <title><?= e($vt['title']) ?> — <?= SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="../assets/css/sky.css?v=<?= sky_asset_ver('assets/css/sky.css') ?>">
  <?= render_i18n_script() ?>
  <script defer src="../assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='6 10 62 76'%3E%3Cdefs%3E%3ClinearGradient id='skySGradFav' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%2338bdf8'/%3E%3Cstop offset='100%25' stop-color='%230284c7'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z' fill='url(%23skySGradFav)'/%3E%3C/svg%3E">
  <style>
    .auth-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; position: relative; z-index: 2; box-sizing: border-box; }
    .auth-card { width: 100%; max-width: 440px; padding: 2.5rem 2.25rem; border-radius: 24px; background: rgba(8, 10, 28, 0.85) !important; border: 1.5px solid rgba(56, 189, 248, 0.25) !important; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5), 0 0 30px rgba(56, 189, 248, 0.08); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); text-align: center; box-sizing: border-box; }
    .auth-title { font-size: 1.75rem; font-weight: 800; margin-bottom: .35rem; color: #ffffff; font-family: var(--font-headings); }
    .auth-sub { font-size: .875rem; color: #cbd5e1; margin-bottom: 1.75rem; line-height: 1.45; }
    .form-label { display: block; font-weight: 600; color: #ffffff !important; font-size: 0.9rem; margin-bottom: 0.5rem; text-align: left; }
    .btn-submit { width: 100%; height: 52px; justify-content: center; margin-top: 1rem; font-size: 1rem; font-weight: 700; border-radius: 14px; background: linear-gradient(90deg, #38bdf8 0%, #6366f1 100%) !important; color: #ffffff !important; border: none; cursor: pointer; transition: var(--transition); box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3); display: flex; align-items: center; gap: 0.5rem; -webkit-tap-highlight-color: transparent; }
    .btn-submit:hover { opacity: 0.95; transform: translateY(-1px); }
    .btn-submit:disabled { background: #475569 !important; box-shadow: none; cursor: not-allowed; opacity: 0.6; }
    .auth-footer { text-align: center; margin-top: 1.5rem; font-size: .875rem; color: #cbd5e1; display: flex; flex-direction: column; gap: .6rem; }
    .auth-footer a { color: #38bdf8; text-decoration: none; font-weight: 600; }
    .auth-footer a:hover { color: #7dd3fc; text-decoration: underline; }
    .code-inputs-container { display: flex; gap: 0.5rem; justify-content: center; margin: 1.25rem 0 .5rem; }
    .code-digit-input { width: 48px; height: 54px; text-align: center; font-size: 1.6rem; font-weight: 700; border-radius: 12px; background: #f8fafc !important; border: 2px solid #cbd5e1 !important; color: #0f172a !important; transition: all 0.2s ease; -webkit-appearance: none; box-sizing: border-box; }
    .code-digit-input:focus { border-color: #38bdf8 !important; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.25) !important; outline: none; }
    .resend-box { margin-top: 1rem; font-size: 0.85rem; color: #94a3b8; }
    .btn-resend { background: none; border: none; color: #38bdf8; font-weight: 600; cursor: pointer; padding: 0; font-size: 0.85rem; text-decoration: underline; }
    .btn-resend:disabled { color: #64748b; cursor: not-allowed; text-decoration: none; }
    .email-chip { display: inline-block; margin: 0.15rem 0 0.6rem; padding: 0.3rem 0.7rem; border-radius: 999px; background: rgba(56, 189, 248, 0.12); border: 1px solid rgba(56, 189, 248, 0.35); color: #7dd3fc; font-weight: 600; font-size: 0.85rem; word-break: break-all; }
    .expires-note { font-size: 0.78rem; color: #94a3b8; margin-top: .35rem; }
    @media (max-width: 420px) {
      .auth-card { padding: 1.75rem 1.1rem; }
      .code-inputs-container { gap: 0.3rem; }
      .code-digit-input { width: 42px; height: 50px; font-size: 1.35rem; }
    }
  </style>
</head>
<body>
<canvas id="sky-canvas" aria-hidden="true"></canvas>
<div class="auth-wrap">
  <div class="auth-card glass-card">
    <a href="../" class="logo" style="display:inline-flex;align-items:center;gap:.5rem;text-decoration:none;margin-bottom:1.25rem;">
      <span class="logo-text" style="font-size:1.2rem;font-weight:800;"><span class="logo-sky" style="color:#f8fafc;">sky</span><span class="logo-web" style="color:#38bdf8;">web</span><span class="dot-az" style="color:#38bdf8;">.az</span></span>
    </a>

    <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" id="verify-email" value="<?= e($verifyEmail) ?>">

    <h1 class="auth-title"><?= e($vt['title']) ?></h1>

    <?php if ($verifyEmail === ''): ?>
      <p class="auth-sub"><?= e($vt['no_email']) ?></p>
      <div class="auth-footer">
        <a href="register.php"><?= e($vt['back_register']) ?></a>
        <a href="login.php"><?= e($vt['back_login']) ?></a>
      </div>
    <?php else: ?>
      <p class="auth-sub">
        <?= e($vt['sub']) ?><br>
        <span class="email-chip"><?= e($verifyEmail) ?></span>
      </p>

      <form id="form-verify-email" autocomplete="off">
        <div class="form-group">
          <label class="form-label"><?= e($vt['code_lbl']) ?></label>
          <div class="code-inputs-container" id="code-container">
            <input type="text" maxlength="1" class="code-digit-input" inputmode="numeric" pattern="[0-9]*" aria-label="Digit 1">
            <input type="text" maxlength="1" class="code-digit-input" inputmode="numeric" pattern="[0-9]*" aria-label="Digit 2">
            <input type="text" maxlength="1" class="code-digit-input" inputmode="numeric" pattern="[0-9]*" aria-label="Digit 3">
            <input type="text" maxlength="1" class="code-digit-input" inputmode="numeric" pattern="[0-9]*" aria-label="Digit 4">
            <input type="text" maxlength="1" class="code-digit-input" inputmode="numeric" pattern="[0-9]*" aria-label="Digit 5">
            <input type="text" maxlength="1" class="code-digit-input" inputmode="numeric" pattern="[0-9]*" aria-label="Digit 6">
          </div>
          <div style="text-align:left;" class="expires-note"><?= e($vt['expires']) ?></div>
        </div>

        <button type="submit" class="btn-submit" id="btn-verify-email">
          <span><?= e($vt['verify']) ?></span>
        </button>
      </form>

      <div class="resend-box">
        <?= e($vt['no_code']) ?>
        <button type="button" class="btn-resend" id="btn-resend-trigger" disabled><?= e($vt['resend']) ?> (<span id="timer-sec">60</span>s)</button>
      </div>

      <div class="auth-footer">
        <a href="login.php"><?= e($vt['back_login']) ?></a>
        <a href="register.php"><?= e($vt['back_register']) ?></a>
      </div>
    <?php endif; ?>
  </div>
</div>

<script src="../assets/js/auth-ajax.js" defer></script>
<script src="../assets/js/main.js" defer></script>
<script>
<?php require __DIR__ . '/../config/auth-ajax-inline.php'; ?>
  const VT = <?= json_encode($vt, JSON_UNESCAPED_UNICODE) ?>;
  const skyVerifyEndpoint = <?= json_encode(SITE_URL . '/auth/verify-email-process.php', JSON_UNESCAPED_SLASHES) ?>;
  const verifyEmailValue = document.getElementById('verify-email') ? document.getElementById('verify-email').value : '';
  let resendTimer = null;
  let secondsRemaining = 0;

  function startResendTimer(seconds) {
    clearInterval(resendTimer);
    secondsRemaining = Number(seconds) > 0 ? Number(seconds) : 60;
    const btn = document.getElementById('btn-resend-trigger');
    const label = document.getElementById('timer-sec');
    if (!btn || !label) return;
    btn.disabled = true;
    label.textContent = secondsRemaining;
    btn.firstChild.nodeValue = VT.resend + ' (';
    resendTimer = setInterval(() => {
      secondsRemaining--;
      label.textContent = secondsRemaining > 0 ? secondsRemaining : 0;
      if (secondsRemaining <= 0) {
        clearInterval(resendTimer);
        btn.disabled = false;
        btn.innerHTML = VT.resend;
      }
    }, 1000);
  }

  function getCode() {
    let code = '';
    document.querySelectorAll('.code-digit-input').forEach(inp => { code += inp.value.replace(/\D/g, ''); });
    return code;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('code-container');
    if (container) {
      const inputs = container.querySelectorAll('input');
      inputs.forEach((input, index) => {
        input.addEventListener('input', (e) => {
          e.target.value = e.target.value.replace(/[^0-9]/g, '').slice(0, 1);
          if (e.target.value.length === 1 && index < inputs.length - 1) inputs[index + 1].focus();
        });
        input.addEventListener('keydown', (e) => {
          if (e.key === 'Backspace' && !input.value && index > 0) inputs[index - 1].focus();
        });
        input.addEventListener('paste', (e) => {
          e.preventDefault();
          const text = ((e.clipboardData || window.clipboardData).getData('text') || '').replace(/\D/g, '').slice(0, 6);
          if (text.length === 6) {
            inputs.forEach((inp, idx) => { inp.value = text[idx]; });
            inputs[inputs.length - 1].focus();
          }
        });
      });
      inputs[0].focus();
    }

    const form = document.getElementById('form-verify-email');
    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const code = getCode();
        if (code.length !== 6) {
          window.skyToast(VT.enter_6, '❌');
          return;
        }
        const btn = document.getElementById('btn-verify-email');
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span>' + VT.verifying + '</span>';

        const fd = new FormData();
        fd.append('csrf', document.getElementById('csrf-token').value);
        fd.append('action', 'verify');
        fd.append('email', verifyEmailValue);
        fd.append('code', code);

        try {
          const result = await window.skyAuthPost(skyVerifyEndpoint, fd);
          if (result.success) {
            window.skyToast(result.message, '✅');
            setTimeout(() => { window.location.href = result.redirect || '../index.php'; }, 1200);
          } else {
            window.skyToast(result.message || VT.wrong, '❌');
            btn.disabled = false;
            btn.innerHTML = original;
            document.querySelectorAll('.code-digit-input').forEach(inp => { inp.value = ''; });
            const first = document.querySelector('.code-digit-input');
            if (first) first.focus();
          }
        } catch (err) {
          window.skyToast(window.skyAuthError(err, VT.net_err), '❌');
          btn.disabled = false;
          btn.innerHTML = original;
        }
      });
    }

    const resendBtn = document.getElementById('btn-resend-trigger');
    if (resendBtn) {
      resendBtn.addEventListener('click', async () => {
        resendBtn.disabled = true;
        resendBtn.textContent = VT.sending;
        const fd = new FormData();
        fd.append('csrf', document.getElementById('csrf-token').value);
        fd.append('action', 'resend');
        fd.append('email', verifyEmailValue);
        try {
          const result = await window.skyAuthPost(skyVerifyEndpoint, fd);
          if (result.success) {
            window.skyToast(result.message || VT.code_new, '✅');
            startResendTimer(result.cooldown || 60);
          } else {
            window.skyToast(result.message || VT.error, '❌');
            if (result.wait) {
              startResendTimer(result.wait);
            } else {
              resendBtn.disabled = false;
              resendBtn.innerHTML = VT.resend;
            }
          }
        } catch (err) {
          window.skyToast(window.skyAuthError(err, VT.net_err), '❌');
          resendBtn.disabled = false;
          resendBtn.innerHTML = VT.resend;
        }
      });
    }
  });
</script>
</body>
</html>
