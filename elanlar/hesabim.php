<?php
/**
 * SkyWeb Satış Elanları — user dashboard (ads, favorites, messages, store)
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$user = el_require_login();
$pdo = el_db();
$userId = (int) $user['id'];

/* ---------- POST actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = el_url('hesabim.php');
    $backPost = (string) ($_POST['back'] ?? '');
    if ($backPost !== '' && str_starts_with($backPost, rtrim(SITE_URL, '/') . '/')) {
        $back = $backPost;
    }
    $action = (string) ($_POST['action'] ?? '');
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        el_flash('error', 'Təhlükəsizlik xətası. Yenidən cəhd edin.');
        header('Location: ' . $back);
        exit;
    }
    $adId = (int) ($_POST['ad_id'] ?? 0);
    $isOwner = false;
    if ($adId > 0) {
        $st = $pdo->prepare('SELECT id, user_id, status FROM sky_ads WHERE id = ? LIMIT 1');
        $st->execute([$adId]);
        $row = $st->fetch();
        $isOwner = $row && ((int) $row['user_id'] === $userId || el_is_admin($user));
    }

    try {
        if ($action === 'mark_sold' && $isOwner) {
            $pdo->prepare("UPDATE sky_ads SET status = 'sold', sold_at = ?, updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $adId]);
            el_flash('success', 'Elan satıldı kimi qeyd olundu.');
        } elseif ($action === 'renew' && $isOwner) {
            $pdo->prepare("UPDATE sky_ads SET status = 'active', sold_at = NULL, updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $adId]);
            el_flash('success', 'Elan yenidən aktiv edildi.');
        } elseif ($action === 'archive' && $isOwner) {
            $pdo->prepare("UPDATE sky_ads SET status = 'archived', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $adId]);
            el_flash('success', 'Elan arxivə salındı.');
        } elseif ($action === 'delete' && $isOwner) {
            $pdo->prepare("UPDATE sky_ads SET status = 'deleted', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $adId]);
            $pdo->prepare('DELETE FROM sky_favorites WHERE ad_id = ?')->execute([$adId]);
            el_flash('success', 'Elan silindi.');
        } elseif ($action === 'remove_favorite') {
            $pdo->prepare('DELETE FROM sky_favorites WHERE user_id = ? AND ad_id = ?')->execute([$userId, $adId]);
            el_flash('success', 'Elan seçilmişlərdən çıxarıldı.');
            $back = el_url('hesabim.php?tab=favorites');
        } elseif ($action === 'remove_store' && el_user_store($userId)) {
            $store = el_user_store($userId);
            $pdo->prepare('UPDATE sky_ads SET store_id = NULL WHERE store_id = ?')->execute([(int) $store['id']]);
            $pdo->prepare('DELETE FROM sky_stores WHERE id = ?')->execute([(int) $store['id']]);
            el_flash('success', 'Mağaza silindi.');
            $back = el_url('hesabim.php?tab=store');
        }
    } catch (Throwable $e) {
        error_log('[elanlar/account] ' . $e->getMessage());
        el_flash('error', 'Əməliyyatı yerinə yetirmək mümkün olmadı.');
    }
    header('Location: ' . $back);
    exit;
}

$tab = (string) ($_GET['tab'] ?? 'ads');
if (!in_array($tab, ['ads', 'favorites', 'messages', 'store'], true)) {
    $tab = 'ads';
}

$stats = ['active' => 0, 'sold' => 0, 'favorites' => 0, 'unread' => 0];
try {
    $st = $pdo->prepare("SELECT status, COUNT(*) AS c FROM sky_ads WHERE user_id = ? AND status <> 'deleted' GROUP BY status");
    $st->execute([$userId]);
    foreach ($st->fetchAll() as $r) {
        if ($r['status'] === 'active') $stats['active'] = (int) $r['c'];
        if ($r['status'] === 'sold') $stats['sold'] = (int) $r['c'];
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM sky_favorites WHERE user_id = ?');
    $st->execute([$userId]);
    $stats['favorites'] = (int) $st->fetchColumn();
    $stats['unread'] = el_unread_messages($userId);
} catch (Throwable $e) {
    // ignore
}

$myAds = [];
$favorites = [];
$store = null;
try {
    if ($tab === 'ads') {
        $statusFilter = (string) ($_GET['status'] ?? '');
        $sql = "SELECT a.*, (SELECT COUNT(*) FROM sky_ad_images i WHERE i.ad_id = a.id) AS image_count,
                       s.name AS store_name
                FROM sky_ads a LEFT JOIN sky_stores s ON s.id = a.store_id
                WHERE a.user_id = ? AND a.status <> 'deleted'";
        $params = [$userId];
        if (in_array($statusFilter, ['active', 'sold', 'archived', 'pending', 'rejected'], true)) {
            $sql .= ' AND a.status = ?';
            $params[] = $statusFilter;
        }
        $sql .= ' ORDER BY a.created_at DESC, a.id DESC';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $myAds = $st->fetchAll();
    } elseif ($tab === 'favorites') {
        $st = $pdo->prepare("SELECT a.*, u.fullname AS seller_name,
                                    (SELECT COUNT(*) FROM sky_ad_images i WHERE i.ad_id = a.id) AS image_count
                             FROM sky_favorites f
                             JOIN sky_ads a ON a.id = f.ad_id
                             LEFT JOIN users u ON u.id = a.user_id
                             WHERE f.user_id = ? AND a.status IN ('active','sold')
                             ORDER BY f.created_at DESC");
        $st->execute([$userId]);
        $favorites = $st->fetchAll();
    } elseif ($tab === 'store') {
        $store = el_user_store($userId);
    }
} catch (Throwable $e) {
    // ignore
}
if ($myAds) {
    el_preload_ad_images($myAds);
}
if ($favorites) {
    el_preload_ad_images($favorites);
    el_preload_favorites($favorites, $userId);
}

$storeAdsCount = 0;
if ($store) {
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM sky_ads WHERE store_id = ? AND status = 'active'");
        $st->execute([(int) $store['id']]);
        $storeAdsCount = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        // ignore
    }
}

el_header('Hesabım', 'account');
?>

<div class="el-container">
  <div class="el-account-head">
    <span class="el-account-avatar" data-sky-no-translate><?= e(el_initials((string) ($user['fullname'] ?? 'User'))) ?></span>
    <div data-sky-no-translate>
      <h1><?= e((string) ($user['fullname'] ?? 'İstifadəçi')) ?></h1>
      <p><?= e((string) ($user['email'] ?? '')) ?><?= !empty($user['phone']) ? ' · ' . e((string) $user['phone']) : '' ?></p>
    </div>
    <a class="el-btn el-btn-accent" href="<?= e(el_url('yerlesdir.php')) ?>">+ Elan yerləşdir</a>
  </div>

  <div class="el-stats">
    <div class="el-stat"><strong><?= (int) $stats['active'] ?></strong><span>Aktiv elanlar</span></div>
    <div class="el-stat"><strong><?= (int) $stats['sold'] ?></strong><span>Satılan elanlar</span></div>
    <div class="el-stat"><strong><?= (int) $stats['favorites'] ?></strong><span>Seçilmişlər</span></div>
    <div class="el-stat"><strong><?= (int) $stats['unread'] ?></strong><span>Oxunmamış mesajlar</span></div>
  </div>

  <nav class="el-tabs" aria-label="Hesab bölmələri">
    <a href="<?= e(el_url('hesabim.php?tab=ads')) ?>" class="<?= $tab === 'ads' ? 'is-active' : '' ?>">Elanlarım</a>
    <a href="<?= e(el_url('hesabim.php?tab=favorites')) ?>" class="<?= $tab === 'favorites' ? 'is-active' : '' ?>">Seçilmişlər (<?= (int) $stats['favorites'] ?>)</a>
    <a href="<?= e(el_url('mesajlar.php')) ?>">Mesajlar<?= $stats['unread'] > 0 ? ' (' . (int) $stats['unread'] . ')' : '' ?></a>
    <a href="<?= e(el_url('hesabim.php?tab=store')) ?>" class="<?= $tab === 'store' ? 'is-active' : '' ?>">Mağazam</a>
  </nav>

  <?php if ($tab === 'ads'): ?>
    <?php
    $statusCounts = ['active' => 0, 'sold' => 0, 'archived' => 0, 'pending' => 0];
    try {
        $st = $pdo->prepare('SELECT status, COUNT(*) AS c FROM sky_ads WHERE user_id = ? GROUP BY status');
        $st->execute([$userId]);
        foreach ($st->fetchAll() as $r) $statusCounts[$r['status']] = (int) $r['c'];
    } catch (Throwable $e) {}
    $currentStatus = (string) ($_GET['status'] ?? '');
    ?>
    <div class="el-toolbar">
      <div class="el-subcats" style="margin-bottom:0;">
        <a href="<?= e(el_url('hesabim.php?tab=ads')) ?>" class="<?= $currentStatus === '' ? 'is-active' : '' ?>">Hamısı</a>
        <a href="<?= e(el_url('hesabim.php?tab=ads&status=active')) ?>" class="<?= $currentStatus === 'active' ? 'is-active' : '' ?>">Aktiv (<?= (int) ($statusCounts['active'] ?? 0) ?>)</a>
        <a href="<?= e(el_url('hesabim.php?tab=ads&status=sold')) ?>" class="<?= $currentStatus === 'sold' ? 'is-active' : '' ?>">Satıldı (<?= (int) ($statusCounts['sold'] ?? 0) ?>)</a>
        <a href="<?= e(el_url('hesabim.php?tab=ads&status=archived')) ?>" class="<?= $currentStatus === 'archived' ? 'is-active' : '' ?>">Arxiv (<?= (int) ($statusCounts['archived'] ?? 0) ?>)</a>
      </div>
    </div>

    <?php if ($myAds): ?>
      <div class="el-adlist">
        <?php foreach ($myAds as $ad): $img = el_ad_main_image($ad); $st = (string) $ad['status']; ?>
          <div class="el-adrow">
            <a class="el-adrow-thumb el-ph-<?= e((string) $ad['category']) ?>" href="<?= e(el_url('elan.php?id=' . (int) $ad['id'])) ?>">
              <?php if ($img): ?><img src="<?= e(el_upload_url($img)) ?>" alt="" loading="lazy"><?php else: ?><?= el_cat_icon((string) $ad['category']) ?><?php endif; ?>
            </a>
            <div style="min-width:0;">
              <a class="el-adrow-title" href="<?= e(el_url('elan.php?id=' . (int) $ad['id'])) ?>" data-sky-no-translate><?= e((string) $ad['title']) ?></a>
              <div class="el-adrow-meta">
                <span class="el-status el-status-<?= e($st) ?>"><?= e(el_status_label($st)) ?></span>
                <span><?= el_format_price($ad) ?></span>
                <span><?= e(el_cat_name((string) $ad['category'])) ?></span>
                <span><?= e(el_time_ago((string) $ad['created_at'])) ?></span>
                <span><?= (int) $ad['views'] ?> baxış</span>
              </div>
            </div>
            <div class="el-adrow-actions">
              <a class="el-btn el-btn-ghost el-btn-sm" href="<?= e(el_url('elan.php?id=' . (int) $ad['id'])) ?>">Bax</a>
              <a class="el-btn el-btn-ghost el-btn-sm" href="<?= e(el_url('redakte.php?id=' . (int) $ad['id'])) ?>">Redaktə</a>
              <?php if ($st === 'active'): ?>
                <form action="<?= e(el_url('hesabim.php')) ?>" method="post">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mark_sold">
                  <input type="hidden" name="ad_id" value="<?= (int) $ad['id'] ?>">
                  <button type="submit" class="el-btn el-btn-ghost el-btn-sm">Satıldı</button>
                </form>
                <form action="<?= e(el_url('hesabim.php')) ?>" method="post">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="archive">
                  <input type="hidden" name="ad_id" value="<?= (int) $ad['id'] ?>">
                  <button type="submit" class="el-btn el-btn-ghost el-btn-sm">Arxivlə</button>
                </form>
              <?php else: ?>
                <form action="<?= e(el_url('hesabim.php')) ?>" method="post">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="renew">
                  <input type="hidden" name="ad_id" value="<?= (int) $ad['id'] ?>">
                  <button type="submit" class="el-btn el-btn-ghost el-btn-sm">Aktiv et</button>
                </form>
              <?php endif; ?>
              <form action="<?= e(el_url('hesabim.php')) ?>" method="post" data-confirm="Elanı silmək istədiyinizə əminsiniz?">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="ad_id" value="<?= (int) $ad['id'] ?>">
                <button type="submit" class="el-btn el-btn-danger el-btn-sm">Sil</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="el-empty">
        <div class="el-empty-icon"><?= el_cat_icon('magazalar') ?></div>
        <h3>Elanınız yoxdur</h3>
        <p>İlk elanınızı yerləşdirin və satışa başlayın. Elan yerləşdirmək pulsuzdur.</p>
        <a class="el-btn el-btn-primary" href="<?= e(el_url('yerlesdir.php')) ?>">Elan yerləşdir</a>
      </div>
    <?php endif; ?>

  <?php elseif ($tab === 'favorites'): ?>
    <?php if ($favorites): ?>
      <div class="el-ads-grid">
        <?php foreach ($favorites as $ad): ?>
          <div>
            <?php el_render_ad_card($ad); ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="el-empty">
        <div class="el-empty-icon">
          <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
        </div>
        <h3>Seçilmiş elan yoxdur</h3>
        <p>Bəyəndiyiniz elanların üzərindəki ürək işarəsinə basaraq onları buraya əlavə edə bilərsiniz.</p>
        <a class="el-btn el-btn-primary" href="<?= e(el_url('elanlar.php')) ?>">Elanlara bax</a>
      </div>
    <?php endif; ?>

  <?php elseif ($tab === 'store'): ?>
    <?php if ($store): ?>
      <div class="el-form-card">
        <h2 data-sky-no-translate><?= e((string) $store['name']) ?></h2>
        <p class="el-hint">Mağaza ünvanı: <a href="<?= e(el_store_url($store)) ?>" style="color:var(--el-primary-dark); font-weight:700;" data-sky-no-translate><?= e(el_store_url($store)) ?></a></p>
        <div class="el-specs" style="margin-bottom:16px;">
          <div class="el-spec"><span>Kateqoriya</span><span><?= e(el_cat_name((string) $store['category'])) ?></span></div>
          <div class="el-spec"><span>Şəhər</span><span><?= e((string) $store['city']) ?></span></div>
          <div class="el-spec"><span>Telefon</span><span data-sky-no-translate><?= e((string) ($store['phone'] ?: '—')) ?></span></div>
          <div class="el-spec"><span>E-poçt</span><span data-sky-no-translate><?= e((string) ($store['email'] ?: '—')) ?></span></div>
          <div class="el-spec"><span>Ünvan</span><span data-sky-no-translate><?= e((string) ($store['address'] ?: '—')) ?></span></div>
          <div class="el-spec"><span>Aktiv elanlar</span><span><?= (int) $storeAdsCount ?></span></div>
        </div>
        <p style="white-space:pre-line; color:var(--el-ink-2);"<?= (string) $store['description'] !== '' ? ' data-sky-no-translate' : '' ?>><?= e((string) ($store['description'] ?: 'Təsvir əlavə edilməyib.')) ?></p>
        <div class="el-form-actions" style="justify-content:flex-start; margin-top:18px;">
          <a class="el-btn el-btn-primary" href="<?= e(el_store_url($store)) ?>">Mağazaya keç</a>
          <a class="el-btn el-btn-ghost" href="<?= e(el_url('magazalar.php?edit=1')) ?>">Mağazanı redaktə et</a>
          <form action="<?= e(el_url('hesabim.php')) ?>" method="post" data-confirm="Mağazanı silmək istədiyinizə əminsiniz? Elanlarınız mağaza ilə əlaqəsi kəsiləcək." style="display:inline;">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="remove_store">
            <button type="submit" class="el-btn el-btn-danger">Mağazanı sil</button>
          </form>
        </div>
      </div>
    <?php else: ?>
      <div class="el-empty">
        <div class="el-empty-icon"><?= el_cat_icon('magazalar') ?></div>
        <h3>Mağazanız yoxdur</h3>
        <p>Öz mağaza səhifənizi yaradın, bütün elanlarınızı bir vitrində toplayın və alıcılara etibarlı satıcı kimi görünün.</p>
        <a class="el-btn el-btn-primary" href="<?= e(el_url('magazalar.php')) ?>">Mağaza yarat</a>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php el_footer(); ?>
