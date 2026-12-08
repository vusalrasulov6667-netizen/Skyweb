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

function sky_admin_redirect(string $to = 'index.php'): void {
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

/* Loqo upload / silmə və URL təmizləmə funksiyaları `config/partners.php`-dədir
   (footer-daxili idarəetmə ilə ortaq istifadə üçün). */

/* ───────────────────────── POST əməliyyatları ───────────────────────── */

$editId = trim((string) ($_GET['edit'] ?? ''));
$currentAdmin = $_SESSION['user']['fullname'] ?? 'vusal';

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
                sky_admin_redirect($index !== null ? 'index.php?edit=' . rawurlencode($id) : 'index.php');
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
                sky_admin_redirect($index !== null ? 'index.php?edit=' . rawurlencode($id) : 'index.php');
            }

            $url = sky_partners_clean_url($urlInput);
            if ($url === null) {
                sky_admin_flash('error', sky_partner_msg('partner_flash_url', 'Vebsayt ünvanı düzgün deyil. Nümunə: https://brend.az'));
                sky_admin_redirect($index !== null ? 'index.php?edit=' . rawurlencode($id) : 'index.php');
            }

            if ($index !== null) {
                // Ownership yoxlaması: yalnız sahibi redaktə edə bilər
                if (!empty($data['items'][$index]['owner']) && $data['items'][$index]['owner'] !== $currentAdmin) {
                    sky_admin_flash('error', sky_partner_msg('admin_flash_no_edit_right', 'Bu brendni redaktə etmək hüququnuz yoxdur.'));
                    sky_admin_redirect();
                }
                $data['items'][$index]['name']    = $name;
                $data['items'][$index]['logo']    = $logo;
                $data['items'][$index]['url']     = $url;
                $data['items'][$index]['owner']   = $_SESSION['user']['fullname'] ?? 'vusal';
                $data['items'][$index]['visible'] = $itemVisible;
                $message = sky_partner_msg('admin_flash_updated', 'Brend yeniləndi.');
            } else {
                $data['items'][] = [
                    'id'      => sky_partner_new_id(),
                    'name'    => $name,
                    'logo'    => $logo,
                    'url'     => $url,
                    'owner'   => $_SESSION['user']['fullname'] ?? 'vusal',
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
            if ($itemToDelete && !empty($itemToDelete['owner']) && $itemToDelete['owner'] !== $currentAdmin) {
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

        /* ── Tək brendin görünürlüyü ─────────────────────── */
        case 'toggle_partner':
            $id   = trim((string) ($_POST['id'] ?? ''));
            $data = sky_partners_load();
            $state = null;
            $itemIndex = null;

            foreach ($data['items'] as $i => $item) {
                if ($item['id'] === $id && $id !== '') {
                    // Ownership yoxlaması
                    if (!empty($item['owner']) && $item['owner'] !== $currentAdmin) {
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
            if (!empty($itemOwner) && $itemOwner !== $currentAdmin) {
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

        default:
            sky_admin_flash('error', sky_partner_msg('partner_flash_unknown', 'Naməlum əməliyyat.'));
            sky_admin_redirect();
    }
}

/* ───────────────────────── Vəziyyət ───────────────────────── */

$flash    = sky_admin_take_flash();
$loggedIn = sky_admin_is_logged_in();

if ($loggedIn) {
    sky_admin_touch();
}

$store        = $loggedIn ? sky_partners_load() : sky_partners_defaults();
$currentAdmin = $_SESSION['user']['fullname'] ?? 'vusal';
$allItems     = $store['items'];
// Admin yalnız özünə aid brendləri görə / idarə edə bilər (owner filtresi)
$items = array_values(array_filter($allItems, function ($item) use ($currentAdmin) {
    return empty($item['owner']) || $item['owner'] === $currentAdmin;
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
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sky.css?v=<?= sky_asset_ver('assets/css/sky.css') ?>">
<?= render_i18n_script() ?>
<script src="../assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='6 10 62 76'%3E%3Cdefs%3E%3ClinearGradient id='skySGradFav' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%2338bdf8'/%3E%3Cstop offset='100%25' stop-color='%230284c7'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z' fill='url(%23skySGradFav)'/%3E%3C/svg%3E">
<style>
  :root{
    --admin-bg:#0b1020;
    --admin-panel:rgba(20,26,48,.82);
    --admin-border:rgba(148,163,184,.16);
    --admin-border-hover:rgba(34,211,238,.35);
    --admin-text:#eef2ff;
    --admin-muted:#98a2b8;
    --admin-neon-cyan:#22d3ee;
    --admin-neon-amber:#f59e0b;
    --admin-radius:20px;
    --font-main:'Outfit',system-ui,sans-serif;
  }
  *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
  body{
    font-family:var(--font-main);
    color:var(--admin-text);
    min-height:100vh;
    line-height:1.55;
    background:
      radial-gradient(900px 520px at 12% -8%,rgba(34,211,238,.10),transparent 60%),
      radial-gradient(760px 500px at 92% 8%,rgba(139,92,246,.12),transparent 60%),
      linear-gradient(160deg,#0b1020 0%,#121a2e 45%,#17213a 100%);
    background-attachment:fixed;
    padding:1.25rem 1rem 3rem;
  }
  a{color:var(--admin-neon-cyan);text-decoration:none}
  a:hover{color:#67e8f9}
  img{max-width:100%;display:block}
  .wrap{max-width:1120px;margin:0 auto;padding:0 1rem}

  /* ── Topbar ── */
  .admin-topbar{
    display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;
    margin-bottom:2rem;
  }
  .admin-brand{
    display:flex;align-items:center;gap:.75rem;
  }
  .admin-brand-mark{
    width:44px;height:44px;border-radius:14px;flex:0 0 auto;
    background:linear-gradient(135deg,var(--admin-neon-cyan),#8b5cf6);
    display:grid;place-items:center;color:#00231f;font-weight:900;font-size:1.1rem;
    box-shadow:0 0 20px rgba(34,211,238,.4);
  }
  .admin-brand-txt b{display:block;font-size:1.05rem;letter-spacing:.2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .admin-brand-txt span{display:block;font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:1.4px}
  .admin-topbar-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
  .admin-lang-switch{display:inline-flex;gap:.2rem;border:1px solid var(--admin-border);border-radius:10px;padding:.15rem;background:rgba(0,0,0,.2)}
  .admin-lang-link{padding:.25rem .45rem;border-radius:7px;font-size:.7rem;font-weight:800;color:var(--admin-muted);text-decoration:none;letter-spacing:.4px}
  .admin-lang-link:hover{color:var(--admin-text);background:rgba(34,211,238,.10)}
  .admin-lang-link.is-active{color:#00231f;background:var(--admin-neon-cyan)}

  /* ── Buttons ── */
  .admin-btn{
    display:inline-flex;align-items:center;justify-content:center;gap:.4rem;
    padding:.6rem 1.1rem;border-radius:12px;border:1px solid var(--admin-border);
    background:rgba(255,255,255,.04);color:var(--admin-text);font:inherit;font-size:.85rem;font-weight:700;
    cursor:pointer;transition:all .25s ease;text-decoration:none;white-space:nowrap
  }
  .admin-btn:hover{border-color:var(--admin-border-hover);background:rgba(34,211,238,.08);transform:translateY(-2px)}
  .admin-btn-primary{
    background:linear-gradient(135deg,var(--admin-neon-cyan),#8b5cf6);color:#00231f;border-color:transparent
  }
  .admin-btn-primary:hover{filter:brightness(1.05);color:#00231f;transform:translateY(-2px)}
  .admin-btn-danger{color:#ffb4b4;border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08)}
  .admin-btn-danger:hover{background:rgba(239,68,68,.16);border-color:rgba(239,68,68,.55);transform:translateY(-2px)}
  .admin-btn-sm{padding:.35rem .7rem;font-size:.78rem;border-radius:8px}
  .admin-btn[disabled]{opacity:.45;cursor:not-allowed}

  /* ── Cards ── */
  .admin-card{
    background:var(--admin-panel);
    border:1px solid var(--admin-border);
    border-radius:var(--admin-radius);
    padding:1.5rem;
    margin-bottom:1.5rem;
    backdrop-filter:blur(16px);
    -webkit-backdrop-filter:blur(16px);
    transition:all .3s ease
  }
  .admin-card:hover{border-color:var(--admin-border-hover)}
  .admin-card-head{
    display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;
    margin-bottom:1rem
  }
  .admin-card-title{font-size:1rem;font-weight:800;letter-spacing:.2px}
  .admin-card-sub{font-size:.8rem;color:var(--admin-muted);margin-top:.15rem}
  .admin-muted{color:var(--admin-muted);font-size:.8rem}
  .admin-hr{height:1px;background:var(--admin-border);margin:1rem 0;border:0}

  /* ── Flash ── */
  .admin-flash{
    border-radius:12px;padding:.85rem 1rem;font-size:.85rem;margin-bottom:.8rem;
    border:1px solid var(--admin-border);background:rgba(255,255,255,.03);
    display:flex;gap:.6rem;align-items:flex-start
  }
  .admin-flash b{font-weight:800}
  .admin-flash.success{border-color:rgba(16,185,129,.4);background:rgba(16,185,129,.10)}
  .admin-flash.warning{border-color:rgba(245,158,11,.4);background:rgba(245,158,11,.10)}
  .admin-flash.error{border-color:rgba(239,68,68,.4);background:rgba(239,68,68,.10)}

  /* ── Visibility banner ── */
  .admin-status{
    display:flex;align-items:center;gap:.75rem
  }
  .admin-dot{width:10px;height:10px;border-radius:50%;box-shadow:0 0 0 4px rgba(255,255,255,.04)}
  .admin-dot.on{background:#10b981;box-shadow:0 0 14px rgba(16,185,129,.8)}
  .admin-dot.off{background:#ef4444;box-shadow:0 0 14px rgba(239,68,68,.7)}
  .admin-status-title{font-size:.95rem;font-weight:800}
  .admin-status-desc{font-size:.78rem;color:var(--admin-muted);margin-top:.2rem}

  /* ── Forms ── */
  .admin-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
  .admin-field{display:flex;flex-direction:column;gap:.4rem;min-width:0}
  .admin-field label{font-size:.8rem;font-weight:700;color:var(--admin-muted)}
  .admin-field input[type=text],
  .admin-field input[type=url],
  .admin-field input[type=password],
  .admin-field input[type=file]{
    width:100%;padding:.7rem .85rem;border-radius:10px;border:1px solid var(--admin-border);
    background:rgba(0,0,0,.3);color:var(--admin-text);font:inherit;font-size:.9rem;min-width:0
  }
  .admin-field input:focus-visible{outline:2px solid var(--admin-neon-cyan);outline-offset:1px;border-color:var(--admin-neon-cyan)}
  .admin-check{display:flex;align-items:center;gap:.5rem;font-size:.85rem;color:var(--admin-muted)}
  .admin-check input{width:17px;height:17px;accent-color:var(--admin-neon-cyan)}
  .admin-form-actions{display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem}
  .admin-hint{font-size:.75rem;color:var(--admin-muted)}

  /* ── List ── */
  .admin-list{display:flex;flex-direction:column;gap:.7rem}
  .admin-row{
    display:grid;grid-template-columns:auto 1fr auto;gap:1rem;align-items:center;
    padding:.85rem 1rem;border:1px solid var(--admin-border);border-radius:14px;
    background:rgba(255,255,255,.02);min-width:0;transition:all .25s ease
  }
  .admin-row:hover{border-color:var(--admin-border-hover);background:rgba(34,211,238,.04)}
  .admin-row.is-off{opacity:.6}
  .admin-thumb{
    width:52px;height:40px;border-radius:10px;display:grid;place-items:center;
    flex:0 0 auto;background:rgba(255,255,255,.06);border:1px solid var(--admin-border);overflow:hidden
  }
  .admin-thumb img{max-width:100%;max-height:100%;object-fit:contain;padding:3px}
  .admin-initials{font-family:var(--font-main);font-weight:900;font-size:.9rem;color:var(--admin-neon-cyan)}
  .admin-row-main{min-width:0}
  .admin-row-name{font-weight:800;font-size:.9rem;overflow-wrap:anywhere}
  .admin-row-meta{font-size:.75rem;color:var(--admin-muted);overflow-wrap:anywhere}
  .admin-row-actions{display:flex;gap:.35rem;flex-wrap:wrap;justify-content:flex-end}
  .admin-badge{
    display:inline-flex;align-items:center;gap:.3rem;font-size:.68rem;font-weight:800;
    padding:.12rem .5rem;border-radius:999px;border:1px solid var(--admin-border);color:var(--admin-muted);
    text-transform:uppercase;letter-spacing:.6px
  }
  .admin-badge.on{border-color:rgba(16,185,129,.45);color:#8ff0c8;background:rgba(16,185,129,.10)}
  .admin-badge.off{border-color:rgba(239,68,68,.35);color:#ffb4b4;background:rgba(239,68,68,.08)}
  .admin-empty{
    border:1px dashed var(--admin-border);border-radius:14px;padding:2rem 1rem;
    text-align:center;color:var(--admin-muted);font-size:.9rem
  }

  /* ── Login ── */
  .admin-login-wrap{max-width:460px;margin:10vh auto 0}
  .admin-login-title{font-size:1.5rem;font-weight:800;margin-bottom:.25rem}
  .admin-login-sub{font-size:.85rem;color:var(--admin-muted);margin-bottom:1.5rem}
  .admin-login-note{margin-top:1rem;font-size:.78rem;color:var(--admin-muted);
    border-top:1px solid var(--admin-border);padding-top:1rem;line-height:1.7}
  .admin-login-note code{font-family:'JetBrains Mono',ui-monospace,monospace;color:var(--admin-muted);
    background:rgba(0,0,0,.3);padding:.1rem .4rem;border-radius:6px}

  /* ── Responsive ── */
  @media (max-width:768px){
    .admin-grid-2{grid-template-columns:1fr}
    .admin-row{grid-template-columns:auto 1fr;align-items:start}
    .admin-row-actions{grid-column:1/-1;justify-content:flex-start;margin-top:.75rem}
    .admin-card{padding:1.1rem}
    .admin-topbar{gap:.6rem}
  }

  /* ── Page transition ── */
  @keyframes adminFadeIn{
    from{opacity:0;transform:translateY(10px)}
    to{opacity:1;transform:translateY(0)}
  }
  .admin-card{animation:adminFadeIn .45s ease both}
</style>
</head>
<body>
<div class="wrap">

<?php if (!$loggedIn): ?>

  <!-- ══════════ GİRİŞ ══════════ -->
  <div class="admin-login-wrap">
    <div class="admin-topbar">
      <div class="admin-brand">
        <div class="admin-brand-mark">SA</div>
        <div class="admin-brand-txt">
          <b><?= e(SITE_NAME) ?></b>
          <span data-i18n="admin_page_title"><?= e(__('admin_page_title', 'Admin Panel')) ?></span>
        </div>
      </div>
      <div class="admin-topbar-actions">
        <?= sky_admin_lang_links() ?>
        <a class="admin-btn admin-btn-sm" href="../index.php" data-i18n="admin_back_site"><?= e(__('admin_back_site', '← Sayta qayıt')) ?></a>
      </div>
    </div>

    <?php foreach ($flash as $f): ?>
      <div class="admin-flash admin-flash-<?= e((string) $f['type']) ?>"><?= e((string) $f['message']) ?></div>
    <?php endforeach; ?>

    <?php if (sky_admin_is_locked()): ?>
      <div class="admin-flash admin-flash-warning"><?= e(sky_partner_msg('admin_locked_notice', 'Çox sayda uğursuz cəhd. {minutes} dəqiqə sonra yenidən cəhd edin.', ['minutes' => (int) ceil(sky_admin_lock_seconds_left() / 60)])) ?></div>
    <?php endif; ?>

    <div class="admin-card">
      <div class="admin-login-title" data-i18n="admin_login_title"><?= e(__('admin_login_title', 'Panelə giriş')) ?></div>
      <div class="admin-login-sub" data-i18n="admin_login_sub"><?= e(__('admin_login_sub', 'Bu bölmə yalnız administrator üçündür.')) ?></div>

      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="login">

        <div class="admin-field" style="margin-bottom:.8rem">
          <label for="admin-username" data-i18n="admin_username"><?= e(__('admin_username', 'İstifadəçi adı')) ?></label>
          <input type="text" id="admin-username" name="username" required maxlength="60" autocapitalize="none" autocomplete="username">
        </div>

        <div class="admin-field" style="margin-bottom:1rem">
          <label for="admin-password" data-i18n="admin_password"><?= e(__('admin_password', 'Şifrə')) ?></label>
          <input type="password" id="admin-password" name="password" required autocomplete="current-password">
        </div>

        <button type="submit" class="admin-btn admin-btn-primary" style="width:100%"
            <?= sky_admin_is_locked() ? 'disabled' : '' ?>>
          <?= e(__('admin_login_btn', 'Daxil ol')) ?>
        </button>
      </form>

      <div class="admin-login-note">
        <span data-i18n="admin_login_note1"><?= e(__('admin_login_note1', 'İlk girişdən sonra «Şifrəni dəyiş» bölməsindən dərhal yeni şifrə təyin edin.')) ?></span><br>
        <span data-i18n="admin_login_note2"><?= e(__('admin_login_note2', 'Giriş məlumatları layihə sənədində göstərilib.')) ?></span>
      </div>
    </div>
  </div>

<?php else: ?>

  <!-- ══════════ PANEL ══════════ -->
  <div class="admin-topbar">
    <div class="admin-brand">
      <div class="admin-brand-mark">SA</div>
      <div class="admin-brand-txt">
        <b><?= e(SITE_NAME) ?></b>
        <span data-i18n="admin_page_title"><?= e(__('admin_page_title', 'Admin Panel')) ?></span>
      </div>
    </div>
    <div class="admin-topbar-actions">
      <a class="admin-btn admin-btn-sm" href="../index.php#partners" target="_blank" rel="noopener" data-i18n="admin_view_section"><?= e(__('admin_view_section', 'Saytda bölmə ↗')) ?></a>
      <a class="admin-btn admin-btn-sm" href="../index.php" data-i18n="admin_go_site"><?= e(__('admin_go_site', 'Sayta keç')) ?></a>
      <?= sky_admin_lang_links() ?>
      <form method="post" style="display:inline">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="admin-btn admin-btn-sm admin-btn-danger" data-i18n="admin_logout"><?= e(__('admin_logout', 'Çıxış')) ?></button>
      </form>
    </div>
  </div>

  <?php foreach ($flash as $f): ?>
    <div class="admin-flash admin-flash-<?= e((string) $f['type']) ?>"><?= e((string) $f['message']) ?></div>
  <?php endforeach; ?>

  <?php if (sky_admin_password_hash() === defined('SKY_ADMIN_DEFAULT_HASH') ? SKY_ADMIN_DEFAULT_HASH : ''): ?>
    <div class="admin-flash admin-flash-warning">
      <span>⚠</span><span data-i18n="admin_default_pw_warning"><?= e(__('admin_default_pw_warning', '⚠ Default admin şifrəsi hələ də aktivdir. Təhlükəsizlik üçün «Şifrəni dəyiş» bölməsindən dərhal dəyişin.')) ?></span>
    </div>
  <?php endif; ?>

  <!-- ── Görünürlük ── -->
  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <div class="admin-card-title" data-i18n="admin_section_title"><?= e(__('admin_section_title', '«Əməkdaşlıq Etdiyimiz Brendlər» bölməsi')) ?></div>
        <div class="admin-card-sub"><?= e($sectionOn ? __('admin_visible', 'GÖRÜNÜR') : __('admin_hidden', 'GİZLİ')) ?> · <?= (int) $activeCount ?> <?= e(__('admin_brands_word', 'brend')) ?> · <span data-i18n="admin_last_change"><?= e(__('admin_last_change', 'Son dəyişiklik:')) ?></span> <?= e(date('d.m.Y H:i', strtotime($updatedAt) ?: time())) ?></div>
      </div>
      <div class="admin-status">
        <span class="admin-dot <?= $sectionOn ? 'on' : 'off' ?>" aria-hidden="true"></span>
        <div style="min-width:0">
          <div class="admin-status-title" data-i18n="<?= $sectionOn ? 'admin_on_site_visible' : 'admin_on_site_hidden' ?>"><?= e($sectionOn ? __('admin_on_site_visible', 'Saytda görünür') : __('admin_on_site_hidden', 'Saytda gizli')) ?></div>
          <div class="admin-status-desc">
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
    <div class="admin-hr"></div>
    <div class="admin-form-actions">
      <form method="post" style="display:inline">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="toggle_section">
        <input type="hidden" name="visible" value="<?= $sectionOn ? '0' : '1' ?>">
        <button type="submit" class="admin-btn <?= $sectionOn ? '' : 'admin-btn-primary' ?>" data-i18n="<?= $sectionOn ? 'partner_admin_hide' : 'partner_admin_show' ?>">
          <?= e($sectionOn ? __('partner_admin_hide', 'Saytda gizlət') : __('partner_admin_show', 'Saytda göstər')) ?>
        </button>
      </form>
    </div>
  </div>

  <!-- ── Brend əlavə / redaktə ── -->
  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <div class="admin-card-title" data-i18n="<?= $editItem !== null ? 'admin_edit_brand' : 'admin_add_new_brand' ?>"><?= e($editItem !== null ? __('admin_edit_brand', 'Brendi redaktə et') : __('admin_add_new_brand', 'Yeni brend əlavə et')) ?></div>
        <div class="admin-card-sub" data-i18n="admin_brand_form_sub"><?= e(__('admin_brand_form_sub', 'Ad, loqo (PNG/JPG/WEBP/GIF, maks. 3 MB) və istəyə bağlı vebsayt linki.')) ?></div>
      </div>
      <?php if ($editItem !== null): ?>
        <a class="admin-btn admin-btn-sm" href="index.php" data-i18n="admin_new_brand_link"><?= e(__('admin_new_brand_link', 'Yeni brend')) ?></a>
      <?php endif; ?>
    </div>

    <?php if ($editItem === null && count($items) >= 60): ?>
      <div class="admin-flash admin-flash-warning" data-i18n="partner_flash_max"><?= e(__('partner_flash_max', 'Maksimum 60 brendə çatdınız. Yeni əlavə etmək üçün birini silin.')) ?></div>
    <? else: ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_partner">
      <input type="hidden" name="id" value="<?= e((string) ($editItem['id'] ?? '')) ?>">

      <div class="admin-grid-2">
        <div class="admin-field">
          <label for="admin-name" data-i18n="partner_admin_name"><?= e(__('partner_admin_name', 'Brend adı')) ?></label>
          <input type="text" id="admin-name" name="name" maxlength="120"
                 value="<?= e((string) ($editItem['name'] ?? '')) ?>"
                 placeholder="<?= e(__('partner_admin_name_ph', 'Məs: Bravo Supermarket')) ?>" data-i18n-placeholder="partner_admin_name_ph">
        </div>

        <div class="admin-field">
          <label for="admin-url" data-i18n="partner_admin_site"><?= e(__('partner_admin_site', 'Vebsayt (istəyə bağlı)')) ?></label>
          <input type="url" id="admin-url" name="url" maxlength="300"
                 value="<?= e((string) ($editItem['url'] ?? '')) ?>"
                 placeholder="https://brend.az">
        </div>

        <div class="admin-field">
          <label for="admin-logo" data-i18n="admin_upload_logo"><?= e(__('admin_upload_logo', 'Loqo yüklə')) ?></label>
          <input type="file" id="admin-logo" name="logo" accept="image/png,image/jpeg,image/webp,image/gif">
          <span class="admin-hint" data-i18n="admin_logo_hint"><?= e(__('admin_logo_hint', 'Kvadrat və ya enli loqo daha yaxşı görünür.')) ?></span>

          <?php if (!empty($editItem['logo'])): ?>
            <div style="margin-top:.6rem;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap">
              <img src="../<?= e(sky_partner_logo_url((string) $editItem['logo'])) ?>" alt="" style="height:36px;width:auto;border-radius:8px;background:rgba(255,255,255,.06);padding:3px">
              <label class="admin-check">
                <input type="checkbox" name="remove_logo" value="1">
                <span data-i18n="admin_remove_logo"><?= e(__('admin_remove_logo', 'Loqonu sil')) ?></span>
              </label>
            </div>
          <?php endif; ?>
        </div>

        <div class="admin-field" style="justify-content:flex-end">
          <label class="admin-check" style="margin-bottom:.4rem">
            <input type="checkbox" name="item_visible" value="1"
              <?= ($editItem === null || !empty($editItem['visible'])) ? 'checked' : '' ?>>
            <span data-i18n="admin_brand_visible_check"><?= e(__('admin_brand_visible_check', 'Bu brend saytda görünsün')) ?></span>
          </label>
          <span class="admin-hint" data-i18n="admin_auto_open_hint"><?= e(__('admin_auto_open_hint', 'Görünən edildikdə bölmə də avtomatik açılır.')) ?></span>
        </div>
      </div>

      <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn-primary">
          <?= e($editItem !== null ? __('admin_save_changes', 'Dəyişiklikləri saxla') : __('partner_admin_add_btn', 'Brendi əlavə et')) ?>
        </button>
        <?php if ($editItem !== null): ?>
          <a class="admin-btn" href="index.php" data-i18n="admin_cancel"><?= e(__('admin_cancel', 'Ləğv et')) ?></a>
        <?php endif; ?>
      </div>
    </form>
    <?php endif; ?>
  </div>

  <!-- ── Brend siyahısı ── -->
  <div class="admin-card">
    <div class="admin-card-head">
      <div>
        <div class="admin-card-title"><span data-i18n="admin_brands_title"><?= e(__('admin_brands_title', 'Brendlər')) ?></span> (<?= count($items) ?>)</div>
        <div class="admin-card-sub"><span data-i18n="admin_public_count"><?= e(__('admin_public_count', 'Saytda görünən:')) ?></span> <?= (int) $publicCount ?> <?= $sectionOn ? '' : '<span data-i18n="admin_section_hidden_zero">' . e(__('admin_section_hidden_zero', '— bölmə gizli olduğu üçün 0')) . '</span>' ?></div>
      </div>
      <div class="admin-muted mono">data/partners.json</div>
    </div>

    <?php if (!$items): ?>
      <div class="admin-empty">
        <span data-i18n="admin_empty_brands"><?= e(__('admin_empty_brands', 'Hələ brend yoxdur. Yuxarıdakı forma ilə ilk brendi əlavə edin.')) ?></span><br>
        <span class="admin-muted" data-i18n="admin_empty_hint"><?= e(__('admin_empty_hint', 'Bölmə saytda yalnız o zaman görünəcək ki, görünürlük aktiv olsun və ən azı 1 aktiv brend olsun.')) ?></span>
      </div>
    <? else: ?>
      <div class="admin-list">
        <?php foreach ($items as $i => $item): ?>
          <div class="admin-row <?= empty($item['visible']) ? 'is-off' : '' ?>">
            <div class="admin-thumb">
              <?php if (!empty($item['logo'])): ?>
                <img src="../<?= e(sky_partner_logo_url((string) $item['logo'])) ?>" alt="">
              <? else: ?>
                <span class="admin-initials"><?= e(sky_partner_initials((string) $item['name'])) ?></span>
              <?php endif; ?>
            </div>

            <div class="admin-row-main">
              <div class="admin-row-name"><?= e((string) $item['name']) ?></div>
              <div class="admin-row-meta">
                <?php if (!empty($item['url'])): ?>
                  <?= e((string) $item['url']) ?>
                <? else: ?>
                  <span class="admin-muted" data-i18n="admin_no_link"><?= e(__('admin_no_link', 'link yoxdur')) ?></span>
                <?php endif; ?>
              </div>
              <div style="margin-top:.35rem">
                <span class="admin-badge <?= !empty($item['visible']) ? 'on' : 'off' ?>">
                  <?= e(!empty($item['visible']) ? __('admin_active', 'aktiv') : __('partner_admin_hidden_badge', 'gizli')) ?>
                </span>
                <?php if (!empty($item['owner'])): ?>
                  <span class="admin-badge" style="font-size:.62rem;background:rgba(139,92,246,.12);border-color:rgba(139,92,246,.3);color:#c084fc;">
                    <?= e(__('admin_owner', 'Sahib:') . ' ' . $item['owner']) ?>
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div class="admin-row-actions">
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="move_partner">
                <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                <input type="hidden" name="dir" value="up">
                <button type="submit" class="admin-btn admin-btn-sm" title="<?= e(__('admin_move_up', 'Yuxarı')) ?>" <?= $i === 0 ? 'disabled' : '' ?>>↑</button>
              </form>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="move_partner">
                <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                <input type="hidden" name="dir" value="down">
                <button type="submit" class="admin-btn admin-btn-sm" title="<?= e(__('admin_move_down', 'Aşağı')) ?>" <?= $i === count($items) - 1 ? 'disabled' : '' ?>>↓</button>
              </form>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle_partner">
                <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                <button type="submit" class="admin-btn admin-btn-sm" data-i18n="<?= !empty($item['visible']) ? 'partner_admin_hide_short' : 'partner_admin_show_short' ?>"><?= e(!empty($item['visible']) ? __('partner_admin_hide_short', 'Gizlət') : __('partner_admin_show_short', 'Göstər')) ?></button>
              </form>
              <a class="admin-btn admin-btn-sm" href="index.php?edit=<?= e(urlencode((string) $item['id'])) ?>" data-i18n="admin_edit"><?= e(__('admin_edit', 'Redaktə')) ?></a>
              <form method="post" onsubmit="return confirm('<?= e(__('admin_delete_confirm', 'Bu brend silinsin?')) ?>');" style="display:inline">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_partner">
                <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
                <button type="submit" class="admin-btn admin-btn-sm admin-btn-danger" data-i18n="partner_admin_delete"><?= e(__('partner_admin_delete', 'Sil')) ?></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- ── Şifrə ── -->
  <div class="admin-card">
    <details style="cursor:pointer">
      <summary style="font-weight:800;color:var(--admin-neon-cyan);font-size:.9rem;list-style:none" data-i18n="admin_change_password"><?= e(__('admin_change_password', '⚙️ Şifrəni dəyiş')) ?></summary>
      <form method="post" style="margin-top:.9rem">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="change_password">

        <div class="admin-grid-2">
          <div class="admin-field">
            <label for="admin-current-password" data-i18n="admin_current_password"><?= e(__('admin_current_password', 'Cari şifrə')) ?></label>
            <input type="password" id="admin-current-password" name="current_password" required autocomplete="current-password">
          </div>
          <div class="admin-field">
            <label for="admin-new-password" data-i18n="admin_new_password"><?= e(__('admin_new_password', 'Yeni şifrə (min. 8 simvol)')) ?></label>
            <input type="password" id="admin-new-password" name="new_password" required minlength="8" autocomplete="new-password">
          </div>
          <div class="admin-field">
            <label for="admin-repeat-password" data-i18n="admin_repeat_password"><?= e(__('admin_repeat_password', 'Yeni şifrə (təkrar)')) ?></label>
            <input type="password" id="admin-repeat-password" name="repeat_password" required minlength="8" autocomplete="new-password">
          </div>
        </div>

        <div class="admin-form-actions">
          <button type="submit" class="admin-btn admin-btn-primary" data-i18n="admin_update_password"><?= e(__('admin_update_password', 'Şifrəni yenilə')) ?></button>
        </div>
      </form>
    </details>
  </div>

  <p class="admin-muted" style="text-align:center;margin-top:2rem">
    <?= e(SITE_NAME) ?> · <span data-i18n="admin_page_title"><?= e(__('admin_page_title', 'Admin Panel')) ?></span> · <span data-i18n="admin_footer_note"><?= e(__('admin_footer_note', 'Bölmə publik saytda default olaraq gizlidir.')) ?></span>
  </p>

<?php endif; ?>

</div>
</body>
</html>
