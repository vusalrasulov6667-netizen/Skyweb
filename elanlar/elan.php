<?php
/**
 * SkyWeb Satış Elanları — ad detail page
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$pdo = el_db();
$user = el_user();
$adId = (int) ($_GET['id'] ?? 0);

if ($adId <= 0) {
    http_response_code(404);
    el_header('Elan tapılmadı');
    echo '<div class="el-container"><div class="el-404"><h1>404</h1><p>Axtardığınız elan tapılmadı və ya silinmişdir.</p><a class="el-btn el-btn-primary" href="' . e(el_url('elanlar.php')) . '">Bütün elanlara qayıt</a></div></div>';
    el_footer();
    exit;
}

$stmt = $pdo->prepare("SELECT a.*, u.fullname AS seller_name, u.avatar_url AS seller_avatar, u.created_at AS seller_since, u.role AS seller_role,
                              s.name AS store_name, s.slug AS store_slug, s.id AS store_id_real
                       FROM sky_ads a
                       LEFT JOIN users u ON u.id = a.user_id
                       LEFT JOIN sky_stores s ON s.id = a.store_id
                       WHERE a.id = ? LIMIT 1");
$stmt->execute([$adId]);
$ad = $stmt->fetch();

$isOwner = $ad && $user && ((int) $ad['user_id'] === (int) $user['id'] || el_is_admin($user));
if (!$ad || in_array((string) $ad['status'], ['deleted', 'rejected'], true) && !$isOwner || (!in_array((string) $ad['status'], ['active', 'sold'], true) && !$isOwner)) {
    http_response_code(404);
    el_header('Elan tapılmadı');
    echo '<div class="el-container"><div class="el-404"><h1>404</h1><p>Axtardığınız elan tapılmadı və ya arxivə salınmışdır.</p><a class="el-btn el-btn-primary" href="' . e(el_url('elanlar.php')) . '">Bütün elanlara qayıt</a></div></div>';
    el_footer();
    exit;
}

/* ---------- Send message to seller ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    $back = el_ad_url($ad) . '#messages';
    if (!$user) {
        el_redirect(el_login_url(el_ad_url($ad)));
    }
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        el_flash('error', 'Təhlükəsizlik xətası. Yenidən cəhd edin.');
        header('Location: ' . $back);
        exit;
    }
    if ($isOwner) {
        el_flash('error', 'Öz elanınıza mesaj göndərə bilməzsiniz.');
        header('Location: ' . $back);
        exit;
    }
    $body = trim((string) ($_POST['body'] ?? ''));
    if ($body === '' || mb_strlen($body) < 2) {
        el_flash('error', 'Mesaj mətni çox qısadır.');
        header('Location: ' . $back);
        exit;
    }
    if (mb_strlen($body) > 2000) {
        $body = mb_substr($body, 0, 2000, 'UTF-8');
    }
    try {
        $ins = $pdo->prepare('INSERT INTO sky_messages (ad_id, sender_id, receiver_id, body, is_read, created_at) VALUES (?, ?, ?, ?, 0, ?)');
        $ins->execute([$adId, (int) $user['id'], (int) $ad['user_id'], $body, date('Y-m-d H:i:s')]);
        el_flash('success', 'Mesajınız satıcıya göndərildi.');
    } catch (Throwable $e) {
        error_log('[elanlar/message] ' . $e->getMessage());
        el_flash('error', 'Mesaj göndərilə bilmədi.');
    }
    header('Location: ' . $back);
    exit;
}

/* ---------- View counter (once per session per ad) ---------- */
if (!isset($_SESSION['el_viewed']) || !is_array($_SESSION['el_viewed'])) {
    $_SESSION['el_viewed'] = [];
}
if (empty($_SESSION['el_viewed'][$adId])) {
    try {
        $pdo->prepare('UPDATE sky_ads SET views = views + 1 WHERE id = ?')->execute([$adId]);
        $_SESSION['el_viewed'][$adId] = 1;
        $ad['views'] = (int) $ad['views'] + 1;
    } catch (Throwable $e) {
        // ignore
    }
}

