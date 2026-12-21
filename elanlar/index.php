<?php
/**
 * SkyWeb Satış Elanları — homepage
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$pdo = el_db();
$cats = el_categories();
$cities = el_cities();

$counts = [];
try {
    $rows = $pdo->query("SELECT category, COUNT(*) AS c FROM sky_ads WHERE status = 'active' GROUP BY category")->fetchAll();
    foreach ($rows as $r) {
        $counts[$r['category']] = (int) $r['c'];
    }
} catch (Throwable $e) {
    $counts = [];
}
$totalActive = array_sum($counts);
$totalStores = 0;
try {
    $totalStores = (int) $pdo->query("SELECT COUNT(*) FROM sky_stores WHERE status = 'active'")->fetchColumn();
} catch (Throwable $e) {
    $totalStores = 0;
}

$featured = el_fetch_ads("a.status = 'active' AND a.is_featured = 1", [], 'a.created_at DESC', 8);
$latest = el_fetch_ads("a.status = 'active'", [], 'a.is_featured DESC, a.created_at DESC', 8);
$stores = [];
try {
    $stores = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM sky_ads a WHERE a.store_id = s.id AND a.status = 'active') AS ad_count
                           FROM sky_stores s WHERE s.status = 'active' ORDER BY s.created_at DESC LIMIT 4")->fetchAll();
} catch (Throwable $e) {
    $stores = [];
}
$elPreloadUser = el_user();
$elPreloadAds = array_merge($featured, $latest);
el_preload_ad_images($elPreloadAds);
el_preload_favorites($elPreloadAds, $elPreloadUser ? (int) $elPreloadUser['id'] : null);

$suggestions = [
    ['cat' => 'dasinmaz-emlak', 'sub' => 'menziller', 'label' => 'Mənzillər'],
    ['cat' => 'telefonlar', 'sub' => 'smartfonlar', 'label' => 'Smartfonlar'],
    ['cat' => 'dasinmaz-emlak', 'sub' => 'heyet-evleri', 'label' => 'Həyət evləri'],
    ['cat' => 'meiset-texnikasi', 'sub' => '', 'label' => 'Məişət texnikası'],
    ['cat' => 'is-elanlari', 'sub' => '', 'label' => 'İş elanları'],
    ['cat' => 'hobbi-asude', 'sub' => 'velosipedler', 'label' => 'Velosipedlər'],
    ['cat' => 'usaq-alemi', 'sub' => '', 'label' => 'Uşaq aləmi'],
    ['cat' => 'heyvanlar', 'sub' => '', 'label' => 'Heyvanlar'],
];

el_header('', 'home');
?>

<section class="el-hero">
  <div class="el-container el-hero-grid">
    <div>
      <span class="el-hero-eyebrow">
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/></svg>
        SkyWeb Elan Mərkəzi
      </span>
      <h1>Axtardığınız hər şey <span>bir siqnal uzaqlığında.</span></h1>
      <p class="el-hero-lead">Daşınmaz əmlak, texnika, iş və daha çoxu — SkyWeb hesabınızla tək platformada. Elan yerləşdirmək pulsuzdur.</p>

      <form class="el-hero-search" action="<?= e(el_url('elanlar.php')) ?>" method="get" role="search">
        <label class="el-field">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <input type="search" name="q" placeholder="Açar söz və ya model" aria-label="Açar söz">
        </label>
        <label class="el-field">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
          <select name="cat" aria-label="Kateqoriya">
            <option value="">Bütün kateqoriyalar</option>
            <?php foreach ($cats as $slug => $cat): ?>
              <option value="<?= e($slug) ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit" class="el-btn el-btn-primary">
          <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          Elan tap
        </button>
      </form>

      <div class="el-hero-chips">
        <?php foreach ($suggestions as $s): ?>
          <a href="<?= e(el_url('elanlar.php?cat=' . $s['cat'] . ($s['sub'] !== '' ? '&sub=' . $s['sub'] : ''))) ?>"><?= e($s['label']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="el-hero-side">
      <div class="el-hero-promo">
        <h2>Elanınızı SkyWeb-a çıxarın</h2>
        <p>Hesabınızla daxil olun, şəkilləri əlavə edin — elanınız dərhal alıcıların qarşısında olsun.</p>
        <a class="el-btn el-btn-accent" href="<?= e(el_url('yerlesdir.php')) ?>">
          <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
          Pulsuz elan yerləşdir
        </a>
      </div>
      <div class="el-hero-stats">
        <div class="el-hero-stat"><strong><?= (int) $totalActive ?></strong><span>Aktiv elan</span></div>
        <div class="el-hero-stat"><strong><?= count($cats) ?></strong><span>Kateqoriya</span></div>
        <div class="el-hero-stat"><strong><?= (int) $totalStores ?></strong><span>Mağaza</span></div>
      </div>
    </div>
  </div>
</section>

<div class="el-container">

  <section class="el-section" id="categories">
    <div class="el-section-head">
      <div>
        <h2>Kateqoriyalar</h2>
        <p>İstədiyiniz bölməni seçin və alt kateqoriyalara keçin.</p>
      </div>
      <a class="el-seeall" href="<?= e(el_url('elanlar.php')) ?>">Bütün elanlara bax →</a>
    </div>
    <div class="el-catgrid">
      <?php foreach ($cats as $slug => $cat):
          $cnt = $counts[$slug] ?? 0;
          $subs = array_slice($cat['subs'], 0, 4, true);
      ?>
      <div class="el-catcard">
        <a class="el-catcard-top" href="<?= e(el_url('elanlar.php?cat=' . $slug)) ?>">
          <span class="el-catcard-icon"><?= el_cat_icon($slug) ?></span>
          <span>
            <span class="el-catcard-name"><?= e($cat['name']) ?></span>
            <span class="el-catcard-count"><?= (int) $cnt ?> elan</span>
          </span>
        </a>
        <div class="el-catcard-subs">
          <?php foreach ($subs as $subSlug => $subName): ?>
            <a href="<?= e(el_url('elanlar.php?cat=' . $slug . '&sub=' . $subSlug)) ?>"><?= e($subName) ?></a>
          <?php endforeach; ?>
        </div>
        <a class="el-catcard-more" href="<?= e(el_url('elanlar.php?cat=' . $slug)) ?>">Bütün alt kateqoriyalar (<?= count($cat['subs']) ?>) →</a>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($featured): ?>
  <section class="el-section">
    <div class="el-section-head">
      <div>
        <h2>Seçilmiş elanlar</h2>
        <p>Diqqət çəkən təkliflər</p>
      </div>
      <a class="el-seeall" href="<?= e(el_url('elanlar.php')) ?>">Hamısına bax →</a>
    </div>
    <div class="el-ads-grid">
      <?php foreach ($featured as $ad) el_render_ad_card($ad); ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="el-section">
    <div class="el-section-head">
      <div>
        <h2>Son elanlar</h2>
        <p>Ən yeni yerləşdirilmiş təkliflər</p>
      </div>
      <a class="el-seeall" href="<?= e(el_url('elanlar.php?sort=newest')) ?>">Bütün elanlar →</a>
    </div>
    <?php if ($latest): ?>
      <div class="el-ads-grid">
        <?php foreach ($latest as $ad) el_render_ad_card($ad); ?>
      </div>
    <?php else: ?>
      <div class="el-empty">
        <div class="el-empty-icon"><?= el_cat_icon('magazalar') ?></div>
        <h3>Hələ elan yoxdur</h3>
        <p>İlk elanı siz yerləşdirin! SkyWeb hesabınızla daxil olun və bir neçə dəqiqədə elanınızı dərc edin.</p>
        <a class="el-btn el-btn-primary el-btn-lg" href="<?= e(el_url('yerlesdir.php')) ?>">İlk elanı yerləşdir</a>
      </div>
    <?php endif; ?>
  </section>

  <?php if ($stores): ?>
  <section class="el-section">
    <div class="el-section-head">
      <div>
        <h2>Mağazalar</h2>
        <p>Etibarlı satıcıların vitrinləri</p>
      </div>
      <a class="el-seeall" href="<?= e(el_url('magazalar.php')) ?>">Bütün mağazalar →</a>
    </div>
    <div class="el-storegrid">
      <?php foreach ($stores as $st): ?>
        <a class="el-storecard" href="<?= e(el_store_url($st)) ?>">
          <div class="el-store-top">
            <span class="el-store-logo"><?= e(el_initials((string) $st['name'])) ?></span>
            <span>
              <span class="el-store-name"><?= e((string) $st['name']) ?></span>
              <span class="el-store-meta"><?= e((string) $st['city']) ?> · <?= (int) $st['ad_count'] ?> elan</span>
            </span>
          </div>
          <p class="el-store-desc"><?= e((string) ($st['description'] ?: 'Mağaza təsviri əlavə edilməyib.')) ?></p>
          <span class="el-store-foot">Mağazaya keç →</span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="el-section">
    <div class="el-section-head">
      <div>
        <h2>Necə elan yerləşdirmək olar?</h2>
        <p>3 sadə addımda satışa başlayın</p>
      </div>
    </div>
    <div class="el-steps">
      <div class="el-step">
        <span class="el-step-num">1</span>
        <div>
          <h3>SkyWeb hesabınızla daxil olun</h3>
          <p>Mövcud SkyWeb hesabınızla giriş edin və ya pulsuz qeydiyyatdan keçin. İkinci hesab yaratmağa ehtiyac yoxdur.</p>
        </div>
      </div>
      <div class="el-step">
        <span class="el-step-num">2</span>
        <div>
          <h3>Elan məlumatlarını doldurun</h3>
          <p>Kateqoriyanı, başlığı, təsviri, qiyməti və şəhəri qeyd edin, şəkilləri əlavə edin.</p>
        </div>
      </div>
      <div class="el-step">
        <span class="el-step-num">3</span>
        <div>
          <h3>Dərhal satışa çıxarın</h3>
          <p>Elanınız yayımlanır, alıcılar sizinlə mesaj və ya telefon vasitəsilə əlaqə saxlayır.</p>
        </div>
      </div>
    </div>
  </section>

  <div class="el-cta-banner">
    <div>
      <h2>Nə satmaq istəyirsiniz?</h2>
      <p>İstifadə etmədiyiniz əşyaları satışa çıxarın və ya axtardığınız məhsulu tapın. Elan yerləşdirmək tamamilə pulsuzdur.</p>
    </div>
    <a class="el-btn el-btn-accent el-btn-lg" href="<?= e(el_url('yerlesdir.php')) ?>">Elan yerləşdir</a>
  </div>

</div>

<?php el_footer(); ?>
