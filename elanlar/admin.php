<?php
/**
 * SkyWeb Satış Elanları — admin moderation
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$user = el_require_login();
if (!el_is_admin($user)) {
    http_response_code(403);
    el_header('İcazə yoxdur');
    echo '<div class="el-container"><div class="el-404"><h1>403</h1><p>Bu səhifə yalnız sayt administratorları üçündür.</p><a class="el-btn el-btn-primary" href="' . e(el_url('index.php')) . '">Ana səhifəyə qayıt</a></div></div>';
    el_footer();
    exit;
}

$pdo = el_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        el_flash('error', 'Təhlükəsizlik xətası. Yenidən cəhd edin.');
        el_redirect('admin.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'approve' && $id > 0) {
            $pdo->prepare("UPDATE sky_ads SET status = 'active', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
            el_flash('success', 'Elan təsdiqləndi və aktiv edildi.');
        } elseif ($action === 'reject' && $id > 0) {
            $pdo->prepare("UPDATE sky_ads SET status = 'rejected', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
            el_flash('success', 'Elan rədd edildi.');
        } elseif ($action === 'feature' && $id > 0) {
            $st = $pdo->prepare('SELECT is_featured FROM sky_ads WHERE id = ? LIMIT 1');
            $st->execute([$id]);
            $cur = (int) $st->fetchColumn();
            $pdo->prepare('UPDATE sky_ads SET is_featured = ?, updated_at = ? WHERE id = ?')->execute([$cur ? 0 : 1, date('Y-m-d H:i:s'), $id]);
            el_flash('success', $cur ? 'Elan seçilmişlərdən çıxarıldı.' : 'Elan seçilmişlərə əlavə edildi.');
        } elseif ($action === 'delete' && $id > 0) {
            $pdo->prepare("UPDATE sky_ads SET status = 'deleted', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
            $pdo->prepare('DELETE FROM sky_favorites WHERE ad_id = ?')->execute([$id]);
            el_flash('success', 'Elan silindi.');
        } elseif ($action === 'store_toggle' && $id > 0) {
            $st = $pdo->prepare('SELECT status FROM sky_stores WHERE id = ? LIMIT 1');
            $st->execute([$id]);
            $cur = (string) $st->fetchColumn();
            $new = $cur === 'active' ? 'blocked' : 'active';
            $pdo->prepare('UPDATE sky_stores SET status = ?, updated_at = ? WHERE id = ?')->execute([$new, date('Y-m-d H:i:s'), $id]);
            el_flash('success', $new === 'active' ? 'Mağaza aktiv edildi.' : 'Mağaza bloklandı.');
        } elseif ($action === 'store_delete' && $id > 0) {
            $pdo->prepare('UPDATE sky_ads SET store_id = NULL WHERE store_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM sky_stores WHERE id = ?')->execute([$id]);
            el_flash('success', 'Mağaza silindi.');
        }
    } catch (Throwable $e) {
        error_log('[elanlar/admin] ' . $e->getMessage());
        el_flash('error', 'Əməliyyatı yerinə yetirmək mümkün olmadı.');
    }
    $back = (string) ($_POST['back'] ?? '');
    el_redirect(($back !== '' && str_starts_with($back, 'admin.php')) ? $back : 'admin.php');
}

$view = (string) ($_GET['view'] ?? 'ads');
if (!in_array($view, ['ads', 'stores'], true)) {
    $view = 'ads';
}
$statusFilter = (string) ($_GET['status'] ?? '');
$allowedStatuses = ['active', 'pending', 'sold', 'archived', 'rejected', 'deleted'];
if ($statusFilter !== '' && !in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 30;

$stats = [];
try {
    $rows = $pdo->query('SELECT status, COUNT(*) AS c FROM sky_ads GROUP BY status')->fetchAll();
    foreach ($rows as $r) $stats[$r['status']] = (int) $r['c'];
} catch (Throwable $e) {
    $stats = [];
}
$totalAll = array_sum($stats);
$totalActive = $stats['active'] ?? 0;

$ads = [];
$totalAds = 0;
$stores = [];
if ($view === 'ads') {
    $where = ['1=1'];
    $params = [];
    if ($statusFilter !== '') {
        $where[] = 'a.status = ?';
        $params[] = $statusFilter;
    }
    if ($q !== '') {
        $where[] = '(a.title LIKE ? OR a.description LIKE ? OR u.fullname LIKE ? OR u.email LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $whereSql = implode(' AND ', $where);
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM sky_ads a LEFT JOIN users u ON u.id = a.user_id WHERE $whereSql");
        $st->execute($params);
        $totalAds = (int) $st->fetchColumn();
        $totalPages = max(1, (int) ceil($totalAds / $perPage));
        if ($page > $totalPages) $page = $totalPages;
        $sql = "SELECT a.*, u.fullname AS seller_name, u.email AS seller_email, u.phone AS seller_phone,
                       s.name AS store_name,
                       (SELECT COUNT(*) FROM sky_ad_images i WHERE i.ad_id = a.id) AS image_count
                FROM sky_ads a
                LEFT JOIN users u ON u.id = a.user_id
                LEFT JOIN sky_stores s ON s.id = a.store_id
                WHERE $whereSql
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT " . $perPage . ' OFFSET ' . (($page - 1) * $perPage);
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $ads = $st->fetchAll();
    } catch (Throwable $e) {
        error_log('[elanlar/admin-ads] ' . $e->getMessage());
    }
} else {
    try {
        $stores = $pdo->query("SELECT s.*, u.fullname AS owner_name, u.email AS owner_email,
                                      (SELECT COUNT(*) FROM sky_ads a WHERE a.store_id = s.id) AS ad_count
                               FROM sky_stores s LEFT JOIN users u ON u.id = s.user_id
                               ORDER BY s.created_at DESC LIMIT 100")->fetchAll();
    } catch (Throwable $e) {
        $stores = [];
    }
}
$totalPages = isset($totalPages) ? $totalPages : 1;

$backQuery = 'admin.php?view=' . $view . ($statusFilter !== '' ? '&status=' . $statusFilter : '') . ($q !== '' ? '&q=' . rawurlencode($q) : '') . ($page > 1 ? '&page=' . $page : '');

el_header('Elan idarəetməsi', 'admin');
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <span>Elan idarəetməsi</span>
  </nav>

  <div class="el-pagehead">
    <div>
      <h1>Elan idarəetməsi</h1>
      <p>Elanları təsdiqləyin, rədd edin, seçilmiş edin və mağazaları idarə edin.</p>
    </div>
    <div style="display:flex; gap:8px;">
      <a class="el-btn <?= $view === 'ads' ? 'el-btn-primary' : 'el-btn-ghost' ?>" href="<?= e(el_url('admin.php')) ?>">Elanlar (<?= (int) $totalAll ?>)</a>
      <a class="el-btn <?= $view === 'stores' ? 'el-btn-primary' : 'el-btn-ghost' ?>" href="<?= e(el_url('admin.php?view=stores')) ?>">Mağazalar</a>
    </div>
  </div>

  <div class="el-stats">
    <div class="el-stat"><strong><?= (int) $totalAll ?></strong><span>Ümumi elan</span></div>
    <div class="el-stat"><strong><?= (int) $totalActive ?></strong><span>Aktiv elan</span></div>
    <div class="el-stat"><strong><?= (int) ($stats['sold'] ?? 0) ?></strong><span>Satılan</span></div>
    <div class="el-stat"><strong><?= (int) ($stats['pending'] ?? 0) ?></strong><span>Yoxlanılan</span></div>
  </div>

  <?php if ($view === 'ads'): ?>
    <div class="el-toolbar">
      <div class="el-subcats" style="margin-bottom:0;">
        <a href="<?= e(el_url('admin.php?view=ads' . ($q !== '' ? '&q=' . rawurlencode($q) : ''))) ?>" class="<?= $statusFilter === '' ? 'is-active' : '' ?>">Hamısı</a>
        <?php foreach ($allowedStatuses as $s): ?>
          <a href="<?= e(el_url('admin.php?view=ads&status=' . $s . ($q !== '' ? '&q=' . rawurlencode($q) : ''))) ?>" class="<?= $statusFilter === $s ? 'is-active' : '' ?>"><?= e(el_status_label($s)) ?> (<?= (int) ($stats[$s] ?? 0) ?>)</a>
        <?php endforeach; ?>
      </div>
      <form action="<?= e(el_url('admin.php')) ?>" method="get" style="display:flex; gap:6px;">
        <input type="hidden" name="view" value="ads">
        <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
        <input class="el-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Başlıq, satıcı, e-poçt..." style="width:230px; padding:8px 11px;">
        <button type="submit" class="el-btn el-btn-ghost">Axtar</button>
      </form>
    </div>

    <?php if ($ads): ?>
      <div class="el-table-wrap">
        <table class="el-admin-table">
          <thead>
            <tr>
              <th>Elan</th>
              <th>Satıcı</th>
              <th>Kateqoriya / Şəhər</th>
              <th>Qiymət</th>
              <th>Status</th>
              <th>Tarix</th>
              <th>Əməliyyatlar</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ads as $ad): $st = (string) $ad['status']; ?>
              <tr>
                <td style="min-width:220px;">
                  <a href="<?= e(el_url('elan.php?id=' . (int) $ad['id'])) ?>" style="font-weight:700; color:var(--el-primary-dark);" data-sky-no-translate><?= e((string) $ad['title']) ?></a>
                  <div style="font-size:12px; color:var(--el-muted); margin-top:3px;">
                    №<?= (int) $ad['id'] ?> · <?= (int) $ad['views'] ?> baxış · <?= (int) $ad['image_count'] ?> şəkil
                    <?= !empty($ad['is_featured']) ? ' · <strong style="color:#c2410c;">Seçilmiş</strong>' : '' ?>
                    <?php if (!empty($ad['store_name'])): ?> · <span data-sky-no-translate><?= e((string) $ad['store_name']) ?></span><?php endif; ?>
                  </div>
                </td>
                <td style="min-width:150px;">
                  <div style="font-weight:600;" data-sky-no-translate><?= e((string) ($ad['seller_name'] ?: '—')) ?></div>
                  <div style="font-size:12px; color:var(--el-muted);" data-sky-no-translate><?= e((string) ($ad['seller_email'] ?? '')) ?></div>
                  <?php if (!empty($ad['seller_phone'])): ?><div style="font-size:12px; color:var(--el-muted);" data-sky-no-translate><?= e((string) $ad['seller_phone']) ?></div><?php endif; ?>
                </td>
                <td>
                  <div><?= e(el_cat_name((string) $ad['category'])) ?></div>
                  <div style="font-size:12px; color:var(--el-muted);"><?= e(el_sub_name((string) $ad['category'], (string) $ad['subcategory'])) ?> · <?= e((string) $ad['city']) ?></div>
                </td>
                <td style="white-space:nowrap;"><?= el_format_price($ad) ?></td>
                <td><span class="el-status el-status-<?= e($st) ?>"><?= e(el_status_label($st)) ?></span></td>
                <td style="white-space:nowrap; font-size:12.5px; color:var(--el-muted);"><?= e(el_date((string) $ad['created_at'])) ?></td>
                <td>
                  <div class="el-adrow-actions">
                    <a class="el-btn el-btn-ghost el-btn-sm" href="<?= e(el_url('elan.php?id=' . (int) $ad['id'])) ?>" target="_blank" rel="noopener">Bax</a>
                    <?php if ($st !== 'active' && $st !== 'deleted'): ?>
                      <form action="<?= e(el_url('admin.php')) ?>" method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
                        <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                        <button type="submit" class="el-btn el-btn-primary el-btn-sm">Təsdiqlə</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($st !== 'rejected' && $st !== 'deleted'): ?>
                      <form action="<?= e(el_url('admin.php')) ?>" method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
                        <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                        <button type="submit" class="el-btn el-btn-ghost el-btn-sm">Rədd et</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($st !== 'deleted'): ?>
                      <form action="<?= e(el_url('admin.php')) ?>" method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="feature">
                        <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
                        <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                        <button type="submit" class="el-btn el-btn-ghost el-btn-sm"><?= !empty($ad['is_featured']) ? 'Seçilmişdən çıxar' : 'Seçilmiş et' ?></button>
                      </form>
                    <?php endif; ?>
                    <?php if ($st !== 'deleted'): ?>
                      <form action="<?= e(el_url('admin.php')) ?>" method="post" data-confirm="Elanı silmək istədiyinizə əminsiniz?">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
                        <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                        <button type="submit" class="el-btn el-btn-danger el-btn-sm">Sil</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPages > 1): ?>
        <nav class="el-pagination" aria-label="Səhifələr">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?><span class="is-current"><?= $i ?></span>
            <?php else: ?><a href="<?= e(el_url('admin.php?view=ads' . ($statusFilter !== '' ? '&status=' . $statusFilter : '') . ($q !== '' ? '&q=' . rawurlencode($q) : '') . '&page=' . $i)) ?>"><?= $i ?></a><?php endif; ?>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="el-empty">
        <div class="el-empty-icon"><?= el_cat_icon('magazalar') ?></div>
        <h3>Uyğun elan tapılmadı</h3>
        <p>Seçilmiş filtrə uyğun elan yoxdur.</p>
        <a class="el-btn el-btn-primary" href="<?= e(el_url('admin.php')) ?>">Filtrləri sıfırla</a>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <?php if ($stores): ?>
      <div class="el-table-wrap">
        <table class="el-admin-table">
          <thead>
            <tr>
              <th>Mağaza</th>
              <th>Sahib</th>
              <th>Kateqoriya / Şəhər</th>
              <th>Elanlar</th>
              <th>Status</th>
              <th>Yaradılma</th>
              <th>Əməliyyatlar</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($stores as $s): $sst = (string) $s['status']; ?>
              <tr>
                <td>
                  <a href="<?= e(el_store_url($s)) ?>" style="font-weight:700; color:var(--el-primary-dark);" data-sky-no-translate><?= e((string) $s['name']) ?></a>
                  <div style="font-size:12px; color:var(--el-muted);" data-sky-no-translate>/<?= e((string) $s['slug']) ?></div>
                </td>
                <td>
                  <div style="font-weight:600;" data-sky-no-translate><?= e((string) ($s['owner_name'] ?: '—')) ?></div>
                  <div style="font-size:12px; color:var(--el-muted);" data-sky-no-translate><?= e((string) ($s['owner_email'] ?? '')) ?></div>
                </td>
                <td><?= e(el_cat_name((string) $s['category'])) ?> · <?= e((string) $s['city']) ?></td>
                <td><?= (int) $s['ad_count'] ?></td>
                <td><span class="el-status el-status-<?= $sst === 'active' ? 'active' : 'rejected' ?>"><?= $sst === 'active' ? 'Aktiv' : 'Bloklanıb' ?></span></td>
                <td style="white-space:nowrap; font-size:12.5px; color:var(--el-muted);"><?= e(el_date((string) $s['created_at'])) ?></td>
                <td>
                  <div class="el-adrow-actions">
                    <form action="<?= e(el_url('admin.php')) ?>" method="post">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="store_toggle">
                      <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                      <input type="hidden" name="back" value="admin.php?view=stores">
                      <button type="submit" class="el-btn el-btn-ghost el-btn-sm"><?= $sst === 'active' ? 'Blokla' : 'Aktiv et' ?></button>
                    </form>
                    <form action="<?= e(el_url('admin.php')) ?>" method="post" data-confirm="Mağazanı silmək istədiyinizə əminsiniz?">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="store_delete">
                      <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                      <input type="hidden" name="back" value="admin.php?view=stores">
                      <button type="submit" class="el-btn el-btn-danger el-btn-sm">Sil</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="el-empty">
        <div class="el-empty-icon"><?= el_cat_icon('magazalar') ?></div>
        <h3>Mağaza yoxdur</h3>
        <p>Hələ heç bir mağaza yaradılmayıb.</p>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php el_footer(); ?>