$images = el_ad_images($adId);
$imageUrls = [];
foreach ($images as $img) {
    $imageUrls[] = el_upload_url((string) $img['file_path']);
}
$catSlug = (string) $ad['category'];
$catName = el_cat_name($catSlug);
$subName = el_sub_name($catSlug, (string) $ad['subcategory']);
$isFav = $user ? el_is_favorite($adId, (int) $user['id']) : false;
$priceHtml = el_format_price($ad);
$status = (string) $ad['status'];
$sellerName = (string) ($ad['seller_name'] ?: 'İstifadəçi');
$sellerStore = (!empty($ad['store_slug'])) ? ['slug' => $ad['store_slug'], 'name' => $ad['store_name']] : null;

$sellerAdsCount = 0;
$sellerSince = '';
try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM sky_ads WHERE user_id = ? AND status = 'active'");
    $st->execute([(int) $ad['user_id']]);
    $sellerAdsCount = (int) $st->fetchColumn();
    $st = $pdo->prepare('SELECT created_at FROM users WHERE id = ? LIMIT 1');
    $st->execute([(int) $ad['user_id']]);
    $sellerSince = (string) ($st->fetchColumn() ?: ($ad['seller_since'] ?? ''));
} catch (Throwable $e) {
    // ignore
}

$similar = [];
try {
    $similar = el_fetch_ads("a.status = 'active' AND a.category = ? AND a.id <> ?", [$catSlug, $adId], 'a.created_at DESC', 4);
} catch (Throwable $e) {
    $similar = [];
}
el_preload_ad_images($similar);
el_preload_favorites($similar, $user ? (int) $user['id'] : null);

