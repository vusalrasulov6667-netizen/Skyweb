<?php
/**
 * SkyWeb Satış Elanları — listings / search / filters
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$pdo = el_db();
$cats = el_categories();
$cities = el_cities();

$q = trim((string) ($_GET['q'] ?? ''));
$cat = trim((string) ($_GET['cat'] ?? ''));
if ($cat !== '' && !isset($cats[$cat])) {
    $cat = '';
}
$sub = trim((string) ($_GET['sub'] ?? ''));
if ($cat === '' || $sub === '' || !isset($cats[$cat]['subs'][$sub])) {
    $sub = '';
}
$city = trim((string) ($_GET['city'] ?? ''));
if ($city !== '' && !in_array($city, $cities, true)) {
    $city = '';
}
$condition = trim((string) ($_GET['condition'] ?? ''));
if (!in_array($condition, ['new', 'used'], true)) {
    $condition = '';
}
$priceType = trim((string) ($_GET['price_type'] ?? ''));
if (!in_array($priceType, ['fixed', 'negotiable', 'free', 'exchange'], true)) {
    $priceType = '';
}
$minPriceRaw = trim((string) ($_GET['min_price'] ?? ''));
$maxPriceRaw = trim((string) ($_GET['max_price'] ?? ''));
$minPrice = ($minPriceRaw !== '' && is_numeric($minPriceRaw) && (float) $minPriceRaw >= 0) ? (float) $minPriceRaw : null;
$maxPrice = ($maxPriceRaw !== '' && is_numeric($maxPriceRaw) && (float) $maxPriceRaw >= 0) ? (float) $maxPriceRaw : null;
$sort = trim((string) ($_GET['sort'] ?? 'newest'));
$allowedSorts = ['newest', 'cheap', 'expensive', 'popular'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 24;

$where = ["a.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = '(a.title LIKE ? OR a.description LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($cat !== '') {
    $where[] = 'a.category = ?';
    $params[] = $cat;
}
if ($sub !== '') {
    $where[] = 'a.subcategory = ?';
    $params[] = $sub;
}
if ($city !== '') {
    $where[] = 'a.city = ?';
    $params[] = $city;
}
if ($condition !== '') {
    $where[] = 'a.condition_type = ?';
    $params[] = $condition;
}
if ($priceType !== '') {
    $where[] = 'a.price_type = ?';
    $params[] = $priceType;
}
if ($minPrice !== null) {
    $where[] = 'a.price IS NOT NULL AND a.price >= ?';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'a.price IS NOT NULL AND a.price <= ?';
    $params[] = $maxPrice;
}
$whereSql = implode(' AND ', $where);

$orderMap = [
    'newest' => 'a.is_featured DESC, a.created_at DESC, a.id DESC',
    'cheap' => 'CASE WHEN a.price IS NULL OR a.price = 0 THEN 1 ELSE 0 END ASC, a.price ASC, a.created_at DESC',
    'expensive' => 'CASE WHEN a.price IS NULL OR a.price = 0 THEN 1 ELSE 0 END ASC, a.price DESC, a.created_at DESC',
    'popular' => 'a.views DESC, a.created_at DESC',
];
$orderSql = $orderMap[$sort];

$total = el_count_ads($whereSql, $params);
$totalPages = max(1, (int) ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$ads = el_fetch_ads($whereSql, $params, $orderSql, $perPage, ($page - 1) * $perPage);
$elPreloadUser = el_user();
el_preload_ad_images($ads);
el_preload_favorites($ads, $elPreloadUser ? (int) $elPreloadUser['id'] : null);

// Base filter params for links
$filterParams = [];
foreach (['q', 'cat', 'sub', 'city', 'condition', 'price_type', 'min_price', 'max_price'] as $k) {
    if (isset($_GET[$k]) && $_GET[$k] !== '' && is_string($_GET[$k])) {
        $filterParams[$k] = $_GET[$k];
    }
}
if ($sort !== 'newest') {
    $filterParams['sort'] = $sort;
}
function el_list_url(array $params, array $override = [], array $remove = []): string
{
    $p = array_merge($params, $override);
    foreach ($remove as $r) {
        unset($p[$r]);
    }
    $p = array_filter($p, static fn($v) => $v !== '' && $v !== null);
    return el_url('elanlar.php' . ($p ? '?' . http_build_query($p) : ''));
}

$heading = 'Bütün elanlar';
$subheading = 'SkyWeb Satış Elanları platformasındakı bütün aktiv təkliflər';
$headingIsRaw = false;
if ($q !== '') {
    $heading = el_t('“{q}” üzrə axtarış', ['q' => $q]);
    $headingIsRaw = true;
    $subheading = 'Axtarışınıza uyğun elanlar';
} elseif ($cat !== '') {
    $heading = el_cat_name($cat) . ($sub !== '' ? ' · ' . el_sub_name($cat, $sub) : '');
    $subheading = $cats[$cat]['desc'] ?? '';
}

el_header($heading, $cat !== '' ? 'cat:' . $cat : 'listings', $headingIsRaw ? ['raw_title' => true] : []);
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('elanlar.php')) ?>">Elanlar</a>
    <?php if ($cat !== ''): ?>
      <span class="sep">/</span>
      <a href="<?= e(el_url('elanlar.php?cat=' . $cat)) ?>"><?= e(el_cat_name($cat)) ?></a>
    <?php endif; ?>
    <?php if ($sub !== ''): ?>
      <span class="sep">/</span>
      <span><?= e(el_sub_name($cat, $sub)) ?></span>
    <?php endif; ?>
  </nav>

  <div class="el-pagehead">
    <div>
      <h1<?= $headingIsRaw ? ' data-sky-no-translate' : '' ?>><?= e($heading) ?></h1>
      <p><?= e($subheading) ?></p>
    </div>
    <?php if ($cat !== ''): ?>
      <a class="el-btn el-btn-accent" href="<?= e(el_url('yerlesdir.php?cat=' . $cat)) ?>">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Bu bölmədə elan yerləşdir
      </a>
    <?php else: ?>
      <a class="el-btn el-btn-accent" href="<?= e(el_url('yerlesdir.php')) ?>">Elan yerləşdir</a>
    <?php endif; ?>
  </div>

  <div class="el-layout">
    <aside class="el-sidebar" id="elSidebar">
      <button type="button" class="el-btn el-btn-ghost el-filter-toggle" id="elFilterToggle" aria-expanded="true">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
        <span>Filtrləri gizlət</span>
      </button>

      <div class="el-panel el-cat-panel">
        <h3>Kateqoriyalar</h3>
        <div class="el-catlist">
          <?php foreach ($cats as $slug => $c): $activeCat = ($cat === $slug); ?>
            <details class="<?= $activeCat ? 'is-active' : '' ?>"<?= $activeCat ? ' open' : '' ?>>
              <summary>
                <?= el_cat_icon($slug) ?>
                <a href="<?= e(el_list_url($filterParams, ['cat' => $slug], ['sub', 'page'])) ?>" onclick="event.stopPropagation()"><?= e($c['name']) ?></a>
              </summary>
              <div class="el-catlist-subs">
                <a href="<?= e(el_list_url($filterParams, ['cat' => $slug], ['sub', 'page'])) ?>" class="<?= $activeCat && $sub === '' ? 'is-active' : '' ?>">Hamısı</a>
                <?php foreach ($c['subs'] as $subSlug => $subName): ?>
                  <a href="<?= e(el_list_url($filterParams, ['cat' => $slug, 'sub' => $subSlug], ['page'])) ?>" class="<?= $activeCat && $sub === $subSlug ? 'is-active' : '' ?>"><?= e($subName) ?></a>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="el-panel el-filter-panel">
        <h3>Filtrlər</h3>
        <form class="el-filter-form" action="<?= e(el_url('elanlar.php')) ?>" method="get">
          <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
          <?php if ($sub !== ''): ?><input type="hidden" name="sub" value="<?= e($sub) ?>"><?php endif; ?>
          <?php if ($sort !== 'newest'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>

          <div class="el-filter-group">
            <label>Şəhər</label>
            <select name="city" class="el-select">
              <option value="">Bütün şəhərlər</option>
              <?php foreach ($cities as $c): ?>
                <option value="<?= e($c) ?>"<?= $city === $c ? ' selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="el-filter-group">
            <label>Qiymət (₼)</label>
            <div class="el-range-row">
              <input class="el-input" type="number" name="min_price" min="0" step="any" inputmode="decimal" placeholder="Min" value="<?= e($minPriceRaw) ?>">
              <input class="el-input" type="number" name="max_price" min="0" step="any" inputmode="decimal" placeholder="Maks" value="<?= e($maxPriceRaw) ?>">
            </div>
          </div>

          <div class="el-filter-group">
            <label>Elanın növü</label>
            <select name="price_type" class="el-select">
              <option value="">Hamısı</option>
              <option value="fixed"<?= $priceType === 'fixed' ? ' selected' : '' ?>>Sabit qiymət</option>
              <option value="negotiable"<?= $priceType === 'negotiable' ? ' selected' : '' ?>>Razılaşma yolu ilə</option>
              <option value="free"<?= $priceType === 'free' ? ' selected' : '' ?>>Pulsuz</option>
              <option value="exchange"<?= $priceType === 'exchange' ? ' selected' : '' ?>>Dəyişdirilir</option>
            </select>
          </div>

          <div class="el-filter-group">
            <label>Vəziyyəti</label>
            <div class="el-checks">
              <label class="el-check"><input type="radio" name="condition" value=""<?= $condition === '' ? ' checked' : '' ?>> Hamısı</label>
              <label class="el-check"><input type="radio" name="condition" value="new"<?= $condition === 'new' ? ' checked' : '' ?>> Yeni</label>
              <label class="el-check"><input type="radio" name="condition" value="used"<?= $condition === 'used' ? ' checked' : '' ?>> İşlənmiş</label>
            </div>
          </div>

          <div style="display:flex; gap:8px;">
            <button type="submit" class="el-btn el-btn-primary" style="flex:1;">Tətbiq et</button>
            <a class="el-btn el-btn-ghost" href="<?= e(el_list_url(['q' => $q, 'cat' => $cat, 'sub' => $sub])) ?>" title="Filtrləri sıfırla">Sıfırla</a>
          </div>
        </form>
      </div>
    </aside>

    <div>
      <?php if ($cat !== '' && !empty($cats[$cat]['subs'])): ?>
        <div class="el-subcats">
          <a href="<?= e(el_list_url($filterParams, ['cat' => $cat], ['sub', 'page'])) ?>" class="<?= $sub === '' ? 'is-active' : '' ?>">Hamısı</a>
          <?php foreach ($cats[$cat]['subs'] as $subSlug => $subName): ?>
            <a href="<?= e(el_list_url($filterParams, ['cat' => $cat, 'sub' => $subSlug], ['page'])) ?>" class="<?= $sub === $subSlug ? 'is-active' : '' ?>"><?= e($subName) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php
      $chips = [];
      if ($q !== '') $chips[] = ['label' => 'Axtarış: ' . $q, 'remove' => ['q']];
      if ($cat !== '') $chips[] = ['label' => el_cat_name($cat), 'remove' => ['cat', 'sub']];
      if ($sub !== '') $chips[] = ['label' => el_sub_name($cat, $sub), 'remove' => ['sub']];
      if ($city !== '') $chips[] = ['label' => $city, 'remove' => ['city']];
      if ($condition !== '') $chips[] = ['label' => el_condition_label($condition), 'remove' => ['condition']];
      if ($priceType !== '') $chips[] = ['label' => el_price_type_label($priceType), 'remove' => ['price_type']];
      if ($minPrice !== null) $chips[] = ['label' => 'Min: ' . $minPriceRaw . ' ₼', 'remove' => ['min_price']];
      if ($maxPrice !== null) $chips[] = ['label' => 'Maks: ' . $maxPriceRaw . ' ₼', 'remove' => ['max_price']];
      ?>
      <?php if ($chips): ?>
        <div class="el-active-filters">
          <?php foreach ($chips as $chip): ?>
            <span class="el-chip"><?= e($chip['label']) ?> <a href="<?= e(el_list_url($filterParams, [], array_merge($chip['remove'], ['page']))) ?>" aria-label="Filtri sil">×</a></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="el-results-bar">
        <div class="el-results-count"><strong><?= (int) $total ?></strong> elan tapıldı<?= $total > 0 ? ' · səhifə ' . $page . ' / ' . $totalPages : '' ?></div>
        <form action="<?= e(el_url('elanlar.php')) ?>" method="get" style="display:flex; align-items:center; gap:8px;">
          <?php foreach ($filterParams as $k => $v): if ($k === 'sort') continue; ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
          <?php endforeach; ?>
          <label for="elSort" style="font-size:12.5px; color:var(--el-muted); font-weight:700; white-space:nowrap;">Sırala:</label>
          <select name="sort" id="elSort" class="el-select" data-autosubmit>
            <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Ən yenilər</option>
            <option value="cheap"<?= $sort === 'cheap' ? ' selected' : '' ?>>Əvvəl ucuz</option>
            <option value="expensive"<?= $sort === 'expensive' ? ' selected' : '' ?>>Əvvəl baha</option>
            <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>>Ən çox baxılanlar</option>
          </select>
        </form>
      </div>

      <?php if ($ads): ?>
        <div class="el-ads-grid el-ads-grid-3">
          <?php foreach ($ads as $ad) el_render_ad_card($ad); ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="el-pagination" aria-label="Səhifələr">
            <?php if ($page > 1): ?>
              <a href="<?= e(el_list_url($filterParams, ['page' => $page - 1])) ?>">← Əvvəlki</a>
            <?php endif; ?>
            <?php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            if ($start > 1) {
                echo '<a href="' . e(el_list_url($filterParams, ['page' => 1])) . '">1</a>';
                if ($start > 2) echo '<span>…</span>';
            }
            for ($i = $start; $i <= $end; $i++):
                if ($i === $page): ?>
                  <span class="is-current"><?= $i ?></span>
                <?php else: ?>
                  <a href="<?= e(el_list_url($filterParams, ['page' => $i])) ?>"><?= $i ?></a>
                <?php endif;
            endfor;
            if ($end < $totalPages) {
                if ($end < $totalPages - 1) echo '<span>…</span>';
                echo '<a href="' . e(el_list_url($filterParams, ['page' => $totalPages])) . '">' . $totalPages . '</a>';
            }
            ?>
            <?php if ($page < $totalPages): ?>
              <a href="<?= e(el_list_url($filterParams, ['page' => $page + 1])) ?>">Sonrakı →</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="el-empty">
          <div class="el-empty-icon"><?= el_cat_icon($cat !== '' ? $cat : 'magazalar') ?></div>
          <h3>Uyğun elan tapılmadı</h3>
          <p>Filtrləri dəyişməyə və ya axtarış sözünü qısaltmağa çalışın. İstədiyiniz elan yoxdursa, özünüz yerləşdirə bilərsiniz.</p>
          <a class="el-btn el-btn-primary" href="<?= e(el_url('yerlesdir.php' . ($cat !== '' ? '?cat=' . rawurlencode($cat) : ''))) ?>">Elan yerləşdir</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php el_footer(); ?>
