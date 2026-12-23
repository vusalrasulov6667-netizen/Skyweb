<?php
/**
 * SKYWEB.AZ — ADMIN PANEL
 * ---------------------------------------------------------------
 * Yalnız admin girişi ilə açılır.
 * İdarə edir:
 *   • «Əməkdaşlıq Etdiyimiz Brendlər» bölməsinin publik görünürlüyü
 *   • Partner brend adları, loqoları, keçid linkləri (CRUD)
 *   • Sıralama və hər brendin ayrıca görünürlüyü
 *   • Admin şifrəsinin dəyişdirilməsi
 *
 * Bölmə publik frontend-də DEFAULT OLARAK GİZLİDİR.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/admin.php';
require_once __DIR__ . '/../config/partners.php';
require_once __DIR__ . '/../config/imap.php';
require_once __DIR__ . '/../config/feedback.php';

header('X-Robots-Tag: noindex, nofollow', true);
header('Referrer-Policy: same-origin', true);

/* ───────────────────────── Köməkçilər ───────────────────────── */

function sky_admin_flash(string $type, string $message): void {
    $_SESSION['sky_admin_flash'][] = ['type' => $type, 'message' => $message];
}

function sky_admin_take_flash(): array {
    $flash = $_SESSION['sky_admin_flash'] ?? [];
    unset($_SESSION['sky_admin_flash']);
    return is_array($flash) ? $flash : [];
}

/** Aktiv tab (dashboard / mailbox / brands / form / users / security) */
function sky_admin_current_tab(): string {
    $tab = (string) ($_POST['tab'] ?? $_GET['tab'] ?? 'dashboard');
    $valid = ['dashboard', 'mailbox', 'feedback', 'brands', 'form', 'users', 'security'];
    return in_array($tab, $valid, true) ? $tab : 'dashboard';
}

/** IMAP tarixini qısa formata salır (d.m.Y H:i). */
function sky_admin_mail_date(string $raw): string {
    $ts = strtotime($raw);
    return $ts === false ? $raw : date('d.m.Y H:i', $ts);
}

/**
 * Brend sahibliyi yoxlaması.
 * Boş sahib = hamıya aid (köhnə qeydlər).
 * «vusal» köhnə sahib adıdır — indiki admin adı ilə eyni hesab olunur.
 */
function sky_admin_owner_matches(string $owner, string $current): bool {
    if ($owner === '') {
        return true;
    }
    if ($owner === $current) {
        return true;
    }
    $legacy = ['vusal', SKY_ADMIN_USER];
    return in_array($owner, $legacy, true) && in_array($current, $legacy, true);
}

function sky_admin_redirect(string $to = ''): void {
    if ($to === '') {
        $to = 'index.php?tab=' . sky_admin_current_tab();
    }
    header('Location: ' . $to);
    exit;
}

function sky_admin_is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Admin-only language links (kept separate from the homepage site switcher). */
function sky_admin_lang_links(): string {
    $out = '<span class="admin-lang-switch" data-sky-no-translate>';
    foreach (['az', 'en', 'ru', 'tr'] as $code) {
        $active = current_lang() === $code;
        $out .= '<a class="admin-lang-link' . ($active ? ' is-active' : '') . '" href="'
             . e(lang_url($code)) . '" title="' . strtoupper($code) . '">' . strtoupper($code) . '</a>';
    }
    return $out . '</span>';
}

/** Admin panel üçün Skyweb loqosu (saytın əsas loqosu ilə eyni) */
function sky_admin_logo_svg(): string {
    return '<svg class="admin-logo-svg" viewBox="0 0 142 96" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
        . '<defs>'
        . '<linearGradient id="skyAdminGrad" x1="0%" y1="0%" x2="100%" y2="100%">'
        . '<stop offset="0%" stop-color="#38bdf8"/>'
        . '<stop offset="100%" stop-color="#0284c7"/>'
        . '</linearGradient>'
        . '<filter id="skyAdminGlow" x="-20%" y="-20%" width="140%" height="140%">'
        . '<feGaussianBlur stdDeviation="3" result="blur"/>'
        . '<feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>'
        . '</filter>'
        . '</defs>'
        . '<path d="M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z" fill="url(#skyAdminGrad)"/>'
        . '<g filter="url(#skyAdminGlow)">'
        . '<path d="M48,20 Q64,13 80,13 L110,13" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85"/>'
        . '<circle cx="110" cy="13" r="2.2" fill="var(--neon-cyan)"/>'
        . '<path d="M54,32 Q70,30 84,30 L110,30" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85"/>'
        . '<circle cx="110" cy="30" r="2.2" fill="var(--neon-cyan)"/>'
        . '<path d="M60,48 L110,48" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85"/>'
        . '<circle cx="110" cy="48" r="2.2" fill="var(--neon-cyan)"/>'
        . '<path d="M54,64 Q70,66 84,66 L110,66" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85"/>'
        . '<circle cx="110" cy="66" r="2.2" fill="var(--neon-cyan)"/>'
        . '</g>'
        . '</svg>';
}

/* Loqo upload / silmə və URL təmizləmə funksiyaları `config/partners.php`-dədir
   (footer-daxili idarəetmə ilə ortaq istifadə üçün). */

/* ───────────────────────── POST əməliyyatları ───────────────────────── */

$editId = trim((string) ($_GET['edit'] ?? ''));
$currentAdmin = $_SESSION['user']['fullname'] ?? SKY_ADMIN_USER;

if (sky_admin_is_post()) {
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        sky_admin_flash('error', sky_partner_msg('partner_flash_csrf', 'Təhlükəsizlik xətası (CSRF). Səhifəni yeniləyib yenidən cəhd edin.'));
        sky_admin_redirect();
    }

    $action = (string) ($_POST['action'] ?? '');

    /* ── Giriş ───────────────────────────────────────────── */
    if ($action === 'login') {
        if (sky_admin_is_locked()) {
            sky_admin_flash('error', sky_partner_msg('admin_locked_notice', 'Çox sayda uğursuz cəhd. {minutes} dəqiqə sonra yenidən cəhd edin.', ['minutes' => (int) ceil(sky_admin_lock_seconds_left() / 60)]));
            sky_admin_redirect();
        }

        $user = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        $userOk = hash_equals(strtolower(SKY_ADMIN_USER), strtolower($user));
        if ($userOk && sky_admin_verify_password($pass)) {
            sky_admin_login_session();
            sky_admin_clear_failures();
            sky_admin_flash('success', sky_partner_msg('admin_flash_login_ok', 'Xoş gəldiniz! Admin panelinə daxil oldunuz.'));
            sky_admin_redirect();
        }

        usleep(400000);
        sky_admin_register_failure();
        sky_admin_flash('error', sky_partner_msg('admin_flash_login_bad', 'İstifadəçi adı və ya şifrə yanlışdır.'));
        sky_admin_redirect();
    }

    /* Aşağıdakı əməliyyatlar üçün giriş tələb olunur */
    if (!sky_admin_is_logged_in()) {
        sky_admin_flash('error', sky_partner_msg('admin_flash_session_expired', 'Sessiyanın vaxtı bitdi. Yenidən daxil olun.'));
        sky_admin_redirect();
    }

    sky_admin_touch();

    switch ($action) {
        /* ── Çıxış ────────────────────────────────────────── */
        case 'logout':
            sky_admin_logout();
            sky_admin_flash('success', sky_partner_msg('admin_flash_logout', 'Panel sessiyası bağlandı.'));
            sky_admin_redirect();
            break;

        /* ── Bölmənin publik görünürlüyü ─────────────────── */
        case 'toggle_section':
            $data = sky_partners_load();
            $data['visible'] = ((string) ($_POST['visible'] ?? '0')) === '1';
            if (sky_partners_save($data)) {
                $active = 0;
                foreach ($data['items'] as $item) {
                    if (!empty($item['visible'])) {
                        $active++;
                    }
                }
                if ($data['visible'] && $active === 0) {
                    sky_admin_flash('warning', sky_partner_msg('partner_flash_no_active', 'Bölmə aktiv edildi, lakin hələ aktiv brend yoxdur — saytda heç nə görünməyəcək.'));
                } else {
                    sky_admin_flash('success', $data['visible']
                        ? sky_partner_msg('partner_flash_section_visible', 'Bölmə saytda GÖRÜNÜR edildi.')
                        : sky_partner_msg('partner_flash_section_hidden', 'Bölmə saytda GİZLİDİR.'));
                }
            } else {
                sky_admin_flash('error', sky_partner_msg('admin_flash_save_dir_failed', 'Yadda saxlamaq alınmadı. `data/` qovluğunun yazma icazəsini yoxlayın.'));
            }
            sky_admin_redirect();
            break;

        /* ── Brend əlavə et / redaktə et ─────────────────── */
        case 'save_partner':
            $id          = trim((string) ($_POST['id'] ?? ''));
            $name        = trim((string) ($_POST['name'] ?? ''));
            $urlInput    = (string) ($_POST['url'] ?? '');
            $itemVisible = !empty($_POST['item_visible']);
            $removeLogo  = !empty($_POST['remove_logo']);

            $data = sky_partners_load();
            $index = null;
            foreach ($data['items'] as $i => $item) {
                if ($item['id'] === $id && $id !== '') {
                    $index = $i;
                    break;
                }
            }

            $currentLogo = $index !== null ? (string) $data['items'][$index]['logo'] : '';

            $uploadError = null;
            $newLogo = sky_partners_upload_logo($_FILES['logo'] ?? null, $uploadError);
            if ($uploadError !== null) {
                sky_admin_flash('error', $uploadError);
                sky_admin_redirect($index !== null ? 'index.php?tab=form&edit=' . rawurlencode($id) : 'index.php?tab=form');
            }

            $logo = $currentLogo;

            if ($newLogo !== null) {
                if ($currentLogo !== '') {
                    sky_partners_delete_logo_file($currentLogo);
                }
                $logo = $newLogo;
            } elseif ($removeLogo && $currentLogo !== '') {
                sky_partners_delete_logo_file($currentLogo);
                $logo = '';
            }

            if ($name === '' && $logo === '') {
                sky_admin_flash('error', sky_partner_msg('partner_flash_name_logo', 'Brend adı və ya loqo tələb olunur.'));
                sky_admin_redirect($index !== null ? 'index.php?tab=form&edit=' . rawurlencode($id) : 'index.php?tab=form');
            }

            $url = sky_partners_clean_url($urlInput);
            if ($url === null) {
                sky_admin_flash('error', sky_partner_msg('partner_flash_url', 'Vebsayt ünvanı düzgün deyil. Nümunə: https://brend.az'));
                sky_admin_redirect($index !== null ? 'index.php?tab=form&edit=' . rawurlencode($id) : 'index.php?tab=form');
            }

            if ($index !== null) {
                // Ownership yoxlaması: yalnız sahibi redaktə edə bilər
                if (!sky_admin_owner_matches((string) ($data['items'][$index]['owner'] ?? ''), $currentAdmin)) {
                    sky_admin_flash('error', sky_partner_msg('admin_flash_no_edit_right', 'Bu brendni redaktə etmək hüququnuz yoxdur.'));
                    sky_admin_redirect();
                }
                $data['items'][$index]['name']    = $name;
                $data['items'][$index]['logo']    = $logo;
                $data['items'][$index]['url']     = $url;
                $data['items'][$index]['owner']   = $currentAdmin;
                $data['items'][$index]['visible'] = $itemVisible;
                $message = sky_partner_msg('admin_flash_updated', 'Brend yeniləndi.');
            } else {
                $data['items'][] = [
                    'id'      => sky_partner_new_id(),
                    'name'    => $name,
                    'logo'    => $logo,
                    'url'     => $url,
                    'owner'   => $currentAdmin,
                    'visible' => $itemVisible,
                ];
                $message = sky_partner_msg('admin_flash_added', 'Yeni brend əlavə olundu.');
            }

            $autoOpened = sky_partners_auto_publish($data);

            if (sky_partners_save($data)) {
                sky_admin_flash('success', $message
                    . ($autoOpened
                        ? ' ' . sky_partner_msg('partner_flash_auto_opened', 'Bölmə də avtomatik saytda görünür edildi.')
                        : (empty($data['visible']) ? ' ' . sky_partner_msg('admin_flash_still_hidden_note', 'Qeyd: bölmə hələ gizlidir.') : '')));
            } else {
                sky_admin_flash('error', sky_partner_msg('partner_flash_save_failed', 'Yadda saxlamaq alınmadı (`data/partners.json`).'));
            }
            sky_admin_redirect();
            break;

        /* ── Brend sil ── */
        case 'delete_partner':
            $id   = trim((string) ($_POST['id'] ?? ''));
            $data = sky_partners_load();
            // Ownership yoxlaması
            $itemToDelete = null;
            foreach ($data['items'] as $item) {
                if ($item['id'] === $id && $id !== '') {
                    $itemToDelete = $item;
                    break;
                }
            }
            if ($itemToDelete && !sky_admin_owner_matches((string) ($itemToDelete['owner'] ?? ''), $currentAdmin)) {
                sky_admin_flash('error', sky_partner_msg('admin_flash_no_delete_right', 'Bu brendni silmək hüququnuz yoxdur.'));
                sky_admin_redirect();
            }
            $kept = [];
            $removed = false;

            foreach ($data['items'] as $item) {
                if ($item['id'] === $id && $id !== '') {
                    sky_partners_delete_logo_file((string) $item['logo']);
                    $removed = true;
                    continue;
                }
                $kept[] = $item;
            }

            $data['items'] = $kept;
            sky_partners_save($data);
            sky_admin_flash($removed ? 'success' : 'warning', $removed ? sky_partner_msg('admin_flash_deleted', 'Brend silindi.') : sky_partner_msg('partner_flash_not_found', 'Brend tapılmadı.'));
            sky_admin_redirect();
            break;

case 'delete_user':
            $uid   = (int) ($_POST['uid'] ?? 0);
            // Sadece admin hər hansı istifadəçiyi sile bilər
            if ($uid <= 0) {
                sky_admin_flash('error', sky_partner_msg('admin_flash_not_found', 'İstifadəçi tapılmadı.'));
                sky_admin_redirect();
                break;
            }
            require_once __DIR__ . '/../config/database.php';
            try {
                $db = db();
                $st = $db->prepare('DELETE FROM users WHERE id = :uid');
                $st->bindValue(':uid', $uid, PDO::PARAM_INT);
                $st->execute();
                $rows = $st->rowCount();
                if ($rows > 0) {
                    sky_admin_flash('success', sky_partner_msg('admin_flash_deleted', 'İstifadəçi silindi.'));
                } else {
                    sky_admin_flash('warning', sky_partner_msg('admin_flash_not_found', 'İstifadəçi tapılmadı.'));
                }
            } catch (Throwable $ex) {
                error_log('[admin/users/delete] ' . $ex->getMessage());
                sky_admin_flash('error', __('admin_users_db_error', 'Verilənlər bazasından istifadəçi silinərkən xəta baş verdi.'));
            }
            sky_admin_redirect();
            break;

        /* ── Tək brendin görünürlüyü ─────────────────────── */
        case 'toggle_partner':
            $id   = trim((string) ($_POST['id'] ?? ''));
            $data = sky_partners_load();
            $state = null;
            $itemIndex = null;

            foreach ($data['items'] as $i => $item) {
                if ($item['id'] === $id && $id !== '') {
                    // Ownership yoxlaması
                    if (!sky_admin_owner_matches((string) ($item['owner'] ?? ''), $currentAdmin)) {
                        sky_admin_flash('error', sky_partner_msg('admin_flash_no_toggle_right', 'Bu brendin görünürlüyünü dəyişmək hüququnuz yoxdur.'));
                        sky_admin_redirect();
                    }
                    $itemIndex = $i;
                    break;
                }
            }

            if ($itemIndex === null) {
                sky_admin_flash('warning', sky_partner_msg('partner_flash_not_found', 'Brend tapılmadı.'));
            } else {
                $state = !empty($data['items'][$itemIndex]['visible']) ? false : true;
                $data['items'][$itemIndex]['visible'] = $state;
                $autoOpened = $state ? sky_partners_auto_publish($data) : false;
                sky_partners_save($data);
                sky_admin_flash('success', $state ? sky_partner_msg('admin_flash_shown', 'Brend saytda göstərilir.') : sky_partner_msg('admin_flash_hidden', 'Brend gizlədildi.'));
                if ($autoOpened) {
                    sky_admin_flash('success', sky_partner_msg('partner_flash_auto_opened', 'Bölmə də avtomatik saytda görünür edildi.'));
                }
            }
            sky_admin_redirect();
            break;

        /* ── Sıralama (yuxarı / aşağı) ───────────────────── */
        case 'move_partner':
            $id  = trim((string) ($_POST['id'] ?? ''));
            $dir = ((string) ($_POST['dir'] ?? 'up')) === 'down' ? 1 : -1;
            $data = sky_partners_load();
            $pos = null;
            $itemOwner = '';

            foreach ($data['items'] as $i => $item) {
                if ($item['id'] === $id && $id !== '') {
                    $pos = $i;
                    $itemOwner = $item['owner'] ?? '';
                    break;
                }
            }

            // Ownership yoxlaması
            if ($pos !== null && !sky_admin_owner_matches($itemOwner, $currentAdmin)) {
                sky_admin_flash('error', sky_partner_msg('admin_flash_no_move_right', 'Bu brendin sırasını dəyişmək hüququnuz yoxdur.'));
                sky_admin_redirect();
            }

            $target = $pos === null ? null : $pos + $dir;
            if ($pos !== null && $target !== null && isset($data['items'][$target])
                && $target >= 0 && $target < count($data['items'])) {
                $tmp = $data['items'][$pos];
                $data['items'][$pos] = $data['items'][$target];
                $data['items'][$target] = $tmp;
                sky_partners_save($data);
                sky_admin_flash('success', sky_partner_msg('admin_flash_order_changed', 'Sıra dəyişdirildi.'));
            } else {
                sky_admin_flash('warning', sky_partner_msg('admin_flash_order_failed', 'Sıra dəyişdirilə bilmədi.'));
            }
            sky_admin_redirect();
            break;

        /* ── Şifrə dəyişmə ───────────────────────────────── */
        case 'change_password':
            $current = (string) ($_POST['current_password'] ?? '');
            $new     = (string) ($_POST['new_password'] ?? '');
            $repeat  = (string) ($_POST['repeat_password'] ?? '');

            if (!sky_admin_verify_password($current)) {
                sky_admin_flash('error', sky_partner_msg('admin_flash_bad_current_pw', 'Cari şifrə yanlışdır.'));
            } elseif (mb_strlen($new, 'UTF-8') < 8) {
                sky_admin_flash('error', sky_partner_msg('admin_flash_new_pw_short', 'Yeni şifrə ən azı 8 simvol olmalıdır.'));
            } elseif ($new !== $repeat) {
                sky_admin_flash('error', sky_partner_msg('admin_flash_pw_mismatch', 'Yeni şifrə təkrarı uyğun deyil.'));
            } elseif (sky_admin_set_password($new)) {
                sky_admin_flash('success', sky_partner_msg('admin_flash_pw_changed', 'Şifrə dəyişdirildi.'));
            } else {
                sky_admin_flash('error', sky_partner_msg('admin_flash_pw_save_failed', 'Şifrə saxlanıla bilmədi (`data/admin_auth.json`).'));
            }
            sky_admin_redirect();
            break;

        /* ── Toplu əməliyyatlar ──────────────────────────── */
        case 'bulk_partners':
            $mode = (string) ($_POST['mode'] ?? '');
            $ids  = array_map('strval', (array) ($_POST['ids'] ?? []));
            $ids  = array_values(array_filter($ids, static function ($v) {
                return $v !== '';
            }));

            if (!$ids || !in_array($mode, ['show', 'hide', 'delete'], true)) {
                sky_admin_flash('warning', sky_partner_msg('admin_flash_bulk_none', 'Heç bir brend seçilmədi.'));
                sky_admin_redirect();
            }

            $data = sky_partners_load();
            $done = 0;
            $kept = [];
            foreach ($data['items'] as $item) {
                $itemId = (string) $item['id'];
                if (!in_array($itemId, $ids, true)) {
                    $kept[] = $item;
                    continue;
                }
                // Ownership yoxlaması — başqasının brendinə toxunmaq olmaz
                if (!sky_admin_owner_matches((string) ($item['owner'] ?? ''), $currentAdmin)) {
                    $kept[] = $item;
                    continue;
                }
                if ($mode === 'delete') {
                    sky_partners_delete_logo_file((string) $item['logo']);
                    $done++;
                    continue;
                }
                $item['visible'] = ($mode === 'show');
                $kept[] = $item;
                $done++;
            }

            $data['items'] = $kept;
            if ($mode === 'show') {
                sky_partners_auto_publish($data);
            }
            sky_partners_save($data);

            $bulkMsg = $done
                ? ($mode === 'delete'
                    ? sky_partner_msg('admin_flash_bulk_deleted', '{count} brend silindi.', ['count' => (int) $done])
                    : ($mode === 'show'
                        ? sky_partner_msg('admin_flash_bulk_shown', '{count} brend saytda göstərilir.', ['count' => (int) $done])
                        : sky_partner_msg('admin_flash_bulk_hidden', '{count} brend gizlədildi.', ['count' => (int) $done])))
                : sky_partner_msg('admin_flash_bulk_skipped', 'Uyğun brend tapılmadı.');
            sky_admin_flash($done ? 'success' : 'warning', $bulkMsg);
            sky_admin_redirect();
            break;

        /* ── Ən üstə köçür ───────────────────────────────── */
        case 'move_top':
            $id   = trim((string) ($_POST['id'] ?? ''));
            $data = sky_partners_load();
            $pos  = null;
            foreach ($data['items'] as $i => $item) {
                if ($item['id'] === $id && $id !== '') {
                    if (!sky_admin_owner_matches((string) ($item['owner'] ?? ''), $currentAdmin)) {
                        sky_admin_flash('error', sky_partner_msg('admin_flash_no_move_right', 'Bu brendin sırasını dəyişmək hüququnuz yoxdur.'));
                        sky_admin_redirect();
                    }
                    $pos = $i;
                    break;
                }
            }
            if ($pos === null) {
                sky_admin_flash('warning', sky_partner_msg('partner_flash_not_found', 'Brend tapılmadı.'));
            } elseif ($pos === 0) {
                sky_admin_flash('warning', sky_partner_msg('admin_flash_already_top', 'Brend artıq ən üstdədir.'));
            } else {
                $item = $data['items'][$pos];
                array_splice($data['items'], $pos, 1);
                array_unshift($data['items'], $item);
                sky_partners_save($data);
                sky_admin_flash('success', sky_partner_msg('admin_flash_moved_top', 'Brend ən üstə köçürüldü.'));
            }
            sky_admin_redirect();
            break;

        /* ── Dublikat yarat ──────────────────────────────── */
        case 'duplicate_partner':
            $id   = trim((string) ($_POST['id'] ?? ''));
            $data = sky_partners_load();
            $found = null;
            foreach ($data['items'] as $item) {
                if ($item['id'] === $id && $id !== '') {
                    $found = $item;
                    break;
                }
            }
            if ($found === null) {
                sky_admin_flash('warning', sky_partner_msg('partner_flash_not_found', 'Brend tapılmadı.'));
            } elseif (!sky_admin_owner_matches((string) ($found['owner'] ?? ''), $currentAdmin)) {
                sky_admin_flash('error', sky_partner_msg('admin_flash_no_edit_right', 'Bu brendni redaktə etmək hüququnuz yoxdur.'));
            } elseif (count($data['items']) >= 60) {
                sky_admin_flash('error', sky_partner_msg('partner_flash_max', 'Maksimum 60 brendə çatdınız. Yeni əlavə etmək üçün birini silin.'));
            } else {
                $copy = $found;
                $copy['id'] = sky_partner_new_id();
                $copy['name'] = trim((string) $found['name']) !== ''
                    ? (string) $found['name'] . ' (kopya)'
                    : (string) $found['name'];
                $copy['visible'] = false;
                $copy['owner'] = $currentAdmin;
                $data['items'][] = $copy;
                sky_partners_save($data);
                sky_admin_flash('success', sky_partner_msg('admin_flash_duplicated', 'Brendin kopyası yaradıldı (gizli).'));
            }
            sky_admin_redirect();
            break;

        /* ── Poçt qutusu: göndərmə ───────────────────────── */
        case 'mail_send':
            $to      = trim((string) ($_POST['to'] ?? ''));
            $subject = trim((string) ($_POST['subject'] ?? ''));
            $body    = trim((string) ($_POST['message'] ?? ''));
            if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
                sky_admin_flash('error', __('admin_mail_err_to', 'Alıcının e-poçt ünvanı düzgün deyil.'));
                sky_admin_redirect('index.php?tab=mailbox&compose=new');
            }
            if ($subject === '' || $body === '') {
                sky_admin_flash('error', __('admin_mail_err_fields', 'Mövzu və mətn boş ola bilməz.'));
                sky_admin_redirect('index.php?tab=mailbox&compose=new');
            }
            $mailErr = null;
            if (sky_imap_send_mail($to, $subject, $body, $mailErr)) {
                sky_admin_flash('success', __('admin_mail_sent', 'Məktub göndərildi.'));
                $_SESSION['sky_admin_mail_unseen'] = ['t' => 0, 'n' => 0];
                sky_admin_redirect('index.php?tab=mailbox&folder=sent');
            }
            sky_admin_flash('error', (string) $mailErr);
            sky_admin_redirect('index.php?tab=mailbox&compose=new');
            break;

        /* ── Poçt qutusu: arxiv / zibil / sil / oxundu ───── */
        case 'mail_archive':
        case 'mail_trash':
        case 'mail_delete':
        case 'mail_unread':
        case 'mail_seen':
            $uid       = (int) ($_POST['uid'] ?? 0);
            $folderKey = (string) ($_POST['folder'] ?? 'inbox');
            $mailFoldersCfg = sky_imap_config()['folders'];
            if (!isset($mailFoldersCfg[$folderKey])) {
                $folderKey = 'inbox';
            }
            $folderName = $mailFoldersCfg[$folderKey];
            if ($uid <= 0) {
                sky_admin_flash('warning', __('admin_mail_no_message', 'Mesaj seçilmədi.'));
                sky_admin_redirect('index.php?tab=mailbox&folder=' . rawurlencode($folderKey));
            }
            $imapErr = null;
            $st = sky_imap_open($imapErr);
            if (!$st) {
                sky_admin_flash('error', (string) $imapErr);
                sky_admin_redirect('index.php?tab=mailbox&folder=' . rawurlencode($folderKey));
            }
            $err2 = null;
            $ok = false;
            $okMsg = '';
            $errMsg = '';
            if ($action === 'mail_archive') {
                $ok = sky_imap_move($st, $folderName, $uid, $mailFoldersCfg['archive'], $err2);
                $okMsg = __('admin_mail_archived', 'Məktub arxivə köçürüldü.');
                $errMsg = __('admin_mail_err_archive', 'Arxivə köçürmək alınmadı.');
            } elseif ($action === 'mail_trash') {
                $ok = sky_imap_move($st, $folderName, $uid, $mailFoldersCfg['trash'], $err2);
                $okMsg = __('admin_mail_trashed', 'Məktub zibil qutusuna atıldı.');
                $errMsg = __('admin_mail_err_trash', 'Zibil qutusuna atmaq alınmadı.');
            } elseif ($action === 'mail_delete') {
                $ok = sky_imap_delete($st, $folderName, $uid, $err2);
                $okMsg = __('admin_mail_deleted', 'Məktub həmişəlik silindi.');
                $errMsg = __('admin_mail_err_delete', 'Məktubu silmək alınmadı.');
            } elseif ($action === 'mail_unread') {
                $ok = sky_imap_flag($st, $folderName, $uid, false, $err2);
                $okMsg = __('admin_mail_marked_unread', 'Məktub oxunmadı kimi işarələndi.');
                $errMsg = __('admin_mail_err_flag', 'İşarələmək alınmadı.');
            } else {
                $ok = sky_imap_flag($st, $folderName, $uid, true, $err2);
                $okMsg = __('admin_mail_marked_seen', 'Məktub oxundu kimi işarələndi.');
                $errMsg = __('admin_mail_err_flag', 'İşarələmək alınmadı.');
            }
            sky_imap_close($st);
            $_SESSION['sky_admin_mail_unseen'] = ['t' => 0, 'n' => 0];
            if ($ok) {
                sky_admin_flash('success', $okMsg);
            } else {
                sky_admin_flash('error', $errMsg . ($err2 ? ' (' . $err2 . ')' : ''));
            }
            sky_admin_redirect('index.php?tab=mailbox&folder=' . rawurlencode($folderKey));
            break;

        /* ── Şikayət və Təkliflər (iki tərəfli yazışma) ─────── */
        case 'feedback_reply':
            $threadId = (int) ($_POST['thread'] ?? 0);
            $adminId  = (int) ($_SESSION['user']['id'] ?? 0);
            $res = sky_feedback_admin_reply($threadId, $adminId, (string) ($_POST['body'] ?? ''));
            if (!empty($res['ok'])) {
                sky_admin_flash('success', __('admin_fb_replied', 'Cavab göndərildi.'));
            } else {
                $errKey = (string) ($res['error'] ?? 'fb_err_db');
                sky_admin_flash('error', __($errKey, __('fb_err_db', 'Xəta baş verdi. Yenidən cəhd edin.')));
            }
            sky_admin_redirect($threadId > 0 ? 'index.php?tab=feedback&thread=' . $threadId : 'index.php?tab=feedback');
            break;

        case 'feedback_status':
            $threadId = (int) ($_POST['thread'] ?? 0);
            $status   = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['open', 'closed'], true)) {
                sky_admin_flash('error', __('fb_err_db', 'Xəta baş verdi. Yenidən cəhd edin.'));
                sky_admin_redirect('index.php?tab=feedback');
            }
            $res = sky_feedback_admin_set_status($threadId, $status);
            if (!empty($res['ok'])) {
                sky_admin_flash('success', __('admin_fb_status_updated', 'Status yeniləndi.'));
            } else {
                sky_admin_flash('error', __('admin_fb_thread_missing', 'Müraciət tapılmadı.'));
            }
            sky_admin_redirect($threadId > 0 ? 'index.php?tab=feedback&thread=' . $threadId : 'index.php?tab=feedback');
            break;

        case 'feedback_unread':
            $threadId = (int) ($_POST['thread'] ?? 0);
            $res = sky_feedback_admin_mark_unread($threadId);
            if (!empty($res['ok'])) {
                sky_admin_flash('success', __('admin_fb_marked_unread', 'Oxunmamış kimi işarələndi.'));
            } else {
                sky_admin_flash('error', __('admin_fb_thread_missing', 'Müraciət tapılmadı.'));
            }
            sky_admin_redirect($threadId > 0 ? 'index.php?tab=feedback&thread=' . $threadId : 'index.php?tab=feedback');
            break;

        case 'feedback_delete':
            $threadId = (int) ($_POST['thread'] ?? 0);
            $res = sky_feedback_admin_delete($threadId);
            if (!empty($res['ok'])) {
                sky_admin_flash('success', __('admin_fb_deleted', 'Müraciət silindi.'));
            } else {
                sky_admin_flash('error', __('admin_fb_thread_missing', 'Müraciət tapılmadı.'));
            }
            sky_admin_redirect('index.php?tab=feedback');
            break;

        default:
            sky_admin_flash('error', sky_partner_msg('partner_flash_unknown', 'Naməlum əməliyyat.'));
            sky_admin_redirect();
    }
}