$metaDesc = mb_substr(trim(preg_replace('/\s+/', ' ', (string) $ad['description'])), 0, 160, 'UTF-8');
el_header((string) $ad['title'], 'cat:' . $catSlug, ['description' => $metaDesc, 'raw_title' => true, 'raw_description' => true]);
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('elanlar.php')) ?>">Elanlar</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('elanlar.php?cat=' . rawurlencode($catSlug))) ?>"><?= e($catName) ?></a>
    <?php if ($subName !== ''): ?>
      <span class="sep">/</span>
      <a href="<?= e(el_url('elanlar.php?cat=' . rawurlencode($catSlug) . '&sub=' . rawurlencode((string) $ad['subcategory']))) ?>"><?= e($subName) ?></a>
    <?php endif; ?>
    <span class="sep">/</span>
    <span data-sky-no-translate><?= e((string) $ad['title']) ?></span>
  </nav>

  <?php if ($status === 'sold'): ?>
    <div class="el-alert el-alert-warning" style="margin-top:0; margin-bottom:16px;"><span>Bu elan satılmışdır.</span></div>
  <?php elseif ($status === 'archived'): ?>
    <div class="el-alert el-alert-warning" style="margin-top:0; margin-bottom:16px;"><span>Bu elan arxivdədir və hazırda digər istifadəçilərə görünmür.</span></div>
  <?php endif; ?>

  <div class="el-detail-grid">
    <div>
      <div class="el-detail-card" style="margin-bottom:16px;">
        <div class="el-detail-head">
          <h1 data-sky-no-translate><?= e((string) $ad['title']) ?></h1>
          <div class="el-detail-meta">
            <span>
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
              <?= e(el_time_ago((string) $ad['created_at'])) ?>
            </span>
            <span>
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
              <?= e((string) $ad['city']) ?>
            </span>
            <span>
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
              <?= (int) $ad['views'] ?> baxış
            </span>
            <span>Elan № <?= (int) $ad['id'] ?></span>
          </div>
        </div>

        <div class="el-gallery" data-gallery="<?= e(json_encode($imageUrls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
          <div class="el-gallery-main">
            <?php if ($imageUrls): ?>
              <img src="<?= e($imageUrls[0]) ?>" alt="<?= e((string) $ad['title']) ?>" data-gallery-main data-sky-notr-attrs="alt">
            <?php else: ?>
              <span class="el-card-placeholder el-ph-<?= e($catSlug) ?>">
                <?= el_cat_icon($catSlug) ?>
                <span><?= e($catName) ?></span>
              </span>
            <?php endif; ?>
          </div>
          <?php if (count($imageUrls) > 1): ?>
            <button type="button" class="el-gallery-nav prev" data-gallery-prev aria-label="Əvvəlki şəkil">‹</button>
            <button type="button" class="el-gallery-nav next" data-gallery-next aria-label="Növbəti şəkil">›</button>
            <span class="el-gallery-counter" data-gallery-counter>1 / <?= count($imageUrls) ?></span>
          <?php endif; ?>
        </div>
        <?php if (count($imageUrls) > 1): ?>
          <div class="el-thumbs">
            <?php foreach ($imageUrls as $i => $url): ?>
              <button type="button" data-gallery-thumb class="<?= $i === 0 ? 'is-active' : '' ?>" aria-label="Şəkil <?= $i + 1 ?>">
                <img src="<?= e($url) ?>" alt="" loading="lazy">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="el-detail-section">
          <h2>Təsvir</h2>
          <div class="el-detail-desc" data-sky-no-translate><?= e((string) $ad['description']) ?></div>
        </div>

        <div class="el-detail-section">
          <h2>Xüsusiyyətlər</h2>
          <div class="el-specs">
            <div class="el-spec"><span>Kateqoriya</span><span><?= e($catName) ?></span></div>
            <div class="el-spec"><span>Alt kateqoriya</span><span><?= e($subName !== '' ? $subName : '—') ?></span></div>
            <div class="el-spec"><span>Vəziyyəti</span><span><?= e(el_condition_label((string) $ad['condition_type'])) ?></span></div>
            <div class="el-spec"><span>Qiymət növü</span><span><?= e(el_price_type_label((string) $ad['price_type'])) ?></span></div>
            <div class="el-spec"><span>Şəhər</span><span><?= e((string) $ad['city']) ?></span></div>
            <div class="el-spec"><span>Ünvan / rayon</span><span data-sky-no-translate><?= e((string) ($ad['address'] !== '' ? $ad['address'] : '—')) ?></span></div>
            <div class="el-spec"><span>Çatdırılma</span><span><?= !empty($ad['delivery']) ? 'Var' : 'Yoxdur' ?></span></div>
            <div class="el-spec"><span>Yerləşdirilmə tarixi</span><span><?= e(el_date((string) $ad['created_at'])) ?></span></div>
          </div>
        </div>
      </div>

      <?php if ($similar): ?>
        <section class="el-detail-card" style="padding:20px 22px;">
          <h2 style="font-size:19px; margin-bottom:14px; letter-spacing:-.3px;">Bənzər elanlar</h2>
          <div class="el-ads-grid">
            <?php foreach ($similar as $s) el_render_ad_card($s, ['compact' => true]); ?>
          </div>
        </section>
      <?php endif; ?>
    </div>

    <aside class="el-aside">
      <div class="el-price-panel">
        <div class="el-price-big"><?= $priceHtml ?></div>
        <div class="el-price-sub"><?= e(el_price_type_label((string) $ad['price_type'])) ?> · <?= e(el_condition_label((string) $ad['condition_type'])) ?></div>

        <?php if ($user): ?>
          <button type="button" class="el-btn el-btn-ghost el-btn-block el-fav-btn<?= $isFav ? ' is-active' : '' ?>" data-fav-ad="<?= (int) $ad['id'] ?>" aria-pressed="<?= $isFav ? 'true' : 'false' ?>">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="<?= $isFav ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
            <span><?= $isFav ? 'Seçilmişlərdə' : 'Seçilmişlərə əlavə et' ?></span>
          </button>
        <?php else: ?>
          <a class="el-btn el-btn-ghost el-btn-block" href="<?= e(el_login_url(el_ad_url($ad))) ?>">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
            Seçilmişlərə əlavə et
          </a>
        <?php endif; ?>

        <div class="el-share-row">
          <button type="button" class="el-btn el-btn-ghost el-btn-sm" data-copy-link="<?= e(el_ad_url($ad)) ?>">Linki kopyala</button>
          <a class="el-btn el-btn-ghost el-btn-sm" href="<?= e(el_url('hesabim.php?tab=favorites')) ?>">Seçilmişlər</a>
        </div>

        <?php if ($isOwner): ?>
          <div class="el-owner-actions">
            <a class="el-btn el-btn-primary el-btn-sm" href="<?= e(el_url('redakte.php?id=' . $adId)) ?>">Redaktə et</a>
            <?php if ($status === 'active'): ?>
              <form action="<?= e(el_url('hesabim.php')) ?>" method="post" data-confirm="Elanı satıldı kimi qeyd etmək istəyirsiniz?">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="mark_sold">
                <input type="hidden" name="ad_id" value="<?= $adId ?>">
                <input type="hidden" name="back" value="<?= e(el_ad_url($ad)) ?>">
                <button type="submit" class="el-btn el-btn-ghost el-btn-sm">Satıldı</button>
              </form>
            <?php elseif ($status === 'sold' || $status === 'archived'): ?>
              <form action="<?= e(el_url('hesabim.php')) ?>" method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="renew">
                <input type="hidden" name="ad_id" value="<?= $adId ?>">
                <input type="hidden" name="back" value="<?= e(el_ad_url($ad)) ?>">
                <button type="submit" class="el-btn el-btn-ghost el-btn-sm">Yenidən aktiv et</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="el-seller-card">
        <div class="el-seller-top">
          <span class="el-seller-avatar" data-sky-no-translate><?= e(el_initials($sellerName)) ?></span>
          <div>
            <div class="el-seller-name" data-sky-no-translate><?= e($sellerName) ?></div>
            <div class="el-seller-since"><?= e(el_t('{count} aktiv elan', ['count' => (int) $sellerAdsCount])) ?><?= $sellerSince !== '' ? ' · ' . e(el_t('{year}-dən üzv', ['year' => date('Y', strtotime($sellerSince))])) : '' ?></div>
          </div>
        </div>

        <?php if ($sellerStore): ?>
          <a class="el-seller-store" href="<?= e(el_url('magaza.php?slug=' . rawurlencode((string) $sellerStore['slug']))) ?>" data-sky-no-translate>
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9 5 3h14l2 6"/><path d="M4 9v11h16V9"/><path d="M9 20v-5h6v5"/></svg>
            <?= e(el_t('{name} mağazası', ['name' => (string) $sellerStore['name']])) ?>
          </a>
        <?php endif; ?>

        <?php if (!empty($ad['show_phone']) && trim((string) $ad['contact_phone']) !== ''): ?>
          <div class="el-phone-wrap">
            <button type="button" class="el-btn el-btn-primary el-phone-reveal" data-reveal-phone="<?= e((string) $ad['contact_phone']) ?>">
              <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/></svg>
              Telefonu göstər
            </button>
          </div>
        <?php elseif (!empty($ad['contact_email'])): ?>
          <a class="el-btn el-btn-primary el-btn-block" href="mailto:<?= e((string) $ad['contact_email']) ?>" data-sky-no-translate><?= e((string) $ad['contact_email']) ?></a>
        <?php endif; ?>

        <div class="el-safety-note">
          Təhlükəsizlik qaydası: məhsulu və sənədləri şəxsən yoxlamadan ödəniş etməyin, kart məlumatlarınızı paylaşmayın.
        </div>
      </div>

      <div class="el-seller-card" id="messages">
        <h2 style="font-size:17px; margin-bottom:10px;">Satıcıya mesaj yaz</h2>
        <?php if ($isOwner): ?>
          <p style="font-size:13.5px; color:var(--el-muted); margin:0;">Bu elan sizindir. Alıcılardan gələn mesajları <a href="<?= e(el_url('mesajlar.php')) ?>" style="color:var(--el-primary-dark); font-weight:700;">Mesajlar</a> bölməsində görə bilərsiniz.</p>
        <?php elseif ($user): ?>
          <form class="el-msg-form" action="<?= e(el_ad_url($ad)) ?>" method="post">
            <input type="hidden" name="action" value="send_message">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <textarea class="el-textarea" name="body" required maxlength="2000" placeholder="Salam! Bu elanla bağlı sualım var..." aria-label="Mesajınız"></textarea>
            <button type="submit" class="el-btn el-btn-primary el-btn-block">Mesaj göndər</button>
          </form>
        <?php else: ?>
          <p style="font-size:13.5px; color:var(--el-muted); margin-bottom:12px;">Satıcıya mesaj yazmaq üçün SkyWeb hesabınızla daxil olun.</p>
          <a class="el-btn el-btn-primary el-btn-block" href="<?= e(el_login_url(el_ad_url($ad))) ?>">Daxil ol və mesaj yaz</a>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</div>

<?php el_footer(); ?>
