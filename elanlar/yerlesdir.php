<?php
/**
 * SkyWeb Satış Elanları — create a new ad (login required, reuses SkyWeb auth)
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/ad-lib.php';

$user = el_user();
if (!$user) {
    el_redirect(el_login_url(el_url('yerlesdir.php')));
}

$pdo = el_db();
$cats = el_categories();
$cities = el_cities();
$userStore = el_user_store((int) $user['id']);
$errors = [];

$prefillCat = trim((string) ($_GET['cat'] ?? ''));
if ($prefillCat !== '' && !isset($cats[$prefillCat])) {
    $prefillCat = '';
}
$prefillSub = trim((string) ($_GET['sub'] ?? ''));
if ($prefillCat === '' || $prefillSub === '' || !isset($cats[$prefillCat]['subs'][$prefillSub])) {
    $prefillSub = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Təhlükəsizlik xətası. Səhifəni yeniləyib yenidən cəhd edin.';
    } else {
        [$data, $errors] = el_validate_ad_input($_POST, $user);
        if (!$errors) {
            try {
                $now = date('Y-m-d H:i:s');
                $stmt = $pdo->prepare('INSERT INTO sky_ads
                    (user_id, store_id, category, subcategory, title, description, price, currency, price_type, condition_type,
                     city, address, contact_name, contact_phone, contact_email, show_phone, delivery, status, is_featured, views, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)');
                $stmt->execute([
                    (int) $user['id'], $data['store_id'], $data['category'], $data['subcategory'], $data['title'], $data['description'],
                    $data['price'], $data['currency'], $data['price_type'], $data['condition_type'],
                    $data['city'], $data['address'], $data['contact_name'], $data['contact_phone'], $data['contact_email'],
                    $data['show_phone'], $data['delivery'], 'active', $now, $now,
                ]);
                $adId = (int) $pdo->lastInsertId();

                $upload = el_handle_image_uploads($adId, el_images_file_array(), 0, 10);
                if ($upload['saved'] > 0) {
                    el_flash('success', 'Elanınız uğurla yerləşdirildi! ' . $upload['saved'] . ' şəkil əlavə olundu.');
                } elseif (!empty($upload['errors'])) {
                    el_flash('warning', 'Elan yerləşdirildi, amma bəzi şəkillər qəbul olunmadı: ' . implode(' ', array_unique($upload['errors'])));
                } else {
                    el_flash('success', 'Elanınız uğurla yerləşdirildi!');
                }
                el_redirect('elan.php?id=' . $adId);
            } catch (Throwable $e) {
                error_log('[elanlar/create] ' . $e->getMessage());
                $errors[] = 'Elanı saxlamaq mümkün olmadı. Zəhmət olmasa yenidən cəhd edin.';
            }
        }
    }
}

$old = $_POST ?: [];
$val = static function (string $key, string $default = '') use ($old): string {
    if (array_key_exists($key, $old)) {
        return trim((string) $old[$key]);
    }
    return $default;
};
$selCat = $val('category', $prefillCat);
$selSub = $val('subcategory', $prefillSub);
$selCity = $val('city', 'Bakı');
$selPriceType = $val('price_type', 'fixed');
$selCurrency = $val('currency', 'AZN');
$selCondition = $val('condition_type', 'used');
$showPhoneChecked = $old ? !empty($old['show_phone']) : true;
$deliveryChecked = !empty($old['delivery']);
$asStoreChecked = !empty($old['as_store']);

el_header('Elan yerləşdir', 'post');
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <a href="<?= e(el_url('elanlar.php')) ?>">Elanlar</a>
    <span class="sep">/</span>
    <span>Elan yerləşdir</span>
  </nav>

  <div class="el-pagehead">
    <div>
      <h1>Yeni elan yerləşdir</h1>
      <p>Elanınız dərhal saytda görünəcək. Ulduzlu (*) sahələr məcburidir.</p>
    </div>
  </div>

  <?php if ($errors): ?>
    <div class="el-alert el-alert-error" style="margin-top:0; margin-bottom:16px; flex-direction:column; align-items:flex-start;">
      <strong>Elanı yerləşdirmək olmadı:</strong>
      <ul style="margin:6px 0 0; padding-left:20px; font-weight:500;">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form class="el-post-layout" action="<?= e(el_url('yerlesdir.php')) ?>" method="post" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div>
      <div class="el-form-card">
        <h2>Kateqoriya və əsas məlumatlar</h2>
        <p class="el-hint">Alıcıların elanınızı asanlıqla tapması üçün düzgün kateqoriya seçin.</p>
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
              <?php if ($selCat !== '' && isset($cats[$selCat])): foreach ($cats[$selCat]['subs'] as $ss => $sn): ?>
                <option value="<?= e($ss) ?>"<?= $selSub === $ss ? ' selected' : '' ?>><?= e($sn) ?></option>
              <?php endforeach; endif; ?>
            </select>
          </div>
          <div class="el-form-row el-span-2">
            <label for="adTitle">Elanın başlığı <span class="req">*</span></label>
            <input class="el-input" type="text" name="title" id="adTitle" maxlength="120" required value="<?= e($val('title')) ?>" placeholder="Məsələn: iPhone 15 Pro Max 256 GB, əla vəziyyətdə">
            <small>Qısa və aydın başlıq yazın — maksimum 120 simvol.</small>
          </div>
          <div class="el-form-row el-span-2">
            <label for="adDescription">Təsvir <span class="req">*</span></label>
            <textarea class="el-textarea" name="description" id="adDescription" maxlength="5000" required placeholder="Məhsulun vəziyyəti, xüsusiyyətləri, satılma səbəbi və əlaqə qaydası haqqında yazın..."><?= e($val('description')) ?></textarea>
            <small>Ən azı 15 simvol. Detallı təsvir daha çox alıcı cəlb edir.</small>
          </div>
        </div>
      </div>

      <div class="el-form-card">
        <h2>Qiymət və vəziyyət</h2>
        <p class="el-hint">Qiyməti göstərin və ya razılaşma / pulsuz / dəyişdirmə variantını seçin.</p>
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
            <input class="el-input" type="text" inputmode="decimal" name="price" id="adPrice" value="<?= e($val('price')) ?>" placeholder="Məsələn: 1250">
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
            <input class="el-input" type="text" name="address" id="adAddress" maxlength="200" value="<?= e($val('address')) ?>" placeholder="Məsələn: Nərimanov rayonu">
          </div>
        </div>
        <div style="margin-top:14px;">
          <label class="el-check"><input type="checkbox" name="delivery" value="1"<?= $deliveryChecked ? ' checked' : '' ?>> Çatdırılma mümkündür</label>
        </div>
      </div>

      <div class="el-form-card">
        <h2>Şəkillər</h2>
        <p class="el-hint">İlk şəkil əsas şəkil olacaq. Maksimum 10 şəkil, hər biri 5 MB-a qədər (JPG, PNG, WEBP, GIF).</p>
        <div class="el-dropzone" id="elDropzone" tabindex="0" role="button" aria-label="Şəkil seçmək üçün klikləyin" data-max="10">
          <input type="file" name="images[]" id="adImages" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
          <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 8px; color:var(--el-primary);" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
          <strong>Şəkilləri buraya dartıb buraxın və ya klikləyin</strong>
          <span>JPG, PNG, WEBP və ya GIF · maks. 10 şəkil</span>
        </div>
        <div class="el-photo-previews" id="elPhotoPreviews"></div>
      </div>

      <div class="el-form-card">
        <h2>Əlaqə məlumatları</h2>
        <p class="el-hint">Alıcılar sizinlə bu məlumatlar vasitəsilə əlaqə saxlayacaq.</p>
        <div class="el-form-grid">
          <div class="el-form-row">
            <label for="adContactName">Əlaqədar şəxs</label>
            <input class="el-input" type="text" name="contact_name" id="adContactName" maxlength="120" value="<?= e($val('contact_name', (string) ($user['fullname'] ?? ''))) ?>">
          </div>
          <div class="el-form-row">
            <label for="adContactPhone">Telefon <span class="req">*</span></label>
            <input class="el-input" type="tel" name="contact_phone" id="adContactPhone" maxlength="40" required value="<?= e($val('contact_phone', (string) ($user['phone'] ?? ''))) ?>" placeholder="+994 50 123 45 67">
          </div>
          <div class="el-form-row">
            <label for="adContactEmail">E-poçt</label>
            <input class="el-input" type="email" name="contact_email" id="adContactEmail" maxlength="160" value="<?= e($val('contact_email', (string) ($user['email'] ?? ''))) ?>" placeholder="ad@gmail.com">
          </div>
          <div class="el-form-row" style="justify-content:center;">
            <label class="el-check" style="margin-top:22px;"><input type="checkbox" name="show_phone" value="1"<?= $showPhoneChecked ? ' checked' : '' ?>> Telefonu elanda göstər</label>
          </div>
        </div>
        <?php if ($userStore): ?>
          <div style="margin-top:14px; padding-top:14px; border-top:1px solid var(--el-line);">
            <label class="el-check"><input type="checkbox" name="as_store" value="1"<?= $asStoreChecked ? ' checked' : '' ?>> Bu elanı “<span data-sky-no-translate><?= e((string) $userStore['name']) ?></span>” mağazamın altında yerləşdir</label>
          </div>
        <?php endif; ?>
        <div style="margin-top:16px;">
          <label class="el-check"><input type="checkbox" name="agree" value="1" required> Elan qaydalarına uyğun olduğunu və məlumatların doğru olduğunu təsdiqləyirəm <span class="req">*</span></label>
        </div>
      </div>

      <div class="el-form-actions">
        <a class="el-btn el-btn-ghost" href="<?= e(el_url('index.php')) ?>">Ləğv et</a>
        <button type="submit" class="el-btn el-btn-accent el-btn-lg">Elanı yerləşdir</button>
      </div>
    </div>

    <aside class="el-tips">
      <h3>Yaxşı elanın sirləri</h3>
      <ul>
        <li>Başlıqda marka və modeli göstərin — alıcılar axtarışda tez tapır.</li>
        <li>Real, aydın və yaxşı işıqlı şəkillər yükləyin.</li>
        <li>Təsvirdə vəziyyət, yaş, zəmanət və əlavələr barədə yazın.</li>
        <li>Qiyməti bazar qiymətinə uyğun seçin.</li>
        <li>Şəxsi məlumatlarınızı (kart, şifrə) elanda paylaşmayın.</li>
      </ul>
    </aside>
  </form>
</div>

<script>
  window.EL_CATEGORIES = <?= json_encode($cats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<?php el_footer(); ?>