/* ───────────────────────── Vəziyyət ───────────────────────── */

$flash    = sky_admin_take_flash();
$loggedIn = sky_admin_is_logged_in();

/* ── JSON ixrac (yalnız öz brendləri) ───────────────── */
if ($loggedIn && ((string) ($_GET['export'] ?? '')) === 'json') {
    $allStore = sky_partners_load();
    $myItems  = array_values(array_filter($allStore['items'], static function ($it) use ($currentAdmin) {
        return sky_admin_owner_matches((string) ($it['owner'] ?? ''), $currentAdmin);
    }));
    $payload  = [
        'exported_at'     => date('c'),
        'site'            => SITE_NAME,
        'section_visible' => !empty($allStore['visible']),
        'items'           => $myItems,
    ];
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="skyweb-brendler-' . date('Y-m-d') . '.json"');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ── AJAX: bütün istifadəçilərin adları (yalnız admin sessiyası) ── */
if (((string) ($_GET['ajax'] ?? '')) === 'users') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    if (!$loggedIn) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'unauthorized']);
        exit;
    }
    try {
        require_once __DIR__ . '/../config/database.php';
        $ajaxDb = db();
        try {
            $ajaxStmt  = $ajaxDb->query('SELECT fullname, email, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 1000');
            $ajaxUsers = $ajaxStmt->fetchAll() ?: [];
        } catch (Throwable $e1) {
            error_log('[admin/users/ajax-full] ' . $e1->getMessage());
            $ajaxStmt  = $ajaxDb->query('SELECT fullname, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 1000');
            $ajaxUsers = $ajaxStmt->fetchAll() ?: [];
        }
        $ajaxTotal = (int) $ajaxDb->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $ajaxOut   = [];
        foreach ($ajaxUsers as $ajaxRow) {
            $ajaxName = trim((string) ($ajaxRow['fullname'] ?? ''));
            $ajaxOut[] = [
                'name'  => $ajaxName !== '' ? $ajaxName : __('admin_users_no_name', 'Adsız istifadəçi'),
                'email' => trim((string) ($ajaxRow['email'] ?? '')),
                'date'  => (string) ($ajaxRow['created_at'] ?? ''),
            ];
        }
        echo json_encode(['ok' => true, 'total' => $ajaxTotal, 'users' => $ajaxOut], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } catch (Throwable $ex) {
        error_log('[admin/users/ajax] ' . $ex->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => __('admin_users_db_error', 'Verilənlər bazasından istifadəçi məlumatlarını oxumaq alınmadı.')], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$activeTab = sky_admin_current_tab();

if ($loggedIn) {
    sky_admin_touch();
}

$store        = $loggedIn ? sky_partners_load() : sky_partners_defaults();
$currentAdmin = $_SESSION['user']['fullname'] ?? SKY_ADMIN_USER;
$allItems     = $store['items'];
// Admin yalnız özünə aid brendləri görə / idarə edə bilər (owner filtresi)
$items = array_values(array_filter($allItems, function ($item) use ($currentAdmin) {
    return sky_admin_owner_matches((string) ($item['owner'] ?? ''), $currentAdmin);
}));
$sectionOn    = !empty($store['visible']);
$activeCount  = 0;
foreach ($items as $item) {
    if (!empty($item['visible'])) {
        $activeCount++;
    }
}
$publicCount  = $sectionOn ? $activeCount : 0;
$editItem     = null;
if ($editId !== '') {
    foreach ($items as $item) {
        if ($item['id'] === $editId) {
            $editItem = $item;
            break;
        }
    }
}
$updatedAt = $store['updated_at'];

/* ── Poçt qutusu (info@skyweb.az, IMAP) vəziyyəti ────── */
$mailCfg    = sky_imap_config();
$mailUnseen = 0;
$mailbox    = [
    'enabled'    => $mailCfg['enabled'],
    'error'      => null,
    'folderKey'  => 'inbox',
    'folderName' => $mailCfg['folders']['inbox'],
    'items'      => [],
    'total'      => 0,
    'page'       => 1,
    'perPage'    => 20,
    'message'    => null,
    'compose'    => null,
];

if ($loggedIn && $mailCfg['enabled']) {
    $unseenCache = $_SESSION['sky_admin_mail_unseen'] ?? null;
    if (is_array($unseenCache) && ($unseenCache['t'] ?? 0) > time() - 30) {
        $mailUnseen = (int) ($unseenCache['n'] ?? 0);
    } else {
        $unseenErr = null;
        $st = sky_imap_open($unseenErr);
        if ($st) {
            $n = sky_imap_unseen($st, $mailCfg['folders']['inbox']);
            sky_imap_close($st);
            if ($n !== null) {
                $mailUnseen = $n;
                $_SESSION['sky_admin_mail_unseen'] = ['t' => time(), 'n' => $n];
            }
        }
    }
}

/* ── İstifadəçi bazası (users cədvəli; yalnız "users" tabı açıq olduqda) ── */
$users = [
    'available' => false,
    'error'     => '',
    'total'     => 0,
    'today'     => 0,
    'week'      => 0,
    'month'     => 0,
    'list'      => [],
    'filtered'  => 0,
    'page'      => 1,
    'perPage'   => 25,
    'pages'     => 1,
    'q'         => '',
    'from'      => '',
    'to'        => '',
];

if ($loggedIn && $activeTab === 'users') {
    $users['q'] = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');

    $validDate = static function (string $value): bool {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $value));
        return checkdate($m, $d, $y);
    };
    $fromRaw       = trim((string) ($_GET['from'] ?? ''));
    $toRaw         = trim((string) ($_GET['to'] ?? ''));
    $users['from'] = $validDate($fromRaw) ? $fromRaw : '';
    $users['to']   = $validDate($toRaw) ? $toRaw : '';
    $users['page'] = max(1, (int) ($_GET['p'] ?? 1));

    require_once __DIR__ . '/../config/database.php';

    try {
        $db = db();

        // Baza saatı ilə hesablanır — MySQL (lokal) və SQLite (UTC) üçün eyni nəticə.
        $dbNow      = (string) $db->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
        $todayStart = ($dbNow !== '' ? substr($dbNow, 0, 10) : date('Y-m-d')) . ' 00:00:00';
        $weekStart  = date('Y-m-d 00:00:00', strtotime($todayStart . ' -6 days'));
        $monthStart = date('Y-m-d 00:00:00', strtotime($todayStart . ' -29 days'));

        $stat = $db->prepare(
            'SELECT COUNT(*) AS total,'
            . ' SUM(CASE WHEN created_at >= :today THEN 1 ELSE 0 END) AS today,'
            . ' SUM(CASE WHEN created_at >= :week THEN 1 ELSE 0 END) AS week,'
            . ' SUM(CASE WHEN created_at >= :month THEN 1 ELSE 0 END) AS month'
            . ' FROM users'
        );
        $stat->execute([':today' => $todayStart, ':week' => $weekStart, ':month' => $monthStart]);
        $statRow = $stat->fetch() ?: [];

        $users['total'] = (int) ($statRow['total'] ?? 0);
        $users['today'] = (int) ($statRow['today'] ?? 0);
        $users['week']  = (int) ($statRow['week'] ?? 0);
        $users['month'] = (int) ($statRow['month'] ?? 0);

        $where  = [];
        $params = [];
        if ($users['q'] !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $users['q']) . '%';
            $where[] = "(fullname LIKE :q1 ESCAPE '!' OR email LIKE :q2 ESCAPE '!' OR phone LIKE :q3 ESCAPE '!')";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if ($users['from'] !== '') {
            $where[] = 'created_at >= :from';
            $params[':from'] = $users['from'] . ' 00:00:00';
        }
        if ($users['to'] !== '') {
            $where[]         = 'created_at < :to';
            $params[':to']   = date('Y-m-d 00:00:00', strtotime($users['to'] . ' +1 day'));
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $db->prepare('SELECT COUNT(*) FROM users' . $whereSql);
        $countStmt->execute($params);

        $users['filtered'] = (int) $countStmt->fetchColumn();
        $users['pages']    = max(1, (int) ceil($users['filtered'] / $users['perPage']));
        $users['page']     = min($users['page'], $users['pages']);

        $listSqlTail = ' FROM users' . $whereSql
            . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset';
        $runUserList = static function (string $columns) use ($db, $listSqlTail, $params, $users): array {
            $stmt = $db->prepare('SELECT ' . $columns . $listSqlTail);
            foreach ($params as $paramKey => $paramValue) {
                $stmt->bindValue($paramKey, $paramValue, PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', (int) $users['perPage'], PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int) (($users['page'] - 1) * $users['perPage']), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        };

        try {
            $users['list'] = $runUserList('id, fullname, email, phone, role, is_verified, is_active, created_at');
        } catch (Throwable $colEx) {
            // Köhnə bazada bəzi əlavə sütunlar olmaya bilər — adları yenə də göstər.
            error_log('[admin/users/list-full] ' . $colEx->getMessage());
            try {
                $users['list'] = $runUserList('id, fullname, email, created_at');
            } catch (Throwable $colEx2) {
                error_log('[admin/users/list-min] ' . $colEx2->getMessage());
                $users['list'] = $runUserList('id, fullname, created_at');
            }
        }
        $users['available'] = true;
    } catch (Throwable $ex) {
        error_log('[admin/users] ' . $ex->getMessage());
        $users['error'] = __('admin_users_db_error', 'Verilənlər bazasından istifadəçi məlumatlarını oxumaq alınmadı.');
    }
}

/* ── Şikayət və Təkliflər (yalnız admin tabı açıq olduqda yüklənir) ── */
$fbUnread = 0;
$fbFilter = 'all';
$fbQ      = '';
$fbList   = [];
$fbViewId = 0;
$fbView   = null;
$fbMissing = false;

if ($loggedIn) {
    try {
        $fbUnread = sky_feedback_admin_unread_total();
    } catch (Throwable $fbEx) {
        error_log('[admin/feedback/unread] ' . $fbEx->getMessage());
        $fbUnread = 0;
    }
}

if ($loggedIn && $activeTab === 'feedback') {
    $fbRawFilter = $_GET['f'] ?? 'all';
    $fbRawFilter = is_scalar($fbRawFilter) ? strtolower(trim((string) $fbRawFilter)) : 'all';
    if (!in_array($fbRawFilter, ['all', 'unread', 'open', 'answered', 'closed'], true)) {
        $fbRawFilter = 'all';
    }
    $fbFilter = $fbRawFilter;

    $fbRawQ = $_GET['q'] ?? '';
    $fbRawQ = is_scalar($fbRawQ) ? trim((string) $fbRawQ) : '';
    $fbQ    = mb_substr($fbRawQ, 0, 100, 'UTF-8');

    $fbList   = sky_feedback_admin_list($fbFilter, $fbQ);

    $fbRawThread = $_GET['thread'] ?? 0;
    $fbViewId = is_scalar($fbRawThread) ? max(0, (int) $fbRawThread) : 0;
    if ($fbViewId > 0) {
        $fbView = sky_feedback_admin_thread($fbViewId, true);
        if ($fbView === null) {
            $fbMissing = true;
        }
    }
    // Oxundu işarələndikdən sonra sidebar sayğacını yenilə
    $fbUnread = sky_feedback_admin_unread_total();
}

if ($loggedIn && $activeTab === 'mailbox') {
    $folderKey = (string) ($_GET['folder'] ?? 'inbox');
    if (!isset($mailCfg['folders'][$folderKey]) || $folderKey === 'drafts' || $folderKey === 'junk') {
        $folderKey = 'inbox';
    }
    $mailbox['folderKey']  = $folderKey;
    $mailbox['folderName'] = $mailCfg['folders'][$folderKey];
    $mailbox['page']       = max(1, (int) ($_GET['page'] ?? 1));
    $uid     = (int) ($_GET['uid'] ?? 0);
    $compose = (string) ($_GET['compose'] ?? '');

    if (!$mailCfg['enabled']) {
        $mailbox['error'] = __('admin_mail_not_configured', 'IMAP konfiqurasiya olunmayıb (config/secrets.php).');
    } else {
        $imapErr = null;
        $st = sky_imap_open($imapErr);
        if (!$st) {
            $mailbox['error'] = $imapErr;
        } else {
            try {
                if ($uid > 0) {
                    $msg = sky_imap_fetch_message($st, $mailbox['folderName'], $uid, true, $imapErr);
                    if ($msg) {
                        $mailbox['message'] = $msg;
                        if (empty($msg['was_seen']) && $mailUnseen > 0) {
                            $mailUnseen--;
                        }
                        $_SESSION['sky_admin_mail_unseen'] = ['t' => time(), 'n' => max(0, $mailUnseen)];
                    } else {
                        $mailbox['error'] = $imapErr ?: __('admin_mail_not_found', 'Məktub tapılmadı.');
                    }
                } elseif ($compose !== '') {
                    $reply = ['to' => '', 'subject' => '', 'body' => ''];
                    if ($compose === 'reply') {
                        $replyUid = (int) ($_GET['reply_uid'] ?? 0);
                        if ($replyUid > 0) {
                            $orig = sky_imap_fetch_message($st, $mailbox['folderName'], $replyUid, false, $imapErr);
                            if ($orig) {
                                $reply['to'] = (string) ($orig['from_email'] ?? '');
                                $subj = (string) ($orig['subject'] ?? '');
                                $reply['subject'] = preg_match('/^re:/i', $subj) ? $subj : ('Re: ' . $subj);
                                $reply['body'] = "\n\n--- " . __('admin_mail_original_message', 'Orijinal məktub') . " ---\n"
                                    . ($orig['from'] ?? '') . "\n" . ($orig['date'] ?? '') . "\n\n" . ($orig['text'] ?? '');
                            }
                        }
                    }
                    $mailbox['compose'] = $reply;
                } else {
                    $allUids = sky_imap_uids($st, $mailbox['folderName'], $imapErr);
                    if ($imapErr) {
                        $mailbox['error'] = $imapErr;
                    }
                    $mailbox['total'] = count($allUids);
                    $desc  = array_reverse($allUids);
                    $slice = array_slice($desc, ($mailbox['page'] - 1) * $mailbox['perPage'], $mailbox['perPage']);
                    foreach ($slice as $u) {
                        $sum = sky_imap_fetch_summary($st, $u, $imapErr);
                        if ($sum) {
                            $mailbox['items'][] = $sum;
                        }
                    }
                }
            } catch (Throwable $e) {
                $mailbox['error'] = $e->getMessage();
            }
            sky_imap_close($st);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= e(__('admin_page_title', 'Admin Panel')) ?> — <?= e(SITE_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<?= render_i18n_script() ?>
<script defer src="../assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='6 10 62 76'%3E%3Cdefs%3E%3ClinearGradient id='skySGradFav' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%2338bdf8'/%3E%3Cstop offset='100%25' stop-color='%230284c7'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z' fill='url(%23skySGradFav)'/%3E%3C/svg%3E">
<style>
  :root{
    --bg:#070b16;
    --bg-2:#0b1121;
    --panel:rgba(19,26,47,.72);
    --panel-solid:#111830;
    --line:rgba(148,163,184,.14);
    --line-2:rgba(148,163,184,.26);
    --text:#eef2ff;
    --muted:#8e9ab4;
    --cyan:#22d3ee;
    --neon-cyan:#22d3ee;
    --violet:#8b5cf6;
    --green:#10b981;
    --amber:#f59e0b;
    --red:#ef4444;
    --r-lg:22px;
    --r-md:14px;
    --r-sm:10px;
    --font:'Outfit',system-ui,-apple-system,sans-serif;
    --mono:'JetBrains Mono',ui-monospace,monospace;
    --shadow:0 18px 50px -20px rgba(0,0,0,.8);
  }
  *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
  html,body{min-height:100%}
  body{
    font-family:var(--font);color:var(--text);line-height:1.55;
    background:
      radial-gradient(1100px 600px at 8% -10%,rgba(34,211,238,.13),transparent 62%),
      radial-gradient(900px 620px at 100% 0%,rgba(139,92,246,.16),transparent 60%),
      radial-gradient(800px 500px at 50% 120%,rgba(34,211,238,.07),transparent 65%),
      linear-gradient(160deg,var(--bg) 0%,var(--bg-2) 55%,#131c33 100%);
    background-attachment:fixed;
    -webkit-font-smoothing:antialiased;
  }
  a{color:var(--cyan);text-decoration:none}
  a:hover{color:#67e8f9}
  img{max-width:100%;display:block}
  button{font:inherit}
  ::selection{background:rgba(34,211,238,.3)}

  /* ═════════ Login ═════════ */
  .login-body{display:grid;place-items:center;min-height:100vh;padding:2rem 1rem}
  .login-card{
    width:100%;max-width:430px;position:relative;
    background:linear-gradient(180deg,rgba(23,31,55,.92),rgba(15,21,39,.96));
    border:1px solid var(--line);border-radius:26px;padding:2.2rem 2rem;
    box-shadow:var(--shadow),0 0 0 1px rgba(255,255,255,.02) inset;
    animation:pop .5s cubic-bezier(.2,.9,.3,1.2) both;
  }
  .login-card::before{
    content:'';position:absolute;inset:-1px;border-radius:26px;padding:1px;pointer-events:none;
    background:linear-gradient(140deg,rgba(34,211,238,.5),transparent 40%,rgba(139,92,246,.45));
    -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
    -webkit-mask-composite:xor;mask-composite:exclude;opacity:.65;
  }
  .login-logo{display:flex;align-items:center;gap:.8rem;margin-bottom:1.6rem}
  .logo-mark{
    height:44px;width:auto;display:flex;align-items:center;justify-content:center;flex:0 0 auto
  }
  .logo-mark .admin-logo-svg{
    height:100%;width:auto;filter:drop-shadow(0 6px 16px rgba(34,211,238,.35));
    transition:transform .25s ease,filter .25s ease
  }
  .logo-mark:hover .admin-logo-svg{transform:scale(1.05);filter:drop-shadow(0 8px 20px rgba(34,211,238,.55))}
  .logo-txt b{display:block;font-size:1.1rem;font-weight:800;letter-spacing:.2px}
  .logo-txt span{display:block;font-size:.68rem;color:var(--muted);text-transform:uppercase;letter-spacing:2px}
  .login-card h1{font-size:1.45rem;font-weight:800;letter-spacing:-.01em}
  .login-card .sub{color:var(--muted);font-size:.86rem;margin:.3rem 0 1.5rem}
  .login-note{margin-top:1.2rem;padding-top:1.1rem;border-top:1px solid var(--line);font-size:.76rem;color:var(--muted);line-height:1.75}

  /* ═════════ App layout ═════════ */
  .app{display:grid;grid-template-columns:264px minmax(0,1fr);min-height:100vh}
  .sidebar{
    position:sticky;top:0;height:100vh;display:flex;flex-direction:column;gap:1rem;
    padding:1.35rem 1rem;border-right:1px solid var(--line);
    background:linear-gradient(180deg,rgba(13,19,36,.94),rgba(9,13,26,.9));
    backdrop-filter:blur(18px);
  }
  .side-brand{display:flex;align-items:center;gap:.7rem;padding:.2rem .35rem 1rem}
  .side-nav{display:flex;flex-direction:column;gap:.3rem}
  .nav-item{
    display:flex;align-items:center;gap:.7rem;width:100%;padding:.62rem .8rem;border-radius:12px;
    border:1px solid transparent;background:transparent;color:var(--muted);font-size:.88rem;font-weight:600;
    cursor:pointer;text-align:left;transition:all .18s ease
  }
  .nav-item svg{width:18px;height:18px;flex:0 0 auto;opacity:.85}
  .nav-item:hover{color:var(--text);background:rgba(255,255,255,.045)}
  .nav-item.is-active{
    color:#eafcff;background:linear-gradient(135deg,rgba(34,211,238,.18),rgba(139,92,246,.16));
    border-color:rgba(34,211,238,.35);box-shadow:0 10px 24px -14px rgba(34,211,238,.9)
  }
  .nav-count{
    margin-left:auto;font-size:.68rem;font-weight:800;padding:.05rem .45rem;border-radius:999px;
    background:rgba(34,211,238,.16);color:#a5f3fc;border:1px solid rgba(34,211,238,.28)
  }
  .side-sep{height:1px;background:var(--line);margin:.35rem 0}
  .side-links{display:flex;flex-direction:column;gap:.15rem}
  .side-link{
    display:flex;align-items:center;gap:.6rem;padding:.5rem .8rem;border-radius:10px;
    color:var(--muted);font-size:.82rem;font-weight:600;border:0;background:transparent;cursor:pointer;text-align:left
  }
  .side-link:hover{color:var(--text);background:rgba(255,255,255,.04)}
  .side-link svg{width:16px;height:16px;opacity:.8}
  .side-foot{margin-top:auto;display:flex;flex-direction:column;gap:.6rem}
  .user-chip{
    display:flex;align-items:center;gap:.55rem;padding:.55rem .7rem;border-radius:12px;
    border:1px solid var(--line);background:rgba(255,255,255,.03)
  }
  .user-avatar{
    width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex:0 0 auto;
    background:linear-gradient(135deg,rgba(34,211,238,.3),rgba(139,92,246,.35));
    color:#d8fbff;font-size:.72rem;font-weight:900;border:1px solid rgba(34,211,238,.3)
  }
  .user-chip b{font-size:.78rem;display:block;line-height:1.2}
  .user-chip span{font-size:.66rem;color:var(--muted)}
  .lang-switch{display:inline-flex;gap:.15rem;border:1px solid var(--line);border-radius:10px;padding:.15rem;background:rgba(0,0,0,.25)}
  .lang-link{padding:.2rem .42rem;border-radius:7px;font-size:.66rem;font-weight:800;color:var(--muted);letter-spacing:.4px}
  .lang-link:hover{color:var(--text);background:rgba(34,211,238,.12)}
  .lang-link.is-active{color:#04202b;background:var(--cyan)}
  /* köhnə class adları (sky_admin_lang_links) */
  .admin-lang-switch{display:inline-flex;gap:.2rem;border:1px solid var(--line);border-radius:10px;padding:.15rem;background:rgba(0,0,0,.25);align-self:flex-start}
  .admin-lang-link{padding:.2rem .42rem;border-radius:7px;font-size:.66rem;font-weight:800;color:var(--muted);letter-spacing:.4px;text-decoration:none}
  .admin-lang-link:hover{color:var(--text);background:rgba(34,211,238,.12)}
  .admin-lang-link.is-active{color:#04202b;background:var(--cyan)}

  .main{padding:1.6rem clamp(1rem,3vw,2.2rem) 3rem;min-width:0}
  .topbar{display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem}
  .topbar h1{font-size:1.5rem;font-weight:800;letter-spacing:-.02em;line-height:1.2}
  .topbar p{font-size:.8rem;color:var(--muted);margin-top:.15rem}
  .topbar-actions{margin-left:auto;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
  .menu-btn{display:none}

  /* ═════════ Buttons ═════════ */
  .btn{
    display:inline-flex;align-items:center;justify-content:center;gap:.42rem;
    padding:.6rem 1rem;border-radius:11px;border:1px solid var(--line-2);
    background:rgba(255,255,255,.04);color:var(--text);font-size:.83rem;font-weight:700;
    cursor:pointer;transition:all .18s ease;white-space:nowrap;text-decoration:none
  }
  .btn svg{width:16px;height:16px}
  .btn:hover{border-color:rgba(34,211,238,.5);background:rgba(34,211,238,.1);transform:translateY(-1px);color:var(--text)}
  .btn-primary{background:linear-gradient(135deg,var(--cyan),var(--violet));color:#04202b;border-color:transparent;box-shadow:0 10px 26px -14px rgba(34,211,238,.95)}
  .btn-primary:hover{color:#04202b;filter:brightness(1.06)}
  .btn-ghost{background:transparent}
  .btn-danger{color:#ffb4b4;border-color:rgba(239,68,68,.4);background:rgba(239,68,68,.1)}
  .btn-danger:hover{background:rgba(239,68,68,.2);border-color:rgba(239,68,68,.65)}
  .btn-sm{padding:.4rem .65rem;font-size:.76rem;border-radius:9px}
  .btn-icon{padding:.45rem;width:34px;height:34px}
  .btn[disabled]{opacity:.4;cursor:not-allowed;transform:none}

  /* ═════════ Cards / stats ═════════ */
  .card{
    background:var(--panel);border:1px solid var(--line);border-radius:var(--r-lg);
    padding:1.35rem;backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);
    margin-bottom:1.2rem;box-shadow:0 24px 60px -40px rgba(0,0,0,.9);
    animation:fadeUp .4s ease both
  }
  .card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.8rem;flex-wrap:wrap;margin-bottom:1rem}
  .card-title{font-size:1rem;font-weight:800}
  .card-sub{font-size:.78rem;color:var(--muted);margin-top:.2rem}
  .stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.9rem;margin-bottom:1.2rem}
  .stat{
    position:relative;overflow:hidden;padding:1.05rem 1.15rem;border-radius:18px;
    border:1px solid var(--line);background:linear-gradient(160deg,rgba(255,255,255,.055),rgba(255,255,255,.015));
    animation:fadeUp .45s ease both
  }
  .stat::after{content:'';position:absolute;width:120px;height:120px;border-radius:50%;right:-40px;top:-50px;background:radial-gradient(circle,rgba(34,211,238,.22),transparent 70%)}
  .stat-ico{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;margin-bottom:.55rem;background:rgba(34,211,238,.12);border:1px solid rgba(34,211,238,.24);color:#a5f3fc}
  .stat-ico svg{width:17px;height:17px}
  .stat-value{font-size:1.65rem;font-weight:900;letter-spacing:-.03em;line-height:1.1}
  .stat-label{font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-top:.2rem;font-weight:700}
  .stat.green .stat-ico{background:rgba(16,185,129,.13);border-color:rgba(16,185,129,.3);color:#8ff0c8}
  .stat.green::after{background:radial-gradient(circle,rgba(16,185,129,.2),transparent 70%)}
  .stat.amber .stat-ico{background:rgba(245,158,11,.13);border-color:rgba(245,158,11,.3);color:#fcd34d}
  .stat.amber::after{background:radial-gradient(circle,rgba(245,158,11,.18),transparent 70%)}
  .stat.violet .stat-ico{background:rgba(139,92,246,.15);border-color:rgba(139,92,246,.3);color:#d8c9ff}
  .stat.violet::after{background:radial-gradient(circle,rgba(139,92,246,.24),transparent 70%)}
  .stat-link{display:block;text-decoration:none;color:inherit;cursor:pointer;transition:border-color .18s ease,transform .18s ease,box-shadow .18s ease}
  .stat-link:hover,.stat-link:focus-visible{border-color:rgba(34,211,238,.55);transform:translateY(-2px);box-shadow:0 14px 32px -20px rgba(34,211,238,.65);outline:none}
  .stat-link-hint{display:inline-block;margin-top:.45rem;font-size:.7rem;font-weight:700;color:#7dd3fc;letter-spacing:.2px}
  .stat-link:hover .stat-link-hint{text-decoration:underline}

  /* ── İstifadəçi siyahısı modalı ── */
  .users-modal-card{max-width:560px;max-height:86vh;display:flex;flex-direction:column;padding:1.25rem}
  .users-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;margin-bottom:.8rem}
  .users-modal-head h3{margin-bottom:.2rem}
  .users-modal-head p{font-size:.76rem;color:var(--muted);margin:0}
  .users-modal-close{background:rgba(255,255,255,.05);border:1px solid var(--line);color:var(--text);width:34px;height:34px;border-radius:10px;cursor:pointer;font-size:1.05rem;line-height:1;flex:0 0 auto}
  .users-modal-close:hover{border-color:rgba(34,211,238,.5);color:#a5f3fc}
  .users-modal-search{margin-bottom:.7rem}
  .users-modal-search input{width:100%;padding:.62rem .8rem;border-radius:11px;border:1px solid var(--line-2);background:rgba(3,7,16,.55);color:var(--text);font:inherit;font-size:.84rem}
  .users-modal-list{overflow-y:auto;display:flex;flex-direction:column;gap:.4rem;min-height:80px;margin-bottom:.9rem;padding-right:.15rem}
  .users-modal-row{display:flex;align-items:center;gap:.6rem;padding:.55rem .65rem;border-radius:11px;border:1px solid var(--line);background:rgba(255,255,255,.025)}
  .users-modal-avatar{width:32px;height:32px;border-radius:9px;display:grid;place-items:center;font-size:.7rem;font-weight:800;background:rgba(34,211,238,.12);border:1px solid rgba(34,211,238,.24);color:#a5f3fc;flex:0 0 auto}
  .users-modal-main{display:flex;flex-direction:column;min-width:0;flex:1 1 auto}
  .users-modal-main b{font-size:.84rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .users-modal-main small{font-size:.72rem;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .users-modal-date{font-size:.7rem;color:var(--muted);white-space:nowrap;flex:0 0 auto}
  .users-modal-empty{padding:1.6rem .8rem;text-align:center;color:var(--muted);font-size:.82rem}
  @media (max-width:560px){
    .users-modal-card{padding:1rem;max-height:90vh}
    .users-modal-date{display:none}
  }

  .quick-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.7rem}
  .quick{
    display:flex;align-items:center;gap:.7rem;padding:.85rem .95rem;border-radius:14px;
    border:1px solid var(--line);background:rgba(255,255,255,.028);color:var(--text);
    font-size:.84rem;font-weight:700;cursor:pointer;transition:all .18s ease;text-align:left
  }
  .quick:hover{border-color:rgba(34,211,238,.42);background:rgba(34,211,238,.08);transform:translateY(-1px)}
  .quick-ico{width:32px;height:32px;border-radius:10px;display:grid;place-items:center;background:rgba(34,211,238,.12);color:#a5f3fc;flex:0 0 auto}
  .quick-ico svg{width:16px;height:16px}

  /* ═════════ Visibility banner ═════════ */
  .vis-banner{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}
  .vis-state{display:flex;align-items:center;gap:.7rem}
  .dot{width:10px;height:10px;border-radius:50%;flex:0 0 auto}
  .dot.on{background:var(--green);box-shadow:0 0 14px rgba(16,185,129,.9)}
  .dot.off{background:var(--red);box-shadow:0 0 14px rgba(239,68,68,.8)}
  .vis-title{font-weight:800;font-size:.95rem}
  .vis-desc{font-size:.76rem;color:var(--muted)}
  .switch{display:inline-flex;align-items:center;gap:.55rem;cursor:pointer;user-select:none;margin-left:auto}
  .switch input{position:absolute;opacity:0;width:0;height:0}
  .switch-track{
    width:46px;height:26px;border-radius:999px;background:rgba(239,68,68,.25);
    border:1px solid rgba(239,68,68,.45);position:relative;transition:all .22s ease
  }
  .switch-track::after{
    content:'';position:absolute;top:2px;left:2px;width:20px;height:20px;border-radius:50%;
    background:#ffd9d9;transition:all .22s cubic-bezier(.3,1.4,.6,1)
  }
  .switch input:checked + .switch-track{background:rgba(16,185,129,.3);border-color:rgba(16,185,129,.6)}
  .switch input:checked + .switch-track::after{left:22px;background:#b9ffe4}
  .switch-label{font-size:.78rem;font-weight:700;color:var(--muted)}

  /* ═════════ Forms ═════════ */
  .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
  .field{display:flex;flex-direction:column;gap:.4rem;min-width:0}
  .field label{font-size:.76rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.7px}
  .input, .field input[type=text], .field input[type=url], .field input[type=password], .field input[type=search]{
    width:100%;padding:.68rem .85rem;border-radius:11px;border:1px solid var(--line-2);
    background:rgba(3,7,16,.55);color:var(--text);font:inherit;font-size:.88rem;min-width:0;transition:all .15s ease
  }
  .field input::placeholder{color:#5f6b85}
  .field input:focus, .input:focus{outline:none;border-color:rgba(34,211,238,.65);box-shadow:0 0 0 3px rgba(34,211,238,.13)}
  .hint{font-size:.73rem;color:var(--muted)}
  .form-actions{display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1.1rem}
  .check{display:inline-flex;align-items:center;gap:.5rem;font-size:.82rem;color:var(--muted);cursor:pointer}
  .field .check, .field .check span{text-transform:none;letter-spacing:0;font-weight:600;font-size:.82rem}
  .dropzone b, .dropzone span{text-transform:none;letter-spacing:0}
  .check input{width:17px;height:17px;accent-color:var(--cyan)}
  .dropzone{
    display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.35rem;
    padding:1.1rem;border-radius:13px;border:1.5px dashed var(--line-2);background:rgba(3,7,16,.35);
    cursor:pointer;text-align:center;transition:all .18s ease;position:relative;overflow:hidden
  }
  .dropzone:hover,.dropzone.is-drag{border-color:rgba(34,211,238,.65);background:rgba(34,211,238,.07)}
  .dropzone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
  .dropzone svg{width:22px;height:22px;color:#a5f3fc}
  .dropzone b{font-size:.82rem}
  .dropzone span{font-size:.72rem;color:var(--muted)}
  .logo-preview{display:flex;align-items:center;gap:.7rem;margin-top:.6rem;flex-wrap:wrap}
  .logo-preview img{height:44px;width:auto;max-width:140px;object-fit:contain;border-radius:9px;background:rgba(255,255,255,.06);padding:4px;border:1px solid var(--line)}
  .strength{height:6px;border-radius:99px;background:rgba(255,255,255,.08);overflow:hidden;margin-top:.4rem}
  .strength i{display:block;height:100%;width:0;border-radius:99px;transition:all .25s ease;background:var(--red)}
  .strength-txt{font-size:.72rem;color:var(--muted);margin-top:.25rem}

  /* ═════════ Brand list ═════════ */
  .toolbar{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;margin-bottom:1rem}
  .search-wrap{position:relative;flex:1 1 220px;min-width:180px}
  .search-wrap svg{position:absolute;left:.75rem;top:50%;transform:translateY(-50%);width:16px;height:16px;color:var(--muted);pointer-events:none}
  .search-input{width:100%;padding:.6rem .8rem .6rem 2.2rem;border-radius:11px;border:1px solid var(--line-2);background:rgba(3,7,16,.55);color:var(--text);font:inherit;font-size:.85rem}
  .search-input:focus{outline:none;border-color:rgba(34,211,238,.6);box-shadow:0 0 0 3px rgba(34,211,238,.12)}
  .chips{display:flex;gap:.35rem;flex-wrap:wrap}
  .chip{
    padding:.42rem .7rem;border-radius:999px;border:1px solid var(--line-2);background:rgba(255,255,255,.03);
    color:var(--muted);font-size:.76rem;font-weight:700;cursor:pointer;transition:all .16s ease;display:inline-flex;align-items:center;gap:.35rem
  }
  .chip b{font-size:.68rem;opacity:.8}
  .chip:hover{color:var(--text);border-color:rgba(34,211,238,.4)}
  .chip.is-active{color:#04202b;background:var(--cyan);border-color:transparent}
  .bulk-bar{
    display:none;align-items:center;gap:.5rem;flex-wrap:wrap;padding:.6rem .8rem;border-radius:12px;
    border:1px solid rgba(34,211,238,.35);background:rgba(34,211,238,.09);margin-bottom:.9rem;font-size:.8rem;font-weight:700
  }
  .bulk-bar.is-on{display:flex}
  .bulk-bar .spacer{margin-left:auto}

  .list{display:flex;flex-direction:column;gap:.55rem}
  .row{
    display:grid;grid-template-columns:auto auto minmax(0,1fr) auto;gap:.85rem;align-items:center;
    padding:.75rem .9rem;border:1px solid var(--line);border-radius:15px;
    background:linear-gradient(90deg,rgba(255,255,255,.032),rgba(255,255,255,.012));
    transition:all .18s ease
  }
  .row:hover{border-color:rgba(34,211,238,.4);background:linear-gradient(90deg,rgba(34,211,238,.075),rgba(255,255,255,.02))}
  .row.is-off{opacity:.62}
  .row.is-selected{border-color:rgba(139,92,246,.6);box-shadow:0 0 0 1px rgba(139,92,246,.35) inset}
  .row-check{width:17px;height:17px;accent-color:var(--violet);cursor:pointer;flex:0 0 auto}
  .thumb{
    width:54px;height:42px;border-radius:11px;display:grid;place-items:center;flex:0 0 auto;
    background:rgba(255,255,255,.06);border:1px solid var(--line);overflow:hidden
  }
  .thumb img{max-width:100%;max-height:100%;object-fit:contain;padding:3px}
  .thumb-initials{font-weight:900;font-size:.86rem;color:var(--cyan)}
  .row-main{min-width:0}
  .row-name{font-weight:800;font-size:.9rem;overflow-wrap:anywhere}
  .row-meta{font-size:.72rem;color:var(--muted);overflow-wrap:anywhere;margin-top:.05rem}
  .row-tags{display:flex;gap:.3rem;flex-wrap:wrap;margin-top:.35rem}
  .badge{
    display:inline-flex;align-items:center;gap:.28rem;font-size:.62rem;font-weight:800;letter-spacing:.5px;
    padding:.1rem .45rem;border-radius:999px;border:1px solid var(--line-2);color:var(--muted);text-transform:uppercase
  }
  .badge.on{border-color:rgba(16,185,129,.45);color:#8ff0c8;background:rgba(16,185,129,.12)}
  .badge.off{border-color:rgba(239,68,68,.4);color:#ffb4b4;background:rgba(239,68,68,.1)}
  .badge.owner{border-color:rgba(139,92,246,.45);color:#d8c9ff;background:rgba(139,92,246,.12);text-transform:none;letter-spacing:0}
  .row-actions{display:flex;gap:.3rem;flex-wrap:wrap;justify-content:flex-end}
  .icon-btn{
    width:32px;height:32px;border-radius:9px;display:grid;place-items:center;cursor:pointer;
    border:1px solid var(--line);background:rgba(255,255,255,.03);color:var(--muted);transition:all .16s ease;padding:0
  }
  .icon-btn svg{width:15px;height:15px}
  .icon-btn:hover{color:var(--text);border-color:rgba(34,211,238,.45);background:rgba(34,211,238,.1)}
  .icon-btn.danger:hover{color:#ffb4b4;border-color:rgba(239,68,68,.55);background:rgba(239,68,68,.14)}
  .icon-btn[disabled]{opacity:.3;cursor:not-allowed}
  .empty{
    border:1.5px dashed var(--line-2);border-radius:16px;padding:2.4rem 1.2rem;text-align:center;color:var(--muted);font-size:.88rem
  }
  .empty b{display:block;color:var(--text);font-size:.95rem;margin-bottom:.25rem}
  .mini-list{display:flex;flex-direction:column;gap:.4rem}
  .mini-row{display:flex;align-items:center;gap:.7rem;padding:.5rem .6rem;border-radius:11px;border:1px solid var(--line);background:rgba(255,255,255,.02)}
  .mini-row .thumb{width:40px;height:32px;border-radius:8px}
  .mini-name{font-size:.82rem;font-weight:700;flex:1 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

/* ── İstifadəçi bazası ── */
.user-filters{display:flex;align-items:flex-end;gap:.6rem;flex-wrap:wrap;margin-bottom:1rem}
.user-filters .field{flex:0 1 170px}
.user-filters .field.user-filter-q{flex:1 1 240px}
.user-filter-actions{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
.user-filters .input[type=date]{padding:.6rem .7rem;font-size:.82rem}
.row.user-row{grid-template-columns:auto minmax(0,1fr) auto;align-items:center}
.user-date{font-size:.72rem;color:var(--muted);white-space:nowrap;text-align:right;line-height:1.35}
.user-date b{display:block;font-size:.83rem;font-weight:800;color:var(--text)}
.user-pager{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;margin-top:1rem}
.user-pager .pinfo{margin-right:auto;font-size:.75rem;color:var(--muted);font-weight:700}
@media (max-width:860px){
  .row.user-row{grid-template-columns:auto minmax(0,1fr);align-items:start}
  .user-date{grid-column:2;text-align:left;white-space:normal;margin-top:.1rem}
}
@media (max-width:560px){
  .user-filters .field{flex:1 1 100%}
}

  /* ═════════ Flash / toast ═════════ */
  .flash-stack{display:flex;flex-direction:column;gap:.5rem;margin-bottom:1rem}
  .flash{
    display:flex;align-items:flex-start;gap:.6rem;padding:.8rem 1rem;border-radius:13px;font-size:.83rem;
    border:1px solid var(--line);background:rgba(255,255,255,.04);
    animation:fadeUp .3s ease both
  }
  .flash.success{border-color:rgba(16,185,129,.45);background:rgba(16,185,129,.12)}
  .flash.warning{border-color:rgba(245,158,11,.45);background:rgba(245,158,11,.12)}
  .flash.error{border-color:rgba(239,68,68,.45);background:rgba(239,68,68,.12)}
  .flash .x{margin-left:auto;background:none;border:0;color:inherit;opacity:.6;cursor:pointer;font-size:1rem;line-height:1;padding:.1rem .2rem}
  .flash .x:hover{opacity:1}

  /* ═════════ Modal ═════════ */
  .modal{position:fixed;inset:0;display:none;place-items:center;padding:1rem;z-index:60}
  .modal.is-open{display:grid}
  .modal-bg{position:absolute;inset:0;background:rgba(3,6,14,.72);backdrop-filter:blur(6px)}
  .modal-card{
    position:relative;width:100%;max-width:400px;border-radius:20px;padding:1.5rem;
    background:linear-gradient(180deg,#161e36,#101627);border:1px solid var(--line-2);box-shadow:var(--shadow);
    animation:pop .25s ease both
  }
  .modal-card h3{font-size:1.05rem;font-weight:800;margin-bottom:.35rem}
  .modal-card p{font-size:.84rem;color:var(--muted);margin-bottom:1.2rem}
  .modal-actions{display:flex;gap:.5rem;justify-content:flex-end}

  /* ═════════ Tabs ═════════ */
  .tab-panel{display:none}
  .tab-panel.is-active{display:block;animation:fadeUp .28s ease both}

  @keyframes fadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
  @keyframes pop{from{opacity:0;transform:scale(.96)}to{opacity:1;transform:scale(1)}}

  @media (max-width:980px){
    .stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  }
  @media (max-width:860px){
    .app{display:block}
    .sidebar{
      position:fixed;inset:0 auto 0 0;width:272px;z-index:50;transform:translateX(-104%);
      transition:transform .26s cubic-bezier(.3,.9,.4,1);box-shadow:0 0 60px rgba(0,0,0,.6)
    }
    .sidebar.is-open{transform:none}
    .menu-btn{display:grid}
    .main{padding-top:1.1rem}
    .topbar h1{font-size:1.25rem}
    .grid-2{grid-template-columns:1fr}
    .row{grid-template-columns:auto auto minmax(0,1fr);align-items:start}
    .row-actions{grid-column:1/-1;justify-content:flex-start;margin-top:.6rem}
  }
  /* ═════════ Mailbox ═════════ */
  .mail-tabs{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem;border-bottom:1px solid var(--line);padding-bottom:.6rem}
  .mail-tab{display:inline-flex;align-items:center;gap:.35rem;padding:.42rem .78rem;border-radius:10px;border:1px solid transparent;color:var(--muted);text-decoration:none;font-size:.8rem;font-weight:700}
  .mail-tab:hover{color:var(--text);background:rgba(255,255,255,.04)}
  .mail-tab.is-active{color:var(--text);border-color:rgba(34,211,238,.45);background:rgba(34,211,238,.1)}
  .mail-unseen{display:inline-flex;min-width:18px;height:18px;padding:0 5px;align-items:center;justify-content:center;border-radius:999px;background:var(--cyan);color:#04121f;font-size:.64rem;font-weight:900}
  .mail-list{display:flex;flex-direction:column;gap:.35rem}
  .mail-item{display:grid;grid-template-columns:10px minmax(120px,190px) minmax(0,1fr) auto;gap:.7rem;align-items:center;padding:.62rem .7rem;border-radius:11px;border:1px solid var(--line);background:rgba(255,255,255,.02);color:var(--text);text-decoration:none;transition:all .15s ease}
  .mail-item:hover{border-color:rgba(34,211,238,.45);background:rgba(34,211,238,.07);color:var(--text)}
  .mail-item.is-unseen{background:rgba(34,211,238,.07);border-color:rgba(34,211,238,.28)}
  .mail-dot{width:8px;height:8px;border-radius:50%;background:transparent}
  .mail-item.is-unseen .mail-dot{background:var(--cyan);box-shadow:0 0 8px var(--cyan)}
  .mail-from{font-weight:800;font-size:.82rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .mail-subj{font-size:.82rem;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .mail-item.is-unseen .mail-subj{color:var(--text);font-weight:700}
  .mail-date{font-size:.68rem;color:var(--muted);white-space:nowrap}
  .mail-view-head h3{font-size:1.05rem;font-weight:800;margin-bottom:.6rem;overflow-wrap:anywhere}
  .mail-meta{display:flex;flex-direction:column;gap:.18rem;font-size:.78rem;color:var(--muted);margin-bottom:1rem}
  .mail-meta b{color:var(--text);font-weight:700}
  .mail-body{white-space:pre-wrap;overflow-wrap:anywhere;font-family:inherit;font-size:.86rem;line-height:1.6;padding:1rem;border-radius:12px;border:1px solid var(--line);background:rgba(255,255,255,.025);margin-bottom:1rem;max-height:520px;overflow:auto}
  .mail-actions{display:flex;gap:.45rem;flex-wrap:wrap;align-items:center}
  .mail-form{display:flex;flex-direction:column;gap:.85rem;max-width:720px}
  .field textarea{width:100%;padding:.65rem .8rem;border-radius:11px;border:1px solid var(--line-2);background:rgba(255,255,255,.03);color:var(--text);font:inherit;font-size:.86rem;resize:vertical;min-height:180px}
  .field textarea:focus{outline:none;border-color:rgba(34,211,238,.65);box-shadow:0 0 0 3px rgba(34,211,238,.13)}
  .mail-pager{display:flex;gap:.35rem;flex-wrap:wrap;margin-top:1rem}
  @media (max-width:700px){
    .mail-item{grid-template-columns:10px minmax(0,1fr) auto}
    .mail-from{grid-column:2}
    .mail-subj{grid-column:2/-1}
    .mail-date{grid-column:3;grid-row:1}
  }
  /* ═════════ Şikayət və Təkliflər ═════════ */
  .fb-admin-search{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
  .fb-admin-search .input{width:auto;min-width:200px;padding:.5rem .7rem;font-size:.8rem}
  .fb-admin-msgs{display:flex;flex-direction:column;gap:.55rem;margin-bottom:1rem}
  .fb-admin-msg{padding:.65rem .8rem;border-radius:12px;border:1px solid var(--line);background:rgba(255,255,255,.025)}
  .fb-admin-msg.user{border-color:rgba(34,211,238,.28);background:rgba(34,211,238,.055)}
  .fb-admin-msg.admin{border-color:rgba(139,92,246,.35);background:rgba(139,92,246,.07);margin-left:auto;width:min(100%,88%)}
  .fb-admin-msg-head{display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;font-size:.7rem;color:var(--muted);margin-bottom:.25rem}
  .fb-admin-msg-head b{color:var(--text);font-size:.76rem}
  .fb-admin-msg-body{font-size:.85rem;line-height:1.55;white-space:pre-wrap;overflow-wrap:anywhere}
  .fb-admin-actions{display:flex;gap:.45rem;flex-wrap:wrap;align-items:center;margin-top:.9rem;padding-top:.85rem;border-top:1px solid var(--line)}
  .fb-admin-actions form{display:inline-flex}
  .row.fb-admin-row{grid-template-columns:minmax(0,1fr) auto;align-items:center}
  .row.fb-admin-row.is-unread{border-color:rgba(34,211,238,.42);background:linear-gradient(90deg,rgba(34,211,238,.085),rgba(255,255,255,.015))}
  .fb-admin-preview{font-size:.78rem;color:var(--muted);margin-top:.3rem;overflow-wrap:anywhere}
  .fb-admin-tags{display:flex;gap:.3rem;flex-wrap:wrap;margin-top:.35rem}
  .badge.unread{color:#04202b;background:var(--cyan);border-color:transparent;text-transform:none;letter-spacing:0}
  .fb-counter{font-size:.72rem;font-weight:800;color:#8be9ff}
  .fb-counter.is-over{color:#ff8b8b}
  .fb-reply-row{display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap}
  @media (max-width:560px){
    .row.fb-admin-row{grid-template-columns:1fr}
    .row.fb-admin-row .row-actions{justify-content:flex-start}
    .fb-admin-msg.admin{width:100%}
    .fb-admin-search{width:100%}
    .fb-admin-search .input{flex:1 1 140px;min-width:0;width:auto}
  }

  .side-overlay{display:none}
  @media (max-width:860px){
    .side-overlay{display:block;position:fixed;inset:0;background:rgba(2,5,12,.6);backdrop-filter:blur(3px);z-index:45;opacity:0;pointer-events:none;transition:opacity .22s ease}
    .side-overlay.is-on{opacity:1;pointer-events:auto}
  }
</style>
</head>
<body>

<?php if (!$loggedIn): ?>
<!-- ══════════ GİRİŞ ══════════ -->
<div class="login-body">
  <div class="login-card">
    <div class="login-logo">
      <div class="logo-mark"><?= sky_admin_logo_svg() ?></div>
      <div class="logo-txt">
        <b><?= e(SITE_NAME) ?></b>
        <span><?= e(__('admin_page_title', 'Admin Panel')) ?></span>
      </div>
    </div>

    <h1 data-i18n="admin_login_title"><?= e(__('admin_login_title', 'Panelə giriş')) ?></h1>
    <p class="sub" data-i18n="admin_login_sub"><?= e(__('admin_login_sub', 'Bu bölmə yalnız administrator üçündür.')) ?></p>

    <?php foreach ($flash as $f): ?>
      <div class="flash <?= e((string) $f['type']) ?>" style="margin-bottom:.8rem">
        <span><?= e((string) $f['message']) ?></span>
      </div>
    <?php endforeach; ?>

    <?php if (sky_admin_is_locked()): ?>
      <div class="flash warning" style="margin-bottom:.8rem"><?= e(sky_partner_msg('admin_locked_notice', 'Çox sayda uğursuz cəhd. {minutes} dəqiqə sonra yenidən cəhd edin.', ['minutes' => (int) ceil(sky_admin_lock_seconds_left() / 60)])) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="login">

      <div class="field" style="margin-bottom:.75rem">
        <label for="admin-username" data-i18n="admin_username"><?= e(__('admin_username', 'İstifadəçi adı')) ?></label>
        <input type="text" id="admin-username" name="username" required maxlength="60" autocapitalize="none" autocomplete="username" placeholder="SkyAdmin">
      </div>

      <div class="field" style="margin-bottom:1rem">
        <label for="admin-password" data-i18n="admin_password"><?= e(__('admin_password', 'Şifrə')) ?></label>
        <div style="position:relative">
          <input type="password" id="admin-password" name="password" required autocomplete="current-password" style="padding-right:2.6rem">
          <button type="button" class="icon-btn" id="pwToggle" style="position:absolute;right:4px;top:50%;transform:translateY(-50%);border:0;background:none;width:30px;height:30px" aria-label="show">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;padding:.75rem" <?= sky_admin_is_locked() ? 'disabled' : '' ?>>
        <span data-i18n="admin_login_btn"><?= e(__('admin_login_btn', 'Daxil ol')) ?></span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>
    </form>

    <div class="login-note">
      <span data-i18n="admin_login_note1"><?= e(__('admin_login_note1', 'İlk girişdən sonra «Şifrəni dəyiş» bölməsindən dərhal yeni şifrə təyin edin.')) ?></span>
    </div>
    <div style="margin-top:1rem;display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap">
      <?= sky_admin_lang_links() ?>
      <a href="../index.php" class="btn btn-ghost btn-sm" data-i18n="admin_back_site"><?= e(__('admin_back_site', '← Sayta qayıt')) ?></a>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ══════════ PANEL ══════════ -->
<div class="side-overlay" id="sideOverlay"></div>
<div class="app" id="app">

  <aside class="sidebar" id="sidebar">
    <div class="side-brand">
      <div class="logo-mark"><?= sky_admin_logo_svg() ?></div>
      <div class="logo-txt">
        <b><?= e(SITE_NAME) ?></b>
        <span>Admin Panel</span>
      </div>
    </div>

    <nav class="side-nav" aria-label="Admin">
      <button type="button" class="nav-item is-active" data-tab="dashboard">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
        <span data-i18n="admin_nav_dashboard"><?= e(__('admin_nav_dashboard', 'İcmal')) ?></span>
      </button>
      <button type="button" class="nav-item" data-tab="mailbox">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/></svg>
        <span data-i18n="admin_nav_mailbox"><?= e(__('admin_nav_mailbox', 'Poçt qutusu')) ?></span>
        <?php if ($mailUnseen > 0): ?>
          <span class="nav-count" style="background:rgba(34,211,238,.16);border-color:rgba(34,211,238,.45);color:#8be9ff"><?= (int) $mailUnseen ?></span>
        <?php endif; ?>
      </button>
      <button type="button" class="nav-item" data-tab="feedback">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 01-8 8H7l-4 3V12a8 8 0 018-8h2a8 8 0 018 8z"/><path d="M8.5 11h7M8.5 14.5h4"/></svg>
        <span data-i18n="admin_nav_feedback"><?= e(__('admin_nav_feedback', 'Şikayət və Təkliflər')) ?></span>
        <?php if ($fbUnread > 0): ?>
          <span class="nav-count"><?= (int) $fbUnread ?></span>
        <?php endif; ?>
      </button>
      <button type="button" class="nav-item" data-tab="brands">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
        <span data-i18n="admin_nav_brands"><?= e(__('admin_nav_brands', 'Brendlər')) ?></span>
        <span class="nav-count"><?= count($items) ?></span>
      </button>
      <button type="button" class="nav-item" data-tab="users">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 20v-1.8c0-2.3-1.9-4.2-4.2-4.2H7.2C4.9 14 3 15.9 3 18.2V20"/><circle cx="9.5" cy="7.5" r="3.5"/><path d="M21 20v-1.8c0-2-1.4-3.6-3.3-4M16.5 4.2a3.5 3.5 0 010 6.6"/></svg>
        <span data-i18n="admin_nav_users"><?= e(__('admin_nav_users', 'İstifadəçi bazası')) ?></span>
        <?php if ($users['available']): ?>
          <span class="nav-count"><?= (int) $users['total'] ?></span>
        <?php endif; ?>
      </button>
      <button type="button" class="nav-item" data-tab="form">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
        <span data-i18n="admin_nav_new"><?= e(__('admin_nav_new', 'Yeni brend')) ?></span>
      </button>
      <button type="button" class="nav-item" data-tab="security">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/><path d="M9.5 12l1.8 1.8 3.4-3.6"/></svg>
        <span data-i18n="admin_nav_security"><?= e(__('admin_nav_security', 'Təhlükəsizlik')) ?></span>
      </button>
    </nav>

    <div class="side-sep"></div>

    <div class="side-links">
      <a class="side-link" href="../index.php#partners" data-sky-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M17 7H9M17 7v8"/></svg>
        <span data-i18n="admin_view_section"><?= e(__('admin_view_section', 'Saytda bölmə')) ?></span>
      </a>
      <a class="side-link" href="../index.php" data-sky-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
        <span data-i18n="admin_go_site"><?= e(__('admin_go_site', 'Sayta keç')) ?></span>
      </a>
      <form method="post" action="index.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="side-link" style="width:100%">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
          <span data-i18n="admin_logout"><?= e(__('admin_logout', 'Çıxış')) ?></span>
        </button>
      </form>
    </div>

    <div class="side-foot">
      <?= sky_admin_lang_links() ?>
      <div class="user-chip">
        <div class="user-avatar"><?= e(strtoupper(mb_substr($currentAdmin, 0, 2, 'UTF-8'))) ?></div>
        <div style="min-width:0">
          <b><?= e($currentAdmin) ?></b>
          <span data-i18n="admin_logged_as"><?= e(__('admin_logged_as', 'Administrator')) ?></span>
        </div>
      </div>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <button type="button" class="icon-btn menu-btn" id="menuBtn" aria-label="menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
      <div>
        <h1 id="pageTitle"><?= e(__('admin_nav_dashboard', 'İcmal')) ?></h1>
        <p id="pageSub"><?= e(SITE_NAME) ?> <?= e(__('admin_page_title', 'Admin Panel')) ?></p>
      </div>
      <div class="topbar-actions">
        <a class="btn btn-ghost btn-sm" href="?export=json">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M7 10l5 5 5-5"/><path d="M5 21h14"/></svg>
          <span data-i18n="admin_export"><?= e(__('admin_export', 'JSON ixrac')) ?></span>
        </a>
        <button type="button" class="btn btn-primary btn-sm" data-goto="form">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
          <span data-i18n="admin_nav_new"><?= e(__('admin_nav_new', 'Yeni brend')) ?></span>
        </button>
      </div>
    </header>

    <?php if ($flash): ?>
    <div class="flash-stack" id="flashStack">
      <?php foreach ($flash as $f): ?>
        <div class="flash <?= e((string) $f['type']) ?>">
          <span><?= e((string) $f['message']) ?></span>
          <button type="button" class="x" aria-label="close">&times;</button>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!is_file(SKY_ADMIN_AUTH_FILE)): ?>
      <div class="flash warning" style="margin-bottom:1rem">
        <span>⚠</span>
        <span data-i18n="admin_default_pw_warning"><?= e(__('admin_default_pw_warning', '⚠ Default admin şifrəsi hələ də aktivdir. Təhlükəsizlik üçün «Şifrəni dəyiş» bölməsindən dərhal dəyişin.')) ?></span>
      </div>
    <?php endif; ?>

    <!-- ══════════ İCMAL ══════════ -->
    <section class="tab-panel is-active" data-panel="dashboard">

      <div class="stat-grid">
        <div class="stat">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg></div>
          <div class="stat-value"><?= count($items) ?></div>
          <div class="stat-label" data-i18n="admin_stat_total"><?= e(__('admin_stat_total', 'Ümumi brend')) ?></div>
        </div>
        <div class="stat green">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></div>
          <div class="stat-value"><?= (int) $activeCount ?></div>
          <div class="stat-label" data-i18n="admin_stat_visible"><?= e(__('admin_stat_visible', 'Saytda görünən')) ?></div>
        </div>
        <div class="stat amber">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-10-8-10-8a18.45 18.45 0 015.06-5.94"/><path d="M1 1l22 22"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 10 8 10 8a18.5 18.5 0 01-2.16 3.19"/></svg></div>
          <div class="stat-value"><?= count($items) - (int) $activeCount ?></div>
          <div class="stat-label" data-i18n="admin_stat_hidden"><?= e(__('admin_stat_hidden', 'Gizli brend')) ?></div>
        </div>
        <div class="stat violet">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 11-4 0v-.09a1.65 1.65 0 00-1.08-1.51 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06A1.65 1.65 0 005 15a1.65 1.65 0 00-1.51-1H3a2 2 0 110-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06A1.65 1.65 0 009 4.6h.09A1.65 1.65 0 0010 3.09V3a2 2 0 114 0v.09A1.65 1.65 0 0015 4.6a1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06A1.65 1.65 0 0019.4 9v.09c.2.62.78 1.04 1.51 1.04H21a2 2 0 110 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg></div>
          <div class="stat-value" style="font-size:1.05rem;padding-top:.5rem"><?= $sectionOn ? e(__('admin_visible', 'GÖRÜNÜR')) : e(__('admin_hidden', 'GİZLİ')) ?></div>
          <div class="stat-label" data-i18n="admin_stat_section"><?= e(__('admin_stat_section', 'Bölmə vəziyyəti')) ?></div>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title" data-i18n="admin_section_title"><?= e(__('admin_section_title', '«Əməkdaşlıq Etdiyimiz Brendlər» bölməsi')) ?></div>
            <div class="card-sub">
              <span data-i18n="admin_last_change"><?= e(__('admin_last_change', 'Son dəyişiklik:')) ?></span>
              <?= e(date('d.m.Y H:i', strtotime($updatedAt) ?: time())) ?>
            </div>
          </div>
          <form method="post" style="display:inline">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="toggle_section">
            <input type="hidden" name="visible" value="<?= $sectionOn ? '0' : '1' ?>">
            <input type="hidden" name="tab" value="dashboard">
            <button type="submit" class="btn <?= $sectionOn ? 'btn-danger' : 'btn-primary' ?> btn-sm" data-i18n="<?= $sectionOn ? 'partner_admin_hide' : 'partner_admin_show' ?>">
              <?= e($sectionOn ? __('partner_admin_hide', 'Saytda gizlət') : __('partner_admin_show', 'Saytda göstər')) ?>
            </button>
          </form>
        </div>
        <div class="vis-banner">
          <div class="vis-state">
            <span class="dot <?= $sectionOn ? 'on' : 'off' ?>"></span>
            <div>
              <div class="vis-title"><?= e($sectionOn ? __('admin_on_site_visible', 'Saytda görünür') : __('admin_on_site_hidden', 'Saytda gizli')) ?></div>
              <div class="vis-desc">
                <?php if (!$sectionOn): ?>
                  <span data-i18n="admin_section_not_public"><?= e(__('admin_section_not_public', 'Bölmə publik saytda görünmür.')) ?></span>
                <?php elseif ($activeCount === 0): ?>
                  <span data-i18n="admin_no_active_brands"><?= e(__('admin_no_active_brands', 'Aktiv brend yoxdur — saytda heç nə görünmür.')) ?></span>
                <?php else: ?>
                  <span><?= e(sky_partner_msg('admin_brands_on_site', 'Saytda {count} brend göstərilir.', ['count' => (int) $activeCount])) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <div class="card-title" data-i18n="admin_quick_actions"><?= e(__('admin_quick_actions', 'Sürətli əməliyyatlar')) ?></div>
        </div>
        <div class="quick-grid">
          <button type="button" class="quick" data-goto="form">
            <span class="quick-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
            <span data-i18n="admin_nav_new"><?= e(__('admin_nav_new', 'Yeni brend')) ?></span>
          </button>
          <button type="button" class="quick" data-goto="brands">
            <span class="quick-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg></span>
            <span data-i18n="admin_nav_brands"><?= e(__('admin_nav_brands', 'Brendlər')) ?></span>
          </button>
          <a class="quick" href="?export=json">
            <span class="quick-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M7 10l5 5 5-5"/><path d="M5 21h14"/></svg></span>
            <span data-i18n="admin_export"><?= e(__('admin_export', 'JSON ixrac')) ?></span>
          </a>
          <a class="quick" href="../index.php#partners" data-sky-nav>
            <span class="quick-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M17 7H9M17 7v8"/></svg></span>
            <span data-i18n="admin_view_section"><?= e(__('admin_view_section', 'Saytda bölmə')) ?></span>
          </a>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <div class="card-title" data-i18n="admin_recent"><?= e(__('admin_recent', 'Son brendlər')) ?></div>
          <button type="button" class="btn btn-ghost btn-sm" data-goto="brands" data-i18n="admin_view_all"><?= e(__('admin_view_all', 'Hamısına bax')) ?></button>
        </div>
        <?php if (!$items): ?>
          <div class="empty">
            <b data-i18n="admin_empty_brands"><?= e(__('admin_empty_brands', 'Hələ brend yoxdur. Yuxarıdakı forma ilə ilk brendi əlavə edin.')) ?></b>
            <span data-i18n="admin_empty_hint"><?= e(__('admin_empty_hint', 'Bölmə saytda yalnız o zaman görünəcək ki, görünürlük aktiv olsun və ən azı 1 aktiv brend olsun.')) ?></span>
          </div>
        <?php else: ?>
          <div class="mini-list">
            <?php foreach (array_slice($items, -5) as $item): ?>
              <div class="mini-row">
                <div class="thumb">
                  <?php if (!empty($item['logo'])): ?>
                    <img src="../<?= e(sky_partner_logo_url((string) $item['logo'])) ?>" alt="">
                  <?php else: ?>
                    <span class="thumb-initials"><?= e(sky_partner_initials((string) $item['name'])) ?></span>
                  <?php endif; ?>
                </div>
                <div class="mini-name"><?= e((string) $item['name']) ?></div>
                <span class="badge <?= !empty($item['visible']) ? 'on' : 'off' ?>">
                  <?= e(!empty($item['visible']) ? __('admin_active', 'aktiv') : __('partner_admin_hidden_badge', 'gizli')) ?>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ══════════ BRENDLƏR ══════════ -->
    <section class="tab-panel" data-panel="brands">
      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title"><span data-i18n="admin_brands_title"><?= e(__('admin_brands_title', 'Brendlər')) ?></span> (<?= count($items) ?>)</div>
            <div class="card-sub"><span data-i18n="admin_public_count"><?= e(__('admin_public_count', 'Saytda görünən:')) ?></span> <?= (int) $publicCount ?></div>
          </div>
          <div class="mono admin-muted" style="font-size:.7rem;color:var(--muted)">data/partners.json</div>
        </div>

        <form method="post" id="bulkForm">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="bulk_partners">
          <input type="hidden" name="tab" value="brands">
          <input type="hidden" name="mode" value="show" id="bulkMode">
        </form>

        <div class="toolbar">
          <div class="search-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input type="search" class="search-input" id="brandSearch" placeholder="<?= e(__('admin_search_ph', 'Brend axtar…')) ?>" autocomplete="off">
          </div>
          <div class="chips" id="filterChips">
            <button type="button" class="chip is-active" data-filter="all"><span data-i18n="admin_filter_all"><?= e(__('admin_filter_all', 'Hamısı')) ?></span> <b><?= count($items) ?></b></button>
            <button type="button" class="chip" data-filter="on"><span data-i18n="admin_filter_visible"><?= e(__('admin_filter_visible', 'Görünən')) ?></span> <b><?= (int) $activeCount ?></b></button>
            <button type="button" class="chip" data-filter="off"><span data-i18n="admin_filter_hidden"><?= e(__('admin_filter_hidden', 'Gizli')) ?></span> <b><?= count($items) - (int) $activeCount ?></b></button>
          </div>
        </div>

        <div class="bulk-bar" id="bulkBar">
          <span><b id="selCount">0</b> <span data-i18n="admin_bulk_selected"><?= e(__('admin_bulk_selected', 'seçildi')) ?></span></span>
          <span class="spacer"></span>
          <button type="submit" form="bulkForm" class="btn btn-sm" data-bulk="show" data-i18n="admin_bulk_show"><?= e(__('admin_bulk_show', 'Göstər')) ?></button>
          <button type="submit" form="bulkForm" class="btn btn-sm" data-bulk="hide" data-i18n="admin_bulk_hide"><?= e(__('admin_bulk_hide', 'Gizlət')) ?></button>
          <button type="submit" form="bulkForm" class="btn btn-sm btn-danger" data-bulk="delete" data-confirm-text="<?= e(__('admin_confirm_bulk', 'Seçilmiş brendlər silinsin?')) ?>">
            <span data-i18n="admin_bulk_delete"><?= e(__('admin_bulk_delete', 'Sil')) ?></span>
          </button>
        </div>

        <?php if (!$items): ?>
          <div class="empty">
            <b data-i18n="admin_empty_brands"><?= e(__('admin_empty_brands', 'Hələ brend yoxdur. Yuxarıdakı forma ilə ilk brendi əlavə edin.')) ?></b>
            <span data-i18n="admin_empty_hint"><?= e(__('admin_empty_hint', 'Bölmə saytda yalnız o zaman görünəcək ki, görünürlük aktiv olsun və ən azı 1 aktiv brend olsun.')) ?></span>
          </div>
        <?php else: ?>
          <div class="list" id="brandList">
            <?php foreach ($items as $i => $item): ?>
              <div class="row <?= empty($item['visible']) ? 'is-off' : '' ?>"
                   data-name="<?= e(mb_strtolower((string) $item['name'], 'UTF-8')) ?>"
                   data-visible="<?= !empty($item['visible']) ? '1' : '0' ?>">
                <input type="checkbox" class="row-check" form="bulkForm" name="ids[]" value="<?= e((string) $item['id']) ?>" aria-label="select">

                <div class="thumb">
                  <?php if (!empty($item['logo'])): ?>
                    <img src="../<?= e(sky_partner_logo_url((string) $item['logo'])) ?>" alt="" loading="lazy">
                  <?php else: ?>
                    <span class="thumb-initials"><?= e(sky_partner_initials((string) $item['name'])) ?></span>
                  <?php endif; ?>
                </div>

                <div class="row-main">
                  <div class="row-name"><?= e((string) $item['name']) ?></div>
                  <div class="row-meta">
                    <?php if (!empty($item['url'])): ?>
                      <?= e((string) $item['url']) ?>
                    <?php else: ?>
                      <span data-i18n="admin_no_link"><?= e(__('admin_no_link', 'link yoxdur')) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="row-tags">
                    <span class="badge <?= !empty($item['visible']) ? 'on' : 'off' ?>">
                      <?= e(!empty($item['visible']) ? __('admin_active', 'aktiv') : __('partner_admin_hidden_badge', 'gizli')) ?>
                    </span>
                    <?php if (!empty($item['owner']) && !sky_admin_owner_matches((string) $item['owner'], $currentAdmin)): ?>
                      <span class="badge owner"><?= e(__('admin_owner', 'Sahib:') . ' ' . $item['owner']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="row-actions">
                  <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="move_top">
                    <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                    <input type="hidden" name="tab" value="brands">
                    <button type="submit" class="icon-btn" title="<?= e(__('admin_top', 'Ən üstə')) ?>" <?= $i === 0 ? 'disabled' : '' ?>>
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M6 11l6-6 6 6"/></svg>
                    </button>
                  </form>
                  <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="move_partner">
                    <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                    <input type="hidden" name="dir" value="up">
                    <input type="hidden" name="tab" value="brands">
                    <button type="submit" class="icon-btn" title="<?= e(__('admin_move_up', 'Yuxarı')) ?>" <?= $i === 0 ? 'disabled' : '' ?>>
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 15l-6-6-6 6"/></svg>
                    </button>
                  </form>
                  <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="move_partner">
                    <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                    <input type="hidden" name="dir" value="down">
                    <input type="hidden" name="tab" value="brands">
                    <button type="submit" class="icon-btn" title="<?= e(__('admin_move_down', 'Aşağı')) ?>" <?= $i === count($items) - 1 ? 'disabled' : '' ?>>
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                  </form>
                  <a class="icon-btn" href="index.php?tab=form&edit=<?= e(urlencode((string) $item['id'])) ?>" title="<?= e(__('admin_edit', 'Redaktə')) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                  </a>
                  <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle_partner">
                    <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                    <input type="hidden" name="tab" value="brands">
                    <button type="submit" class="icon-btn" title="<?= e(!empty($item['visible']) ? __('partner_admin_hide_short', 'Gizlət') : __('partner_admin_show_short', 'Göstər')) ?>">
                      <?php if (!empty($item['visible'])): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-10-8-10-8a18.45 18.45 0 015.06-5.94"/><path d="M1 1l22 22"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 10 8 10 8a18.5 18.5 0 01-2.16 3.19"/></svg>
                      <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                      <?php endif; ?>
                    </button>
                  </form>
                  <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="duplicate_partner">
                    <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                    <input type="hidden" name="tab" value="brands">
                    <button type="submit" class="icon-btn" title="<?= e(__('admin_duplicate', 'Kopyasını yarat')) ?>">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 012-2h10"/></svg>
                    </button>
                  </form>
                  <form method="post" style="display:inline" data-confirm-text="<?= e(__('admin_delete_confirm', 'Bu brend silinsin?')) ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete_partner">
                    <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                    <input type="hidden" name="tab" value="brands">
                    <button type="submit" class="icon-btn danger" title="<?= e(__('partner_admin_delete', 'Sil')) ?>">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4a1 1 0 011-1h6a1 1 0 011 1v2M6 6l1 14a2 2 0 002 2h6a2 2 0 002-2l1-14"/></svg>
                    </button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="empty" id="noResults" style="display:none">
            <b data-i18n="admin_no_results"><?= e(__('admin_no_results', 'Uyğun brend tapılmadı')) ?></b>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ══════════ YENİ / REDAKTƏ ══════════ -->
    <section class="tab-panel" data-panel="form">
      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title" data-i18n="<?= $editItem !== null ? 'admin_edit_brand' : 'admin_add_new_brand' ?>"><?= e($editItem !== null ? __('admin_edit_brand', 'Brendi redaktə et') : __('admin_add_new_brand', 'Yeni brend əlavə et')) ?></div>
            <div class="card-sub" data-i18n="admin_brand_form_sub"><?= e(__('admin_brand_form_sub', 'Ad, loqo (PNG/JPG/WEBP/GIF, maks. 3 MB) və istəyə bağlı vebsayt linki.')) ?></div>
          </div>
          <?php if ($editItem !== null): ?>
            <a class="btn btn-sm" href="index.php?tab=form" data-i18n="admin_new_brand_link"><?= e(__('admin_new_brand_link', 'Yeni brend')) ?></a>
          <?php endif; ?>
        </div>

        <?php if ($editItem === null && count($items) >= 60): ?>
          <div class="flash warning" data-i18n="partner_flash_max"><?= e(__('partner_flash_max', 'Maksimum 60 brendə çatdınız. Yeni əlavə etmək üçün birini silin.')) ?></div>
        <?php else: ?>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_partner">
          <input type="hidden" name="tab" value="form">
          <input type="hidden" name="id" value="<?= e((string) ($editItem['id'] ?? '')) ?>">

          <div class="grid-2">
            <div class="field">
              <label for="admin-name" data-i18n="partner_admin_name"><?= e(__('partner_admin_name', 'Brend adı')) ?></label>
              <input type="text" id="admin-name" name="name" maxlength="120"
                     value="<?= e((string) ($editItem['name'] ?? '')) ?>"
                     placeholder="<?= e(__('partner_admin_name_ph', 'Məs: Bravo Supermarket')) ?>">
            </div>

            <div class="field">
              <label for="admin-url" data-i18n="partner_admin_site"><?= e(__('partner_admin_site', 'Vebsayt (istəyə bağlı)')) ?></label>
              <input type="url" id="admin-url" name="url" maxlength="300"
                     value="<?= e((string) ($editItem['url'] ?? '')) ?>"
                     placeholder="https://brend.az">
            </div>

            <div class="field">
              <label data-i18n="admin_upload_logo"><?= e(__('admin_upload_logo', 'Loqo yüklə')) ?></label>
              <label class="dropzone" id="dropzone">
                <input type="file" id="admin-logo" name="logo" accept="image/png,image/jpeg,image/webp,image/gif">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M7 10l5-5 5 5"/><path d="M12 5v12"/></svg>
                <b data-i18n="admin_drop_logo"><?= e(__('admin_drop_logo', 'Loqonu buraya sürüşdürün və ya seçin')) ?></b>
                <span data-i18n="admin_logo_hint"><?= e(__('admin_logo_hint', 'PNG, JPG, WEBP və ya GIF · maks. 3 MB')) ?></span>
              </label>

              <div class="logo-preview" id="logoPreview" style="<?= empty($editItem['logo']) ? 'display:none' : '' ?>">
                <img id="logoPreviewImg" src="<?= !empty($editItem['logo']) ? '../' . e(sky_partner_logo_url((string) $editItem['logo'])) : '' ?>" alt="">
                <?php if (!empty($editItem['logo'])): ?>
                  <label class="check">
                    <input type="checkbox" name="remove_logo" value="1">
                    <span data-i18n="admin_remove_logo"><?= e(__('admin_remove_logo', 'Loqonu sil')) ?></span>
                  </label>
                <?php endif; ?>
              </div>
            </div>

            <div class="field" style="justify-content:flex-end">
              <label class="check" style="margin-bottom:.45rem">
                <input type="checkbox" name="item_visible" value="1"
                  <?= ($editItem === null || !empty($editItem['visible'])) ? 'checked' : '' ?>>
                <span data-i18n="admin_brand_visible_check"><?= e(__('admin_brand_visible_check', 'Bu brend saytda görünsün')) ?></span>
              </label>
              <span class="hint" data-i18n="admin_auto_open_hint"><?= e(__('admin_auto_open_hint', 'Görünən edildikdə bölmə də avtomatik açılır.')) ?></span>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary">
              <?= e($editItem !== null ? __('admin_save_changes', 'Dəyişiklikləri saxla') : __('partner_admin_add_btn', 'Brendi əlavə et')) ?>
            </button>
            <?php if ($editItem !== null): ?>
              <a class="btn" href="index.php?tab=brands" data-i18n="admin_cancel"><?= e(__('admin_cancel', 'Ləğv et')) ?></a>
            <?php endif; ?>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </section>

    <!-- ══════════ POÇT QUTUSU (info@skyweb.az) ══════════ -->
    <?php
    $mailFolders = [
        'inbox'   => __('admin_mail_folder_inbox', 'Gələnlər'),
        'archive' => __('admin_mail_folder_archive', 'Arxiv'),
        'sent'    => __('admin_mail_folder_sent', 'Göndərilənlər'),
        'trash'   => __('admin_mail_folder_trash', 'Zibil'),
    ];
    $mailBase = 'index.php?tab=mailbox';
    $mfKey    = (string) $mailbox['folderKey'];
    $inCompose = $mailbox['compose'] !== null;
    $inMessage = $mailbox['message'] !== null;
    ?>
    <section class="tab-panel" data-panel="mailbox">
      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title"><span data-i18n="admin_mail_title"><?= e(__('admin_mail_title', 'Skyweb Poçt qutusu')) ?></span></div>
            <div class="card-sub">
              <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
              · <span data-i18n="admin_mail_sub"><?= e(__('admin_mail_sub', 'Saytdan gələn və xarici məktublar bir yerdə: oxunmamış, arxiv, göndərilənlər.')) ?></span>
            </div>
          </div>
          <a class="btn btn-primary btn-sm" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&compose=new') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px"><path d="M12 5v14M5 12h14"/></svg>
            <span data-i18n="admin_mail_compose"><?= e(__('admin_mail_compose', 'Yeni məktub yaz')) ?></span>
          </a>
        </div>

        <div class="mail-tabs">
          <?php foreach ($mailFolders as $fk => $flabel): ?>
            <a class="mail-tab<?= ($mfKey === $fk && !$inCompose && !$inMessage) ? ' is-active' : '' ?>" href="<?= e($mailBase . '&folder=' . rawurlencode($fk)) ?>">
              <?= e($flabel) ?>
              <?php if ($fk === 'inbox' && $mailUnseen > 0): ?><span class="mail-unseen"><?= (int) $mailUnseen ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>

        <?php if (!empty($mailbox['error'])): ?>
          <div class="flash error" style="margin-bottom:1rem"><span><?= e((string) $mailbox['error']) ?></span></div>
        <?php endif; ?>

        <?php if ($inCompose): ?>
          <?php $cmp = $mailbox['compose']; ?>
          <form method="post" action="index.php" class="mail-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="mail_send">
            <input type="hidden" name="tab" value="mailbox">
            <div class="field">
              <label for="mail-to" data-i18n="admin_mail_to"><?= e(__('admin_mail_to', 'Kimə (e-poçt)')) ?></label>
              <input type="email" id="mail-to" name="to" required value="<?= e((string) $cmp['to']) ?>" placeholder="ad@gmail.com">
            </div>
            <div class="field">
              <label for="mail-subject" data-i18n="admin_mail_subject"><?= e(__('admin_mail_subject', 'Mövzu')) ?></label>
              <input type="text" id="mail-subject" name="subject" required maxlength="200" value="<?= e((string) $cmp['subject']) ?>">
            </div>
            <div class="field">
              <label for="mail-message" data-i18n="admin_mail_message"><?= e(__('admin_mail_message', 'Mətn')) ?></label>
              <textarea id="mail-message" name="message" rows="10" required><?= e((string) $cmp['body']) ?></textarea>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary" data-i18n="admin_mail_send_btn"><?= e(__('admin_mail_send_btn', 'Göndər')) ?></button>
              <a class="btn" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey)) ?>" data-i18n="admin_cancel"><?= e(__('admin_cancel', 'Ləğv et')) ?></a>
            </div>
          </form>

        <?php elseif ($inMessage): ?>
          <?php $msg = $mailbox['message']; ?>
          <div class="mail-view">
            <div class="mail-view-head">
              <h3><?= e(($msg['subject'] ?? '') !== '' ? (string) $msg['subject'] : __('admin_mail_no_subject', '(Mövzu yoxdur)')) ?></h3>
              <div class="mail-meta">
                <div><b><?= e(__('admin_mail_from', 'Kimdən')) ?>:</b> <?= e((string) ($msg['from'] ?? '')) ?></div>
                <div><b><?= e(__('admin_mail_to_label', 'Kimə')) ?>:</b> <?= e((string) ($msg['to'] ?? '')) ?></div>
                <div><b><?= e(__('admin_mail_date', 'Tarix')) ?>:</b> <?= e(sky_admin_mail_date((string) ($msg['date'] ?? ''))) ?></div>
                <div><b><?= e(__('admin_mail_folder', 'Qovluq')) ?>:</b> <?= e($mailFolders[$mfKey] ?? $mfKey) ?></div>
              </div>
            </div>
            <pre class="mail-body"><?= e((string) ($msg['text'] ?? '')) ?></pre>
            <div class="mail-actions">
              <a class="btn btn-primary btn-sm" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&compose=reply&reply_uid=' . (int) $msg['uid']) ?>">
                <?= e(__('admin_mail_reply', 'Cavabla')) ?>
              </a>
              <?php if ($mfKey !== 'archive'): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_archive">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm"><?= e(__('admin_mail_archive_btn', 'Arxivə at')) ?></button>
                </form>
              <?php endif; ?>
              <?php if ($mfKey !== 'trash'): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_trash">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger"><?= e(__('admin_mail_trash_btn', 'Zibilə at')) ?></button>
                </form>
              <?php else: ?>
                <form method="post" style="display:inline" data-confirm-text="<?= e(__('admin_mail_confirm_delete', 'Mesaj həmişəlik silinsin?')) ?>">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_delete">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger"><?= e(__('admin_mail_delete_btn', 'Həmişəlik sil')) ?></button>
                </form>
              <?php endif; ?>
              <?php if (!empty($msg['seen'])): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mail_unread">
                  <input type="hidden" name="tab" value="mailbox">
                  <input type="hidden" name="folder" value="<?= e($mfKey) ?>">
                  <input type="hidden" name="uid" value="<?= (int) $msg['uid'] ?>">
                  <button type="submit" class="btn btn-sm"><?= e(__('admin_mail_mark_unread_btn', 'Oxunmadı et')) ?></button>
                </form>
              <?php endif; ?>
              <a class="btn btn-sm" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey)) ?>">← <?= e(__('admin_mail_back', 'Geri')) ?></a>
            </div>
          </div>

        <?php else: ?>
          <?php if (!$mailbox['items']): ?>
            <div class="empty">
              <b data-i18n="admin_mail_empty"><?= e(__('admin_mail_empty', 'Bu qovluqda məktub yoxdur.')) ?></b>
              <span data-i18n="admin_mail_empty_hint"><?= e(__('admin_mail_empty_hint', 'Saytdaki əlaqə formundan və ya info@skyweb.az ünvanına gələn yeni məktublar burada görünəcək.')) ?></span>
            </div>
          <?php else: ?>
            <div class="mail-list">
              <?php foreach ($mailbox['items'] as $m): ?>
                <?php
                $sender = ($m['from_name'] ?? '') !== '' ? (string) $m['from_name'] : (string) ($m['from_email'] ?? '');
                if ($sender === '') {
                    $sender = (string) ($m['from'] ?? '');
                }
                $subj = ($m['subject'] ?? '') !== '' ? (string) $m['subject'] : __('admin_mail_no_subject', '(Mövzu yoxdur)');
                ?>
                <a class="mail-item<?= !empty($m['seen']) ? '' : ' is-unseen' ?>" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&uid=' . (int) $m['uid']) ?>">
                  <span class="mail-dot" aria-hidden="true"></span>
                  <span class="mail-from" title="<?= e((string) ($m['from'] ?? '')) ?>"><?= e($sender) ?></span>
                  <span class="mail-subj"><?= e($subj) ?></span>
                  <span class="mail-date"><?= e(sky_admin_mail_date((string) ($m['date'] ?? ''))) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
            <?php
            $totalPages = (int) ceil($mailbox['total'] / max(1, (int) $mailbox['perPage']));
            if ($totalPages > 1):
            ?>
              <div class="mail-pager">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                  <a class="btn btn-sm<?= $p === (int) $mailbox['page'] ? ' btn-primary' : '' ?>" href="<?= e($mailBase . '&folder=' . rawurlencode($mfKey) . '&page=' . $p) ?>"><?= $p ?></a>
                <?php endfor; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </section>

    <!-- ══════════ ŞİKAYƏT VƏ TƏKLİFLƏR ══════════ -->
    <section class="tab-panel" data-panel="feedback">
      <?php
        $fbFilterLabels = [
            'all'      => ['admin_fb_all', 'Hamısı'],
            'unread'   => ['admin_fb_unread', 'Oxunmamış'],
            'open'     => ['fb_status_open', 'Açıq'],
            'answered' => ['fb_status_answered', 'Cavablanıb'],
            'closed'   => ['fb_status_closed', 'Bağlanıb'],
        ];
      ?>
      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title" data-i18n="admin_fb_title"><?= e(__('admin_fb_title', 'Şikayət və Təkliflər')) ?></div>
            <div class="card-sub" data-i18n="admin_fb_sub"><?= e(__('admin_fb_sub', 'İstifadəçilərdən gələn müraciətləri oxuyun və cavablandırın.')) ?></div>
          </div>
          <form method="get" action="index.php" class="fb-admin-search">
            <input type="hidden" name="tab" value="feedback">
            <input type="hidden" name="f" value="<?= e($fbFilter) ?>">
            <input class="input" type="search" name="q" value="<?= e($fbQ) ?>" maxlength="100"
                   placeholder="<?= e(__('admin_fb_search_ph', 'İstifadəçi, e-poçt və ya mətn üzrə axtar')) ?>"
                   aria-label="<?= e(__('admin_fb_search_ph', 'İstifadəçi, e-poçt və ya mətn üzrə axtar')) ?>">
            <button type="submit" class="btn btn-sm btn-primary" data-i18n="admin_fb_filter_btn"><?= e(__('admin_fb_filter_btn', 'Filtrlə')) ?></button>
            <?php if ($fbQ !== '' || $fbFilter !== 'all'): ?>
              <a class="btn btn-sm" href="index.php?tab=feedback" data-i18n="admin_fb_reset"><?= e(__('admin_fb_reset', 'Sıfırla')) ?></a>
            <?php endif; ?>
          </form>
        </div>

        <div class="chips" style="margin-bottom:1rem">
          <?php foreach ($fbFilterLabels as $fbKey => $fbLbl): ?>
            <?php
              $fbChipUrl = 'index.php?' . http_build_query(array_filter([
                  'tab' => 'feedback',
                  'f'   => $fbKey === 'all' ? '' : $fbKey,
                  'q'   => $fbQ,
              ], static function ($v) { return $v !== ''; }));
            ?>
            <a class="chip<?= $fbFilter === $fbKey ? ' is-active' : '' ?>" href="<?= e($fbChipUrl) ?>">
              <span data-i18n="<?= e($fbLbl[0]) ?>"><?= e(__($fbLbl[0], $fbLbl[1])) ?></span>
              <?php if ($fbKey === 'unread' && $fbUnread > 0): ?><b><?= (int) $fbUnread ?></b><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>

        <?php if (!$fbList): ?>
          <div class="empty">
            <b data-i18n="admin_fb_empty"><?= e(__('admin_fb_empty', 'Hələ müraciət yoxdur.')) ?></b>
          </div>
        <?php else: ?>
          <div class="list">
            <?php foreach ($fbList as $fbRow): ?>
              <?php
                $fbRowId     = (int) $fbRow['id'];
                $fbRowType   = (string) $fbRow['type'];
                $fbRowStatus = (string) $fbRow['status'];
                $fbRowUnread = (int) $fbRow['admin_unread'];
                $fbRowName   = trim((string) ($fbRow['user_name'] ?? ''));
                if ($fbRowName === '') {
                    $fbRowName = __('admin_fb_no_name', 'Adsız istifadəçi');
                }
                $fbRowEmail  = trim((string) ($fbRow['user_email'] ?? ''));
                $fbRowBody   = trim((string) ($fbRow['last_body'] ?? ''));
                if (mb_strlen($fbRowBody, 'UTF-8') > 110) {
                    $fbRowBody = mb_substr($fbRowBody, 0, 110, 'UTF-8') . '…';
                }
                $fbRowRole   = (string) ($fbRow['last_role'] ?? 'user');
                $fbRowUrl    = 'index.php?' . http_build_query([
                    'tab'    => 'feedback',
                    'thread' => $fbRowId,
                    'f'      => $fbFilter === 'all' ? '' : $fbFilter,
                    'q'      => $fbQ,
                ]);
              ?>
              <div class="row fb-admin-row<?= $fbRowUnread > 0 ? ' is-unread' : '' ?>">
                <div class="row-main">
                  <div class="row-name"><?= e($fbRowName) ?></div>
                  <div class="row-meta">
                    <?php if ($fbRowEmail !== ''): ?><span dir="ltr"><?= e($fbRowEmail) ?></span> · <?php endif; ?>
                    <span><?= e(sky_feedback_format_time((string) ($fbRow['last_message_at'] ?? $fbRow['created_at'] ?? ''))) ?></span>
                  </div>
                  <div class="fb-admin-tags">
                    <span class="badge <?= $fbRowType === 'complaint' ? 'off' : 'owner' ?>" data-i18n="<?= e(sky_feedback_type_key($fbRowType)) ?>"><?= e($fbRowType === 'complaint' ? __('fb_type_complaint', 'Şikayət') : __('fb_type_suggestion', 'Təklif')) ?></span>
                    <span class="badge <?= $fbRowStatus === 'answered' ? 'on' : ($fbRowStatus === 'closed' ? '' : 'owner') ?>" data-i18n="<?= e(sky_feedback_status_key($fbRowStatus)) ?>"><?= e($fbRowStatus === 'answered' ? __('fb_status_answered', 'Cavablanıb') : ($fbRowStatus === 'closed' ? __('fb_status_closed', 'Bağlanıb') : __('fb_status_open', 'Açıq'))) ?></span>
                    <?php if ($fbRowUnread > 0): ?>
                      <span class="badge unread"><?= $fbRowUnread ?> <span data-i18n="admin_fb_unread_badge"><?= e(__('admin_fb_unread_badge', 'oxunmamış')) ?></span></span>
                    <?php endif; ?>
                  </div>
                  <div class="fb-admin-preview">
                    <b><?= e($fbRowRole === 'admin' ? __('fb_admin_label', 'Administrator') : $fbRowName) ?>:</b>
                    <?= e($fbRowBody !== '' ? $fbRowBody : '—') ?>
                  </div>
                </div>
                <div class="row-actions">
                  <a class="btn btn-sm" href="<?= e($fbRowUrl) ?>#fbAdminThread" data-i18n="admin_fb_view"><?= e(__('admin_fb_view', 'Bax')) ?></a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($fbView): ?>
        <?php
          $fbVId     = (int) $fbView['id'];
          $fbVType   = (string) $fbView['type'];
          $fbVStatus = (string) $fbView['status'];
          $fbVName   = trim((string) ($fbView['user_name'] ?? ''));
          if ($fbVName === '') {
              $fbVName = __('admin_fb_no_name', 'Adsız istifadəçi');
          }
          $fbVEmail  = trim((string) ($fbView['user_email'] ?? ''));
          $fbBackUrl = 'index.php?' . http_build_query(array_filter([
              'tab' => 'feedback',
              'f'   => $fbFilter === 'all' ? '' : $fbFilter,
              'q'   => $fbQ,
          ], static function ($v) { return $v !== ''; }));
        ?>
        <div class="card" id="fbAdminThread">
          <div class="card-head">
            <div>
              <div class="card-title"><?= e($fbVName) ?></div>
              <div class="card-sub">
                <?php if ($fbVEmail !== ''): ?><span dir="ltr"><?= e($fbVEmail) ?></span> · <?php endif; ?>
                <span data-i18n="admin_fb_created"><?= e(__('admin_fb_created', 'Tarix')) ?></span>:
                <?= e(sky_feedback_format_time((string) $fbView['created_at'])) ?>
              </div>
            </div>
            <a class="btn btn-sm" href="<?= e($fbBackUrl) ?>" data-i18n="admin_fb_back"><?= e(__('admin_fb_back', 'Siyahıya qayıt')) ?></a>
          </div>

          <div class="fb-admin-tags" style="margin:0 0 .85rem">
            <span class="badge <?= $fbVType === 'complaint' ? 'off' : 'owner' ?>" data-i18n="<?= e(sky_feedback_type_key($fbVType)) ?>"><?= e($fbVType === 'complaint' ? __('fb_type_complaint', 'Şikayət') : __('fb_type_suggestion', 'Təklif')) ?></span>
            <span class="badge <?= $fbVStatus === 'answered' ? 'on' : ($fbVStatus === 'closed' ? '' : 'owner') ?>" data-i18n="<?= e(sky_feedback_status_key($fbVStatus)) ?>"><?= e($fbVStatus === 'answered' ? __('fb_status_answered', 'Cavablanıb') : ($fbVStatus === 'closed' ? __('fb_status_closed', 'Bağlanıb') : __('fb_status_open', 'Açıq'))) ?></span>
          </div>

          <div class="fb-admin-msgs">
            <?php foreach ($fbView['messages'] as $fbMsg): ?>
              <?php $fbMsgAdmin = (string) $fbMsg['sender_role'] === 'admin'; ?>
              <div class="fb-admin-msg <?= $fbMsgAdmin ? 'admin' : 'user' ?>">
                <div class="fb-admin-msg-head">
                  <b><?= e($fbMsgAdmin ? __('fb_admin_label', 'Administrator') : $fbVName) ?></b>
                  <span><?= e(sky_feedback_format_time((string) $fbMsg['created_at'])) ?></span>
                </div>
                <div class="fb-admin-msg-body"><?= e((string) $fbMsg['body']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ($fbVStatus !== 'closed'): ?>
            <form method="post" action="index.php?tab=feedback" class="fb-form" style="display:flex;flex-direction:column;gap:.55rem">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="tab" value="feedback">
              <input type="hidden" name="action" value="feedback_reply">
              <input type="hidden" name="thread" value="<?= $fbVId ?>">
              <label class="fb-label" for="fbAdminReply" style="font-size:.76rem;font-weight:700;color:var(--muted)" data-i18n="admin_fb_reply_label"><?= e(__('admin_fb_reply_label', 'Cavab yazın')) ?></label>
              <textarea id="fbAdminReply" name="body" required maxlength="200" rows="3"
                        style="width:100%;padding:.65rem .8rem;border-radius:11px;border:1px solid var(--line-2);background:rgba(3,7,16,.55);color:var(--text);font:inherit;font-size:.86rem;resize:vertical"
                        placeholder="<?= e(__('admin_fb_reply_ph', 'Cavabınızı yazın (maks. 200 simvol)')) ?>"
                        data-fb-admin-input="fbAdminReplyCounter" data-fb-over="<?= e(__('fb_err_long', 'Mesaj 200 simvoldan çox ola bilməz.')) ?>"></textarea>
              <div class="fb-reply-row">
                <span id="fbAdminReplyCounter" class="fb-counter" aria-live="polite">0/200</span>
                <button type="submit" class="btn btn-primary btn-sm" data-i18n="admin_fb_send_reply"><?= e(__('admin_fb_send_reply', 'Cavabı göndər')) ?></button>
              </div>
            </form>
          <?php else: ?>
            <div class="flash warning" style="margin-bottom:.25rem"><span data-i18n="fb_status_closed"><?= e(__('fb_status_closed', 'Bağlanıb')) ?></span></div>
          <?php endif; ?>

          <div class="fb-admin-actions">
            <form method="post" action="index.php?tab=feedback">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="tab" value="feedback">
              <input type="hidden" name="action" value="feedback_status">
              <input type="hidden" name="thread" value="<?= $fbVId ?>">
              <?php if ($fbVStatus === 'closed'): ?>
                <input type="hidden" name="status" value="open">
                <button type="submit" class="btn btn-sm" data-i18n="admin_fb_reopen"><?= e(__('admin_fb_reopen', 'Yenidən aç')) ?></button>
              <?php else: ?>
                <input type="hidden" name="status" value="closed">
                <button type="submit" class="btn btn-sm" data-i18n="admin_fb_close"><?= e(__('admin_fb_close', 'Bağla')) ?></button>
              <?php endif; ?>
            </form>
            <form method="post" action="index.php?tab=feedback">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="tab" value="feedback">
              <input type="hidden" name="action" value="feedback_unread">
              <input type="hidden" name="thread" value="<?= $fbVId ?>">
              <button type="submit" class="btn btn-sm" data-i18n="admin_fb_mark_unread"><?= e(__('admin_fb_mark_unread', 'Oxunmamış et')) ?></button>
            </form>
            <form method="post" action="index.php?tab=feedback" onsubmit="return confirm(<?= e(json_encode(__('admin_fb_delete_confirm', 'Bu müraciət silinsin?'), JSON_UNESCAPED_UNICODE)) ?>)">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="tab" value="feedback">
              <input type="hidden" name="action" value="feedback_delete">
              <input type="hidden" name="thread" value="<?= $fbVId ?>">
              <button type="submit" class="btn btn-danger btn-sm" data-i18n="admin_fb_delete"><?= e(__('admin_fb_delete', 'Sil')) ?></button>
            </form>
          </div>
        </div>
      <?php elseif ($fbMissing): ?>
        <div class="card">
          <div class="flash error" style="margin-bottom:.75rem">
            <span data-i18n="admin_fb_thread_missing"><?= e(__('admin_fb_thread_missing', 'Müraciət tapılmadı.')) ?></span>
          </div>
          <a class="btn btn-sm" href="<?= e('index.php?tab=feedback') ?>" data-i18n="admin_fb_back"><?= e(__('admin_fb_back', 'Siyahıya qayıt')) ?></a>
        </div>
      <?php endif; ?>
    </section>

    <!-- ══════════ İSTİFADƏÇİ BAZASI ══════════ -->
    <section class="tab-panel" data-panel="users">
      <?php if ($users['error'] !== ''): ?>
        <div class="flash error" style="margin-bottom:1rem">
          <span><?= e($users['error']) ?></span>
        </div>
      <?php endif; ?>

      <div class="stat-grid">
        <a class="stat stat-link" href="#user-list" aria-controls="user-list" title="<?= e(__('admin_view_all', 'Hamısına bax')) ?>">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 20v-1.8c0-2.3-1.9-4.2-4.2-4.2H7.2C4.9 14 3 15.9 3 18.2V20"/><circle cx="9.5" cy="7.5" r="3.5"/><path d="M21 20v-1.8c0-2-1.4-3.6-3.3-4M16.5 4.2a3.5 3.5 0 010 6.6"/></svg></div>
          <div class="stat-value"><?= (int) $users['total'] ?></div>
          <div class="stat-label" data-i18n="admin_users_total"><?= e(__('admin_users_total', 'Ümumi istifadəçi')) ?></div>
          <span class="stat-link-hint" data-i18n="admin_view_all"><?= e(__('admin_view_all', 'Hamısına bax')) ?></span>
        </a>
        <div class="stat green">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg></div>
          <div class="stat-value"><?= (int) $users['today'] ?></div>
          <div class="stat-label" data-i18n="admin_users_today"><?= e(__('admin_users_today', 'Bugün qeydiyyat')) ?></div>
        </div>
        <div class="stat amber">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></div>
          <div class="stat-value"><?= (int) $users['week'] ?></div>
          <div class="stat-label" data-i18n="admin_users_week"><?= e(__('admin_users_week', 'Son 7 gün')) ?></div>
        </div>
        <div class="stat violet">
          <div class="stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l5-6 4 4 5-7 4 4"/><path d="M3 21h18"/></svg></div>
          <div class="stat-value"><?= (int) $users['month'] ?></div>
          <div class="stat-label" data-i18n="admin_users_month"><?= e(__('admin_users_month', 'Son 30 gün')) ?></div>
        </div>
      </div>

      <div class="card" id="user-list">
        <div class="card-head">
          <div>
            <div class="card-title"><span data-i18n="admin_users_title"><?= e(__('admin_users_title', 'İstifadəçi bazası')) ?></span></div>
            <div class="card-sub" data-i18n="admin_users_sub"><?= e(__('admin_users_sub', 'skyweb.az saytında qeydiyyatdan keçmiş istifadəçilər')) ?></div>
          </div>
          <div class="mono admin-muted" style="font-size:.7rem;color:var(--muted)">users</div>
        </div>

        <form method="get" action="index.php" class="user-filters">
          <input type="hidden" name="tab" value="users">
          <div class="field user-filter-q">
            <label for="userQ" data-i18n="admin_users_search_ph"><?= e(__('admin_users_search_ph', 'Ad, e-poçt və ya telefon üzrə axtar')) ?></label>
            <input type="search" id="userQ" name="q" value="<?= e($users['q']) ?>" placeholder="<?= e(__('admin_users_search_ph', 'Ad, e-poçt və ya telefon üzrə axtar')) ?>" maxlength="100" autocomplete="off">
          </div>
          <div class="field">
            <label for="userFrom" data-i18n="admin_users_from"><?= e(__('admin_users_from', 'Tarixdən')) ?></label>
            <input class="input" type="date" id="userFrom" name="from" value="<?= e($users['from']) ?>">
          </div>
          <div class="field">
            <label for="userTo" data-i18n="admin_users_to"><?= e(__('admin_users_to', 'Tarixə qədər')) ?></label>
            <input class="input" type="date" id="userTo" name="to" value="<?= e($users['to']) ?>">
          </div>
          <div class="user-filter-actions">
            <button type="submit" class="btn btn-primary btn-sm" data-i18n="admin_users_apply"><?= e(__('admin_users_apply', 'Filtrlə')) ?></button>
            <a class="btn btn-sm" href="index.php?tab=users" data-i18n="admin_users_reset"><?= e(__('admin_users_reset', 'Sıfırla')) ?></a>
          </div>
        </form>

        <div class="card-sub" style="margin-bottom:.85rem">
          <span data-i18n="admin_users_found"><?= e(__('admin_users_found', 'Tapıldı')) ?></span>:
          <b><?= (int) $users['filtered'] ?></b> / <?= (int) $users['total'] ?>
        </div>

        <?php if (!$users['list']): ?>
          <div class="empty">
            <b data-i18n="admin_users_empty"><?= e(__('admin_users_empty', 'Seçilmiş filtrlər üzrə istifadəçi tapılmadı.')) ?></b>
          </div>
        <?php else: ?>
          <div class="list">
            <?php foreach ($users['list'] as $userRow): ?>
              <?php
                $userName  = trim((string) $userRow['fullname']) !== ''
                    ? (string) $userRow['fullname']
                    : __('admin_users_no_name', 'Adsız istifadəçi');
                $userEmail = trim((string) ($userRow['email'] ?? ''));
                $userPhone = trim((string) ($userRow['phone'] ?? ''));
                $userRole  = (string) ($userRow['role'] ?? 'user');
                $userIsAdm = ($userRole === 'admin');
                $regTs     = strtotime((string) $userRow['created_at']);
                $regDate   = $regTs ? date('d.m.Y', $regTs) : '';
                $regTime   = $regTs ? date('H:i', $regTs) : (string) $userRow['created_at'];
              ?>
              <div class="row user-row">
                <div class="thumb"><span class="thumb-initials"><?= e(mb_strtoupper(mb_substr($userName, 0, 2, 'UTF-8'), 'UTF-8')) ?></span></div>
                <div class="row-main">
                  <div class="row-name"><?= e($userName) ?></div>
                  <div class="row-meta">
                    <?php if ($userEmail !== ''): ?>
                      <span dir="ltr"><?= e($userEmail) ?></span>
                    <?php else: ?>
                      <span data-i18n="admin_users_no_email"><?= e(__('admin_users_no_email', 'e-poçt yoxdur')) ?></span>
                    <?php endif; ?>
                    <?php if ($userPhone !== ''): ?>
                      <span dir="ltr"> · <?= e($userPhone) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="row-tags">
                    <span class="badge <?= $userIsAdm ? 'owner' : '' ?>"><?= e($userIsAdm ? __('admin_users_role_admin', 'admin') : __('admin_users_role_user', 'istifadəçi')) ?></span>
                    <?php if (!empty($userRow['is_verified'])): ?>
                      <span class="badge on" data-i18n="admin_users_verified"><?= e(__('admin_users_verified', 'təsdiqlənmiş')) ?></span>
                    <?php else: ?>
                      <span class="badge off" data-i18n="admin_users_unverified"><?= e(__('admin_users_unverified', 'təsdiqlənməmiş')) ?></span>
                    <?php endif; ?>
                    <?php if (isset($userRow['is_active']) && !(int) $userRow['is_active']): ?>
                      <span class="badge off" data-i18n="admin_users_inactive"><?= e(__('admin_users_inactive', 'deaktiv')) ?></span>
                    <?php endif; ?>
                    <a class="btn btn-danger btn-sm delete-user" data-uid="<?= (int) $userRow['id'] ?>" href="javascript:void(0)" data-i18n="admin_users_delete"><?= e(__('admin_users_delete', 'Sil')) ?></a>
                  </div>
                </div>
                <div class="user-date">
                  <b><?= e($regDate) ?></b>
                  <span><?= e($regTime) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php
            $usersPageBase = ['tab' => 'users', 'q' => $users['q'], 'from' => $users['from'], 'to' => $users['to']];
            $usersPageUrl  = static function (int $number) use ($usersPageBase): string {
                return 'index.php?' . http_build_query(array_merge($usersPageBase, ['p' => $number]));
            };
          ?>
          <div class="user-pager">
            <span class="pinfo">
              <span data-i18n="admin_users_page"><?= e(__('admin_users_page', 'Səhifə')) ?></span>
              <?= (int) $users['page'] ?> / <?= (int) $users['pages'] ?>
            </span>
            <?php if ($users['page'] > 1): ?>
              <a class="btn btn-sm" href="<?= e($usersPageUrl($users['page'] - 1)) ?>">&larr; <span data-i18n="admin_users_prev"><?= e(__('admin_users_prev', 'Əvvəlki')) ?></span></a>
            <?php endif; ?>
            <?php if ($users['page'] < $users['pages']): ?>
              <a class="btn btn-sm" href="<?= e($usersPageUrl($users['page'] + 1)) ?>"><span data-i18n="admin_users_next"><?= e(__('admin_users_next', 'Sonrakı')) ?></span> &rarr;</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ══════════ TƏHLÜKƏSİZLİK ══════════ -->
    <section class="tab-panel" data-panel="security">
      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title" data-i18n="admin_change_password"><?= e(__('admin_change_password', 'Şifrəni dəyiş')) ?></div>
            <div class="card-sub" data-i18n="admin_security_sub"><?= e(__('admin_security_sub', 'Güclü şifrə istifadə edin — ən azı 8 simvol, hərflər və rəqəmlər.')) ?></div>
          </div>
        </div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="change_password">
          <input type="hidden" name="tab" value="security">

          <div class="grid-2">
            <div class="field">
              <label for="admin-current-password" data-i18n="admin_current_password"><?= e(__('admin_current_password', 'Cari şifrə')) ?></label>
              <input type="password" id="admin-current-password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="field">
              <label for="admin-new-password" data-i18n="admin_new_password"><?= e(__('admin_new_password', 'Yeni şifrə (min. 8 simvol)')) ?></label>
              <input type="password" id="admin-new-password" name="new_password" required minlength="8" autocomplete="new-password">
              <div class="strength"><i id="pwBar"></i></div>
              <div class="strength-txt" id="pwTxt"></div>
            </div>
            <div class="field">
              <label for="admin-repeat-password" data-i18n="admin_repeat_password"><?= e(__('admin_repeat_password', 'Yeni şifrə (təkrar)')) ?></label>
              <input type="password" id="admin-repeat-password" name="repeat_password" required minlength="8" autocomplete="new-password">
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary" data-i18n="admin_update_password"><?= e(__('admin_update_password', 'Şifrəni yenilə')) ?></button>
          </div>
        </form>
      </div>
    </section>

    <p style="text-align:center;color:var(--muted);font-size:.72rem;margin-top:1.5rem">
      <?= e(SITE_NAME) ?> · <span data-i18n="admin_page_title"><?= e(__('admin_page_title', 'Admin Panel')) ?></span>
    </p>
  </main>
</div>

<div class="modal" id="confirmModal">
  <div class="modal-bg" data-close></div>
  <div class="modal-card">
    <h3 data-i18n="admin_confirm_title"><?= e(__('admin_confirm_title', 'Təsdiq')) ?></h3>
    <p id="confirmText"><?= e(__('admin_delete_confirm', 'Bu brend silinsin?')) ?></p>
    <div class="modal-actions">
      <button type="button" class="btn" data-close data-i18n="admin_cancel_short"><?= e(__('admin_cancel', 'Ləğv et')) ?></button>
      <button type="button" class="btn btn-danger" id="confirmOk" data-i18n="admin_confirm_ok"><?= e(__('admin_confirm_ok', 'Təsdiqlə')) ?></button>
    </div>
  </div>
</div>

<div class="modal" id="usersModal" aria-hidden="true">
  <div class="modal-bg" data-users-close></div>
  <div class="modal-card users-modal-card" role="dialog" aria-modal="true" aria-labelledby="usersModalTitle">
    <div class="users-modal-head">
      <div>
        <h3 id="usersModalTitle" data-i18n="admin_users_title"><?= e(__('admin_users_title', 'İstifadəçi bazası')) ?></h3>
        <p id="usersModalSub"><?= e(__('admin_users_sub', 'skyweb.az saytında qeydiyyatdan keçmiş istifadəçilər')) ?></p>
      </div>
      <button type="button" class="users-modal-close" data-users-close aria-label="<?= e(__('admin_cancel', 'Ləğv et')) ?>">&times;</button>
    </div>
    <div class="users-modal-search">
      <input type="search" id="usersModalQ" placeholder="<?= e(__('admin_users_search_ph', 'Ad, e-poçt və ya telefon üzrə axtar')) ?>" data-i18n-placeholder="admin_users_search_ph" autocomplete="off" maxlength="100">
    </div>
    <div class="users-modal-list" id="usersModalList"></div>
    <div class="modal-actions">
      <button type="button" class="btn" data-users-close data-i18n="admin_cancel_short"><?= e(__('admin_cancel', 'Ləğv et')) ?></button>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  /* ── Tabs ── */
  var panels = document.querySelectorAll('.tab-panel');
  var navItems = document.querySelectorAll('.nav-item');
  var titles = {
    dashboard: <?= json_encode(__('admin_nav_dashboard', 'İcmal')) ?>,
    mailbox: <?= json_encode(__('admin_nav_mailbox', 'Poçt qutusu')) ?>,
    feedback: <?= json_encode(__('admin_nav_feedback', 'Şikayət və Təkliflər')) ?>,
    brands: <?= json_encode(__('admin_nav_brands', 'Brendlər')) ?>,
    users: <?= json_encode(__('admin_nav_users', 'İstifadəçi bazası')) ?>,
    form: <?= json_encode($editItem !== null ? __('admin_edit_brand', 'Brendi redaktə et') : __('admin_nav_new', 'Yeni brend')) ?>,
    security: <?= json_encode(__('admin_nav_security', 'Təhlükəsizlik')) ?>
  };
  var pageTitle = document.getElementById('pageTitle');

  function showTab(name, push) {
    if (!titles[name]) { name = 'dashboard'; }
    panels.forEach(function (p) {
      p.classList.toggle('is-active', p.dataset.panel === name);
    });
    navItems.forEach(function (b) {
      b.classList.toggle('is-active', b.dataset.tab === name);
    });
    if (pageTitle) { pageTitle.textContent = titles[name]; }
    if (push !== false) {
      var url = new URL(window.location.href);
      url.searchParams.set('tab', name);
      if (name !== 'form') { url.searchParams.delete('edit'); }
      try { history.replaceState(null, '', url.toString()); } catch (e) {}
    }
    closeSide();
  }

  navItems.forEach(function (b) {
    b.addEventListener('click', function () { showTab(b.dataset.tab); });
  });
  document.querySelectorAll('[data-goto]').forEach(function (b) {
    b.addEventListener('click', function () { showTab(b.dataset.goto); });
  });

  /* ── Sidebar (mobile) ── */
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sideOverlay');
  var menuBtn = document.getElementById('menuBtn');
  function closeSide() {
    if (sidebar) { sidebar.classList.remove('is-open'); }
    if (overlay) { overlay.classList.remove('is-on'); }
  }
  if (menuBtn) { menuBtn.addEventListener('click', function () {
    sidebar.classList.toggle('is-open');
    overlay.classList.toggle('is-on');
  }); }
  if (overlay) { overlay.addEventListener('click', closeSide); }

  showTab(<?= json_encode($activeTab) ?>, false);

  /* ── İstifadəçi silme handler ── */
  document.querySelectorAll('.delete-user').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var uid = btn.getAttribute('data-uid');
      if (!window.confirm('<?= json_encode(__('admin_users_delete', 'Sil')) ?>')) { return; }
      fetch('index.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'tab=users&action=delete_user&uid=' + uid + '&csrf=' + <?= json_encode(csrf_token()) ?>
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.ok) {
          sky_admin_flash('success', data.msg || '<?= json_encode(__('admin_users_delete', 'Sil')) ?>');
          location.reload();
        } else {
          sky_admin_flash('error', data.error || '<?= json_encode(__('admin_users_db_error', 'Verilənlər bazasından istifadəçi silinərkən xəta baş verdi.')) ?>');
        }
      })
      .catch(function () {
        sky_admin_flash('error', '<?= json_encode(__('admin_users_db_error', 'Verilənlər bazasından istifadəçi silinərkən xəta baş Verdi.')) ?>');
      });
    });
  });

  /* ── Flash toast-ları ── */
  document.querySelectorAll('.flash .x').forEach(function (x) {
    x.addEventListener('click', function () { x.closest('.flash').remove(); });
  });
  setTimeout(function () {
    document.querySelectorAll('#flashStack .flash').forEach(function (f, i) {
      setTimeout(function () { f.style.transition = 'opacity .35s, transform .35s'; f.style.opacity = '0'; f.style.transform = 'translateY(-6px)'; setTimeout(function () { f.remove(); }, 380); }, i * 120);
    });
  }, 5200);

  /* ── İstifadəçi axtarışı: adı yazdıqca nəticələr avtomatik çıxır ── */
  var userForm = document.querySelector('.user-filters');
  if (userForm) {
    var userQ = document.getElementById('userQ');
    var userTimer = null;
    var lastUserQ = userQ ? userQ.value : '';
    if (userQ) {
      userQ.addEventListener('input', function () {
        clearTimeout(userTimer);
        userTimer = setTimeout(function () {
          if (userQ.value === lastUserQ) { return; }
          userForm.submit();
        }, 450);
      });
      if (lastUserQ !== '') {
        userQ.focus({ preventScroll: true });
        try { userQ.setSelectionRange(userQ.value.length, userQ.value.length); } catch (e) {}
      }
    }
    userForm.querySelectorAll('input[type=date]').forEach(function (d) {
      d.addEventListener('change', function () { userForm.submit(); });
    });
  }

  /* ── "Hamısına bax" → bütün istifadəçilərin adları modalı ── */
  var usersModal = document.getElementById('usersModal');
  var usersModalList = document.getElementById('usersModalList');
  var usersModalSub = document.getElementById('usersModalSub');
  var usersModalQ = document.getElementById('usersModalQ');
  var usersCache = null;
  var usersSubBase = usersModalSub ? usersModalSub.textContent : '';
  var usersTxt = {
    noName: <?= json_encode(__('admin_users_no_name', 'Adsız istifadəçi')) ?>,
    noEmail: <?= json_encode(__('admin_users_no_email', 'e-poçt yoxdur')) ?>,
    empty: <?= json_encode(__('admin_users_empty', 'Seçilmiş filtrlər üzrə istifadəçi tapılmadı.')) ?>,
    error: <?= json_encode(__('admin_users_db_error', 'Verilənlər bazasından istifadəçi məlumatlarını oxumaq alınmadı.')) ?>,
    loading: <?= json_encode(__('admin_loading', 'Yüklənir…')) ?>
  };

  function usersInitials(name) {
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    var out = '';
    for (var i = 0; i < parts.length && out.length < 2; i++) { out += parts[i].charAt(0).toLocaleUpperCase(); }
    return out || '?';
  }
  function usersDate(value) {
    var s = String(value || '');
    if (s.length >= 16) { return s.substr(8, 2) + '.' + s.substr(5, 2) + '.' + s.substr(0, 4) + ' ' + s.substr(11, 5); }
    return s;
  }
  function renderUsersModal() {
    if (!usersModalList || !usersCache) { return; }
    var q = (usersModalQ ? usersModalQ.value : '').trim().toLowerCase();
    var all = usersCache.users || [];
    var rows = all.filter(function (u) {
      if (!q) { return true; }
      return String(u.name || '').toLowerCase().indexOf(q) !== -1 || String(u.email || '').toLowerCase().indexOf(q) !== -1;
    });
    if (usersModalSub) { usersModalSub.textContent = usersSubBase + ' — ' + rows.length + ' / ' + (usersCache.total || 0); }
    usersModalList.textContent = '';
    if (!rows.length) {
      var emptyEl = document.createElement('div');
      emptyEl.className = 'users-modal-empty';
      emptyEl.textContent = usersTxt.empty;
      usersModalList.appendChild(emptyEl);
      return;
    }
    rows.forEach(function (u) {
      var row = document.createElement('div');
      row.className = 'users-modal-row';
      var av = document.createElement('span');
      av.className = 'users-modal-avatar';
      av.textContent = usersInitials(u.name);
      var main = document.createElement('span');
      main.className = 'users-modal-main';
      var nm = document.createElement('b');
      nm.textContent = u.name || usersTxt.noName;
      var em = document.createElement('small');
      em.textContent = u.email || usersTxt.noEmail;
      if (u.email) { em.setAttribute('dir', 'ltr'); }
      main.appendChild(nm);
      main.appendChild(em);
      var dt = document.createElement('span');
      dt.className = 'users-modal-date';
      dt.textContent = usersDate(u.date);
      row.appendChild(av);
      row.appendChild(main);
      row.appendChild(dt);
      usersModalList.appendChild(row);
    });
  }
  function loadUsersModal() {
    if (!usersModalList) { return; }
    if (usersCache) { renderUsersModal(); return; }
    usersModalList.textContent = '';
    var loadEl = document.createElement('div');
    loadEl.className = 'users-modal-empty';
    loadEl.textContent = usersTxt.loading;
    usersModalList.appendChild(loadEl);
    fetch('index.php?ajax=users', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok) { throw new Error((data && data.error) || usersTxt.error); }
        usersCache = data;
        renderUsersModal();
      })
      .catch(function (err) {
        usersModalList.textContent = '';
        var errEl = document.createElement('div');
        errEl.className = 'users-modal-empty';
        errEl.textContent = (err && err.message) ? err.message : usersTxt.error;
        usersModalList.appendChild(errEl);
      });
  }
  function openUsersModal() {
    if (!usersModal) { window.location.hash = 'user-list'; return; }
    usersModal.classList.add('is-open');
    usersModal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    if (usersModalQ) { usersModalQ.value = ''; }
    loadUsersModal();
    if (usersModalQ) { usersModalQ.focus(); }
  }
  function closeUsersModal() {
    if (!usersModal) { return; }
    usersModal.classList.remove('is-open');
    usersModal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }
  if (usersModal) {
    document.querySelectorAll('a.stat-link[href="#user-list"]').forEach(function (a) {
      a.addEventListener('click', function (e) { e.preventDefault(); openUsersModal(); });
    });
    usersModal.addEventListener('click', function (e) {
      if (e.target.closest('[data-users-close]')) { closeUsersModal(); }
    });
    if (usersModalQ) { usersModalQ.addEventListener('input', renderUsersModal); }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && usersModal.classList.contains('is-open')) { closeUsersModal(); }
    });
  }

  /* ── Axtarış + filtr ── */
  var search = document.getElementById('brandSearch');
  var list = document.getElementById('brandList');
  var noResults = document.getElementById('noResults');
  var chips = document.querySelectorAll('#filterChips .chip');
  var filter = 'all';

  function applyFilter() {
    if (!list) { return; }
    var q = (search ? search.value : '').trim().toLowerCase();
    var shown = 0;
    list.querySelectorAll('.row').forEach(function (row) {
      var okText = !q || (row.dataset.name || '').indexOf(q) !== -1;
      var okVis = filter === 'all' || (filter === 'on' && row.dataset.visible === '1') || (filter === 'off' && row.dataset.visible === '0');
      var ok = okText && okVis;
      row.style.display = ok ? '' : 'none';
      if (ok) { shown++; }
    });
    if (noResults) { noResults.style.display = shown === 0 ? '' : 'none'; }
  }
  if (search) { search.addEventListener('input', applyFilter); }
  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      chips.forEach(function (x) { x.classList.remove('is-active'); });
      c.classList.add('is-active');
      filter = c.dataset.filter;
      applyFilter();
    });
  });

  /* ── Toplu seçim ── */
  var checks = document.querySelectorAll('.row-check');
  var bulkBar = document.getElementById('bulkBar');
  var selCount = document.getElementById('selCount');
  var bulkMode = document.getElementById('bulkMode');

  function syncBulk() {
    var n = document.querySelectorAll('.row-check:checked').length;
    if (selCount) { selCount.textContent = n; }
    if (bulkBar) { bulkBar.classList.toggle('is-on', n > 0); }
    document.querySelectorAll('.row').forEach(function (row) {
      var ch = row.querySelector('.row-check');
      row.classList.toggle('is-selected', !!(ch && ch.checked));
    });
  }
  checks.forEach(function (ch) { ch.addEventListener('change', syncBulk); });

  document.querySelectorAll('[data-bulk]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      var mode = btn.dataset.bulk;
      if (bulkMode) { bulkMode.value = mode; }
      if (mode === 'delete') {
        var text = btn.dataset.confirmText || 'Silinsin?';
        e.preventDefault();
        askConfirm(text, function () { document.getElementById('bulkForm').submit(); });
      }
    });
  });

  /* ── Təsdiq modalı ── */
  var modal = document.getElementById('confirmModal');
  var confirmTextEl = document.getElementById('confirmText');
  var confirmOk = document.getElementById('confirmOk');
  var pending = null;

  function askConfirm(text, cb) {
    if (!modal) { if (window.confirm(text)) { cb(); } return; }
    confirmTextEl.textContent = text;
    pending = cb;
    modal.classList.add('is-open');
  }
  function closeConfirm() {
    modal.classList.remove('is-open');
    pending = null;
  }
  if (modal) {
    modal.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', closeConfirm); });
    confirmOk.addEventListener('click', function () {
      var cb = pending;
      closeConfirm();
      if (cb) { cb(); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.classList.contains('is-open')) { closeConfirm(); }
    });
  }

  document.querySelectorAll('form[data-confirm-text]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1') { return; }
      e.preventDefault();
      askConfirm(form.dataset.confirmText, function () {
        form.dataset.confirmed = '1';
        form.submit();
      });
    });
  });

  /* ── Loqo önizləmə + drag&drop ── */
  var logoInput = document.getElementById('admin-logo');
  var dropzone = document.getElementById('dropzone');
  var preview = document.getElementById('logoPreview');
  var previewImg = document.getElementById('logoPreviewImg');
  var dzText = dropzone ? dropzone.querySelector('b') : null;
  var defaultDzText = dzText ? dzText.textContent : '';

  if (logoInput) {
    logoInput.addEventListener('change', function () {
      var file = logoInput.files && logoInput.files[0];
      if (!file) { return; }
      if (dzText) { dzText.textContent = file.name; }
      if (preview && previewImg) {
        preview.style.display = '';
        previewImg.src = URL.createObjectURL(file);
      }
    });
  }
  if (dropzone) {
    ['dragenter', 'dragover'].forEach(function (ev) {
      dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.remove('is-drag'); });
    });
  }

  /* ── Şifrə gücü ── */
  var pwNew = document.getElementById('admin-new-password');
  var pwBar = document.getElementById('pwBar');
  var pwTxt = document.getElementById('pwTxt');
  function scorePw(v) {
    var s = 0;
    if (v.length >= 8) { s++; }
    if (v.length >= 12) { s++; }
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) { s++; }
    if (/\d/.test(v)) { s++; }
    if (/[^A-Za-z0-9]/.test(v)) { s++; }
    return Math.min(s, 4);
  }
  if (pwNew) {
    pwNew.addEventListener('input', function () {
      var s = scorePw(pwNew.value);
      var colors = ['#ef4444', '#f59e0b', '#eab308', '#10b981'];
      var labels = ['Zəif', 'Orta', 'Yaxşı', 'Güclü'];
      if (pwBar) { pwBar.style.width = (s / 4 * 100) + '%'; pwBar.style.background = colors[Math.max(0, s - 1)] || '#ef4444'; }
      if (pwTxt) { pwTxt.textContent = pwNew.value ? (labels[Math.max(0, s - 1)] || '') : ''; }
    });
  }

  /* ── Şifrə göstər/gizlət ── */
  var pwToggle = document.getElementById('pwToggle');
  var pwInput = document.getElementById('admin-password');
  if (pwToggle && pwInput) {
    pwToggle.addEventListener('click', function () {
      pwInput.type = pwInput.type === 'password' ? 'text' : 'password';
    });
  }

  /* ── "/" klaviatura qısayolu ── */
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
      if (search) { e.preventDefault(); showTab('brands'); search.focus(); }
    }
  });
})();
</script>
<?php endif; ?>
<style>
#skyNavFade{position:fixed;inset:0;background:#080b12;opacity:0;pointer-events:none;transition:opacity .18s ease;z-index:99999}
#skyNavFade.is-on{opacity:1;pointer-events:all}
</style>
<div id="skyNavFade" aria-hidden="true"></div>
<script>
(function () {
  var fade = document.getElementById('skyNavFade');
  if (!fade) return;
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-sky-nav]') : null;
    if (!a) return;
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;
    e.preventDefault();
    fade.classList.add('is-on');
    setTimeout(function () { window.location.href = href; }, 170);
  });
  window.addEventListener('pageshow', function () { fade.classList.remove('is-on'); });
})();
</script>
<?php if ($loggedIn): ?>
<script>
(function () {
  'use strict';
  var max = 200;
  function count(v) { return Array.from(String(v || '')).length; }
  var el = document.querySelector('[data-fb-admin-input]');
  if (!el) { return; }
  var counter = document.getElementById(el.getAttribute('data-fb-admin-input'));
  var overMsg = el.getAttribute('data-fb-over') || 'Max 200';
  function update() {
    var n = count(el.value);
    if (counter) {
      counter.textContent = n + '/' + max;
      counter.classList.toggle('is-over', n > max);
    }
    el.setCustomValidity(n > max ? overMsg : '');
  }
  el.addEventListener('input', update);
  update();
  var form = el.closest('form');
  if (form) {
    form.addEventListener('submit', function (ev) {
      if (count(el.value) > max) {
        ev.preventDefault();
        el.setCustomValidity(overMsg);
        if (typeof el.reportValidity === 'function') { el.reportValidity(); }
        el.focus();
      }
    });
  }
})();
</script>
<?php endif; ?>
</body>
</html>
