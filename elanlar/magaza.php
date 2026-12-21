<?php
/**
 * SkyWeb Satış Elanları — public store page
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$pdo = el_db();
$user = el_user();
$slug = trim((string) ($_GET['slug'] ?? ''));

$store = null;
if ($slug !== '') {
    try {
        $st = $pdo->prepare("SELECT s.*, u.fullname AS owner_name, u.created_at AS owner_since
                             FROM sky_stores s LEFT JOIN users u ON u.id = s.user_id
                             WHERE s.slug = ? AND s.status = 'active' LIMIT 1");
        $st->execute([$slug]);
        $store = $st->fetch() ?: null;
    } catch (Throwable $e) {
        $store = null;
    }
}

if (!$store) {
    http_response_code(404);
    el_header('Mağaza tapılmadı');
    echo '<div class="el-container"><div class="el-404"><h1>404</h1><p>Axtardığınız mağaza tapılmadı və ya silinmişdir.</p><a class="el-btn el-btn-primary" href="' . e(el_url('magazalar.php')) . '">Bütün mağazalar</a></div></div>';
    el_footer();
    exit;
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 24;
$total = 0;
$ads = [];
try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM sky_ads WHERE store_id = ? AND status = 'active'");
    $st->execute([(int) $store['id']]);
    $total = (int) $st->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $ads = el_fetch_ads("a.status = 'active' AND a.store_id = ?", [(int) $store['id']], 'a.is_featured DESC, a.created_at DESC', $perPage, ($page - 1) * $perPage);
} catch (Throwable $e) {
    $ads = [];
}
$totalPages = max(1, (int) ceil($total / $perPage));
$isOwner = $user && (int) $user['id'] === (int) $store['user_id'];
el_preload_ad_images($ads);
el_preload_favorites($ads, $user ? (int) $user['id'] : null);

el_header(el_t('{name} mağazası', ['name' => (string) $store['name']]), 'stores', ['description' => mb_substr((string) $store['description'], 0, 160, 'UTF-8'), 'raw_title' => true, 'raw_description' => true]);
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('magazalar.php')) ?>">Mağazalar</a>
    <span class="sep">/</span>
    <span data-sky-no-translate><?= e((string) $store['name']) ?></span>
  </nav>

  <section class="el-store-page-head">
    <span class="el-store-logo el-store-page-logo" data-sky-no-translate><?= e(el_initials((string) $store['name'])) ?></span>
    <div style="flex:1; min-width:240px;">
      <h1 data-sky-no-translate><?= e((string) $store['name']) ?></h1>
      <div class="el-store-page-meta">
        <span><?= e(el_cat_name((string) $store['category'])) ?></span>
        <span>· <?= e((string) $store['city']) ?><?= $store['address'] !== '' ? ', <span data-sky-no-translate>' . e((string) $store['address']) . '</span>' : '' ?></span>
        <span>· <?= (int) $total ?> aktiv elan</span>
        <?php if (!empty($store['owner_since'])): ?><span>· <?= e(date('Y', strtotime((string) $store['owner_since']))) ?>-dən bəri</span><?php endif; ?>
      </div>
      <?php if ((string) $store['description'] !== ''): ?>
        <p class="el-store-page-desc" data-sky-no-translate><?= e((string) $store['description']) ?></p>
      <?php endif; ?>
    </div>
    <div style="display:flex; flex-direction:column; gap:8px; min-width:200px;">
      <?php if ((string) $store['phone'] !== ''): ?>
        <a class="el-btn el-btn-primary" href="tel:<?= e(preg_replace('/[^+0-9]/', '', (string) $store['phone'])) ?>" data-sky-no-translate>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/></svg>
          <?= e((string) $store['phone']) ?>
        </a>
      <?php endif; ?>
      <?php if ((string) $store['email'] !== ''): ?>
        <a class="el-btn el-btn-ghost" href="mailto:<?= e((string) $store['email']) ?>" data-sky-no-translate><?= e((string) $store['email']) ?></a>
      <?php endif; ?>
      <?php if ($isOwner): ?>
        <a class="el-btn el-btn-ghost" href="<?= e(el_url('hesabim.php?tab=store')) ?>">Mağazanı idarə et</a>
      <?php endif; ?>
    </div>
  </section>

  <div class="el-section-head">
    <div>
      <h2>Mağazanın elanları</h2>
      <p>Bu satıcının bütün aktiv təklifləri</p>
    </div>
  </div>

  <?php if ($ads): ?>
    <div class="el-ads-grid">
      <?php foreach ($ads as $ad) el_render_ad_card($ad); ?>
    </div>
    <?php if ($totalPages > 1): ?>
      <nav class="el-pagination" aria-label="Səhifələr">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <?php if ($i === $page): ?>
            <span class="is-current"><?= $i ?></span>
          <?php else: ?>
            <a href="<?= e(el_url('magaza.php?slug=' . rawurlencode((string) $store['slug']) . '&page=' . $i)) ?>"><?= $i ?></a>
          <?php endif; ?>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php else: ?>
    <div class="el-empty">
      <div class="el-empty-icon"><?= el_cat_icon('magazalar') ?></div>
      <h3>Bu mağazada hələ elan yoxdur</h3>
      <p>Tezliklə yeni elanlar əlavə olunacaq.</p>
      <?php if ($isOwner): ?>
        <a class="el-btn el-btn-primary" href="<?= e(el_url('yerlesdir.php')) ?>">Elan yerləşdir</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php el_footer(); ?>
