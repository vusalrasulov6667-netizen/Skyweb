<?php
/**
 * SkyWeb Satış Elanları — edit own ad
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/ad-lib.php';

$user = el_user();
if (!$user) {
    el_redirect(el_login_url(el_current_url()));
}

$pdo = el_db();
$cats = el_categories();
$cities = el_cities();
$adId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isAdmin = el_is_admin($user);

$stmt = $pdo->prepare('SELECT * FROM sky_ads WHERE id = ? LIMIT 1');
$stmt->execute([$adId]);
$ad = $stmt->fetch();

if (!$ad || ((int) $ad['user_id'] !== (int) $user['id'] && !$isAdmin) || (string) $ad['status'] === 'deleted') {
    http_response_code(404);
    el_header('Elan tapılmadı');
    echo '<div class="el-container"><div class="el-404"><h1>404</h1><p>Elan tapılmadı və ya bu elanı redaktə etmək icazəniz yoxdur.</p><a class="el-btn el-btn-primary" href="' . e(el_url('hesabim.php')) . '">Hesabıma qayıt</a></div></div>';
    el_footer();
    exit;
}

$errors = [];
$userStore = el_user_store((int) $ad['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'update');
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Təhlükəsizlik xətası. Səhifəni yeniləyib yenidən cəhd edin.';
    } elseif ($action === 'update') {
        [$data, $errors] = el_validate_ad_input($_POST, $user);
        if (!$errors) {
            try {
                $now = date('Y-m-d H:i:s');
                $upd = $pdo->prepare('UPDATE sky_ads SET
                    store_id = ?, category = ?, subcategory = ?, title = ?, description = ?, price = ?, currency = ?, price_type = ?,
                    condition_type = ?, city = ?, address = ?, contact_name = ?, contact_phone = ?, contact_email = ?,
                    show_phone = ?, delivery = ?, updated_at = ?
                    WHERE id = ?');
                $upd->execute([
                    $data['store_id'], $data['category'], $data['subcategory'], $data['title'], $data['description'], $data['price'],
                    $data['currency'], $data['price_type'], $data['condition_type'], $data['city'], $data['address'],
                    $data['contact_name'], $data['contact_phone'], $data['contact_email'], $data['show_phone'], $data['delivery'],
                    $now, $adId,
                ]);

                // Remove selected existing images
                $removeIds = array_map('intval', (array) ($_POST['remove_images'] ?? []));
                if ($removeIds) {
                    $imgs = el_ad_images($adId);
                    foreach ($imgs as $img) {
                        if (in_array((int) $img['id'], $removeIds, true)) {
                            el_delete_ad_image($img);
                        }
                    }
                }

                // Add new images
                $upload = el_handle_image_uploads($adId, el_images_file_array(), 50, 10);
                if (!empty($upload['errors'])) {
                    el_flash('warning', 'Elan yeniləndi, amma bəzi şəkillər qəbul olunmadı: ' . implode(' ', array_unique($upload['errors'])));
                } else {
                    el_flash('success', 'Elan uğurla yeniləndi.');
                }
                el_redirect('elan.php?id=' . $adId);
            } catch (Throwable $e) {
                error_log('[elanlar/edit] ' . $e->getMessage());
                $errors[] = 'Elanı yeniləmək mümkün olmadı. Yenidən cəhd edin.';
            }
        }
        // Merge posted values back for redisplay
        $ad = array_merge($ad, [
            'title' => trim((string) ($_POST['title'] ?? $ad['title'])),
            'description' => trim((string) ($_POST['description'] ?? $ad['description'])),
            'category' => trim((string) ($_POST['category'] ?? $ad['category'])),
            'subcategory' => trim((string) ($_POST['subcategory'] ?? $ad['subcategory'])),
            'price' => trim((string) ($_POST['price'] ?? '')),
            'currency' => (string) ($_POST['currency'] ?? $ad['currency']),
            'price_type' => (string) ($_POST['price_type'] ?? $ad['price_type']),
            'condition_type' => (string) ($_POST['condition_type'] ?? $ad['condition_type']),
            'city' => (string) ($_POST['city'] ?? $ad['city']),
            'address' => trim((string) ($_POST['address'] ?? $ad['address'])),
            'contact_name' => trim((string) ($_POST['contact_name'] ?? $ad['contact_name'])),
            'contact_phone' => trim((string) ($_POST['contact_phone'] ?? $ad['contact_phone'])),
            'contact_email' => trim((string) ($_POST['contact_email'] ?? $ad['contact_email'])),
            'show_phone' => !empty($_POST['show_phone']) ? 1 : 0,
            'delivery' => !empty($_POST['delivery']) ? 1 : 0,
        ]);
    } elseif ($action === 'delete') {
        try {
            $pdo->prepare("UPDATE sky_ads SET status = 'deleted', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $adId]);
            el_flash('success', 'Elan silindi.');
            el_redirect('hesabim.php?tab=ads');
        } catch (Throwable $e) {
            $errors[] = 'Elanı silmək mümkün olmadı.';
        }
    }
}

$images = el_ad_images($adId);
$selCat = (string) $ad['category'];
$selSub = (string) $ad['subcategory'];
$selCity = (string) $ad['city'];
$selPriceType = (string) $ad['price_type'];
$selCurrency = (string) $ad['currency'];
$selCondition = (string) $ad['condition_type'];
$priceValue = $ad['price'] !== null && $ad['price'] !== '' ? (string) (0 + (float) $ad['price']) : '';

el_header('Elanı redaktə et', 'account');
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('hesabim.php')) ?>">Hesabım</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('hesabim.php?tab=ads')) ?>">Elanlarım</a>
    <span class="sep">/</span>
    <span>Redaktə</span>
  </nav>

  <div class="el-pagehead">
    <div>
      <h1>Elanı redaktə et</h1>
      <p>Elan № <?= (int) $ad['id'] ?> · <?= e(el_status_label((string) $ad['status'])) ?></p>
    </div>
    <a class="el-btn el-btn-ghost" href="<?= e(el_url('elan.php?id=' . $adId)) ?>">Elana bax</a>
  </div>

  <?php if ($errors): ?>
    <div class="el-alert el-alert-error" style="margin-top:0; margin-bottom:16px; flex-direction:column; align-items:flex-start;">
      <strong>Xəta baş verdi:</strong>
      <ul style="margin:6px 0 0; padding-left:20px; font-weight:500;">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form class="el-post-layout" action="<?= e(el_url('redakte.php?id=' . $adId)) ?>" method="post" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= $adId ?>">
    <input type="hidden" name="action" value="update">
    <div>
      <div class="el-form-card">
        <h2>Kateqoriya və əsas məlumatlar</h2>
        <div class="el-form-grid">
          <div class="el-form-row">
            <label for="adCategory">Kateqoriya <span class="req">*</span></label>
            <select class="el-select" name="category" id="adCategory" required>
              <option value="">Kateqoriya seçin</option>
              <?php foreach ($cats as $slug => $c): ?>
                <option value="<?= e($slug) ?>"<?= $selCat === $slug ? ' selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="el-form-row">
            <label for="adSubcategory">Alt kateqoriya <span class="req">*</span></label>
            <select class="el-select" name="subcategory" id="adSubcategory" data-selected="<?= e($selSub) ?>" required>
              <option value="">Alt kateqoriya seçin</option>
              <?php if (isset($cats[$selCat])): foreach ($cats[$selCat]['subs'] as $ss => $sn): ?>
                <option value="<?= e($ss) ?>"<?= $selSub === $ss ? ' selected' : '' ?>><?= e($sn) ?></option>
              <?php endforeach; endif; ?>
            </select>
          </div>
          <div class="el-form-row el-span-2">
            <label for="adTitle">Elanın başlığı <span class="req">*</span></label>
            <input class="el-input" type="text" name="title" id="adTitle" maxlength="120" required value="<?= e((string) $ad['title']) ?>">
          </div>
          <div class="el-form-row el-span-2">
            <label for="adDescription">Təsvir <span class="req">*</span></label>
            <textarea class="el-textarea" name="description" id="adDescription" maxlength="5000" required><?= e((string) $ad['description']) ?></textarea>
          </div>
        </div>
      </div>

      <div class="el-form-card">
        <h2>Qiymət və vəziyyət</h2>
        <div class="el-form-grid el-form-grid-3">
          <div class="el-form-row">
            <label for="adPriceType">Qiymət növü</label>
            <select class="el-select" name="price_type" id="adPriceType">
              <option value="fixed"<?= $selPriceType === 'fixed' ? ' selected' : '' ?>>Sabit qiymət</option>
              <option value="negotiable"<?= $selPriceType === 'negotiable' ? ' selected' : '' ?>>Razılaşma yolu ilə</option>
              <option value="free"<?= $selPriceType === 'free' ? ' selected' : '' ?>>Pulsuz</option>
              <option value="exchange"<?= $selPriceType === 'exchange' ? ' selected' : '' ?>>Dəyişdirilir</option>
            </select>
          </div>
          <div class="el-form-row">
            <label for="adPrice">Qiymət</label>
            <input class="el-input" type="text" inputmode="decimal" name="price" id="adPrice" value="<?= e($priceValue) ?>">
          </div>
          <div class="el-form-row">
            <label for="adCurrency">Valyuta</label>
            <select class="el-select" name="currency" id="adCurrency">
              <?php foreach (['AZN' => 'AZN (₼)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'TRY' => 'TRY (₺)', 'RUB' => 'RUB (₽)'] as $code => $label): ?>
                <option value="<?= e($code) ?>"<?= $selCurrency === $code ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="el-form-row">
            <label for="adCondition">Vəziyyəti</label>
            <select class="el-select" name="condition_type" id="adCondition">
              <option value="new"<?= $selCondition === 'new' ? ' selected' : '' ?>>Yeni</option>
              <option value="used"<?= $selCondition === 'used' ? ' selected' : '' ?>>İşlənmiş</option>
            </select>
          </div>
          <div class="el-form-row">
            <label for="adCity">Şəhər <span class="req">*</span></label>
            <select class="el-select" name="city" id="adCity" required>
              <?php foreach ($cities as $c): ?>
                <option value="<?= e($c) ?>"<?= $selCity === $c ? ' selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="el-form-row">
            <label for="adAddress">Rayon / ünvan</label>
            <input class="el-input" type="text" name="address" id="adAddress" maxlength="200" value="<?= e((string) $ad['address']) ?>">
          </div>
        </div>
        <div style="margin-top:14px;">
          <label class="el-check"><input type="checkbox" name="delivery" value="1"<?= !empty($ad['delivery']) ? ' checked' : '' ?>> Çatdırılma mümkündür</label>
        </div>
      </div>

      <div class="el-form-card">
        <h2>Şəkillər</h2>
        <p class="el-hint">Mövcud şəkilləri silə və ya yeni şəkillər əlavə edə bilərsiniz (cəmi maksimum 10).</p>
        <?php if ($images): ?>
          <div class="el-existing-images" style="margin-bottom:14px;">
            <?php foreach ($images as $img): ?>
              <div class="el-existing-image">
                <img src="<?= e(el_upload_url((string) $img['file_path'])) ?>" alt="" loading="lazy">
                <label><input type="checkbox" name="remove_images[]" value="<?= (int) $img['id'] ?>"> Sil</label>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p style="font-size:13.5px; color:var(--el-muted);">Hələ şəkil yoxdur.</p>
        <?php endif; ?>
        <div class="el-dropzone" id="elDropzone" tabindex="0" role="button" aria-label="Yeni şəkil seçmək üçün klikləyin" data-max="<?= max(0, 10 - count($images)) ?>">
          <input type="file" name="images[]" id="adImages" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
          <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 6px; color:var(--el-primary);" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
          <strong>Yeni şəkillər əlavə et</strong>
          <span>JPG, PNG, WEBP, GIF · hər biri maks. 5 MB</span>
        </div>
        <div class="el-photo-previews" id="elPhotoPreviews"></div>
      </div>

      <div class="el-form-card">
        <h2>Əlaqə məlumatları</h2>
        <div class="el-form-grid">
          <div class="el-form-row">
            <label for="adContactName">Əlaqədar şəxs</label>
            <input class="el-input" type="text" name="contact_name" id="adContactName" maxlength="120" value="<?= e((string) $ad['contact_name']) ?>">
          </div>
          <div class="el-form-row">
            <label for="adContactPhone">Telefon <span class="req">*</span></label>
            <input class="el-input" type="tel" name="contact_phone" id="adContactPhone" maxlength="40" required value="<?= e((string) $ad['contact_phone']) ?>">
          </div>
          <div class="el-form-row">
            <label for="adContactEmail">E-poçt</label>
            <input class="el-input" type="email" name="contact_email" id="adContactEmail" maxlength="160" value="<?= e((string) $ad['contact_email']) ?>">
          </div>
          <div class="el-form-row" style="justify-content:center;">
            <label class="el-check" style="margin-top:22px;"><input type="checkbox" name="show_phone" value="1"<?= !empty($ad['show_phone']) ? ' checked' : '' ?>> Telefonu elanda göstər</label>
          </div>
        </div>
        <?php if ($userStore && (int) $ad['user_id'] === (int) $user['id']): ?>
          <div style="margin-top:14px; padding-top:14px; border-top:1px solid var(--el-line);">
            <label class="el-check"><input type="checkbox" name="as_store" value="1"<?= (int) $ad['store_id'] === (int) $userStore['id'] ? ' checked' : '' ?>> Bu elanı “<span data-sky-no-translate><?= e((string) $userStore['name']) ?></span>” mağazamın altında yerləşdir</label>
          </div>
        <?php endif; ?>
      </div>

      <div class="el-form-actions">
        <button type="button" class="el-btn el-btn-danger" onclick="if(confirm('Elanı silmək istədiyinizə əminsiniz?')){document.getElementById('elDeleteForm').submit();}">Elanı sil</button>
        <a class="el-btn el-btn-ghost" href="<?= e(el_url('hesabim.php?tab=ads')) ?>">Ləğv et</a>
        <button type="submit" class="el-btn el-btn-accent el-btn-lg">Dəyişiklikləri yadda saxla</button>
      </div>
    </div>

    <aside class="el-tips">
      <h3>Redaktə qeydləri</h3>
      <ul>
        <li>Başlıq və təsvirdə qadağan olunmuş ifadələr ola bilməz.</li>
        <li>Silinən şəkillər geri qaytarılmır.</li>
        <li>Elanı satıldı kimi qeyd etmək üçün hesabınızdan istifadə edin.</li>
      </ul>
    </aside>
  </form>

  <form id="elDeleteForm" action="<?= e(el_url('redakte.php?id=' . $adId)) ?>" method="post" hidden>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= $adId ?>">
    <input type="hidden" name="action" value="delete">
  </form>
</div>

<script>
  window.EL_CATEGORIES = <?= json_encode($cats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<?php el_footer(); ?>
