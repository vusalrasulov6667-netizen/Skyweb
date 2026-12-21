<?php
/**
 * SkyWeb Satış Elanları — store directory + create / edit own store
 */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$pdo = el_db();
$user = el_user();
$cats = el_categories();
$cities = el_cities();

$editMode = !empty($_GET['edit']) && $user;
$myStore = $user ? el_user_store((int) $user['id']) : null;
$showForm = $user && (isset($_GET['create']) || $editMode);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_store') {
    if (!$user) {
        el_redirect(el_login_url(el_url('magazalar.php')));
    }
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Təhlükəsizlik xətası. Yenidən cəhd edin.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'diger'));
        $city = trim((string) ($_POST['city'] ?? 'Bakı'));
        $address = trim((string) ($_POST['address'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors[] = 'Mağaza adı 2–150 simvol arasında olmalıdır.';
        }
        if (!isset($cats[$category])) {
            $errors[] = 'Mağaza kateqoriyası seçin.';
        }
        if (!in_array($city, $cities, true)) {
            $errors[] = 'Şəhər seçin.';
        }
        if ($phone !== '' && !sky_phone_variants($phone)) {
            $errors[] = 'Telefon nömrəsi düzgün deyil.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'E-poçt ünvanı düzgün deyil.';
        }
        if (mb_strlen($description) > 2000) {
            $description = mb_substr($description, 0, 2000, 'UTF-8');
        }
        if (mb_strlen($address) > 200) {
            $address = mb_substr($address, 0, 200, 'UTF-8');
        }
        if (function_exists('sky_check_profanity') && $name !== '') {
            $check = sky_check_profanity($name . ' ' . $description);
            if (empty($check['clean'])) {
                $errors[] = 'Mağaza adı və ya təsvirində qadağan olunmuş ifadələr var.';
            }
        }

        if (!$errors) {
            try {
                $now = date('Y-m-d H:i:s');
                $existing = el_user_store((int) $user['id']);
                if ($existing) {
                    $slug = el_unique_store_slug($name, (int) $existing['id']);
                    $upd = $pdo->prepare('UPDATE sky_stores SET name = ?, slug = ?, category = ?, city = ?, address = ?, phone = ?, email = ?, description = ?, updated_at = ? WHERE id = ?');
                    $upd->execute([$name, $slug, $category, $city, $address, $phone, $email, $description, $now, (int) $existing['id']]);
                    el_flash('success', 'Mağaza məlumatları yeniləndi.');
                } else {
                    $slug = el_unique_store_slug($name);
                    $ins = $pdo->prepare('INSERT INTO sky_stores (user_id, name, slug, category, city, address, phone, email, description, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $ins->execute([(int) $user['id'], $name, $slug, $category, $city, $address, $phone, $email, $description, 'active', $now, $now]);
                    el_flash('success', 'Mağazanız yaradıldı! Artıq elanları mağazanıza bağlaya bilərsiniz.');
                }
                el_redirect('magazalar.php');
            } catch (Throwable $e) {
                error_log('[elanlar/store] ' . $e->getMessage());
                $errors[] = 'Mağazanı saxlamaq mümkün olmadı. Yenidən cəhd edin.';
            }
        }
    }
}

$stores = [];
$totalStores = 0;
try {
    $totalStores = (int) $pdo->query("SELECT COUNT(*) FROM sky_stores WHERE status = 'active'")->fetchColumn();
    $stores = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM sky_ads a WHERE a.store_id = s.id AND a.status = 'active') AS ad_count
                           FROM sky_stores s WHERE s.status = 'active' ORDER BY ad_count DESC, s.created_at DESC LIMIT 60")->fetchAll();
} catch (Throwable $e) {
    $stores = [];
}

el_header('Mağazalar', 'stores');
?>

<div class="el-container">
  <nav class="el-breadcrumbs" aria-label="Naviqasiya">
    <a href="<?= e(el_url('index.php')) ?>">Ana səhifə</a>
    <span class="sep">/</span>
    <span>Mağazalar</span>
  </nav>

  <div class="el-pagehead">
    <div>
      <h1>Mağazalar</h1>
      <p><?= (int) $totalStores ?> aktiv mağaza · etibarlı satıcıların vitrinləri</p>
    </div>
    <?php if (!$user): ?>
      <a class="el-btn el-btn-accent" href="<?= e(el_login_url(el_url('magazalar.php?create=1'))) ?>">Mağaza yarat</a>
    <?php elseif (!$myStore): ?>
      <a class="el-btn el-btn-accent" href="<?= e(el_url('magazalar.php?create=1')) ?>">+ Mağaza yarat</a>
    <?php else: ?>
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a class="el-btn el-btn-primary" href="<?= e(el_store_url($myStore)) ?>">Mağazama keç</a>
        <a class="el-btn el-btn-ghost" href="<?= e(el_url('magazalar.php?edit=1')) ?>">Mağazanı redaktə et</a>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($showForm): ?>
    <?php
    $form = $_POST ?: ($myStore ?: []);
    $fv = static function (string $k, string $d = '') use ($form): string { return trim((string) ($form[$k] ?? $d)); };
    $isEdit = $myStore !== null;
    ?>
    <div class="el-form-card" id="storeForm" style="max-width:820px; margin-bottom:24px;">
      <h2><?= $isEdit ? 'Mağazanı redaktə et' : 'Yeni mağaza yarat' ?></h2>
      <p class="el-hint">Mağaza səhifənizdə bütün elanlarınız bir vitrində göstəriləcək. Hər istifadəçinin bir mağazası ola bilər.</p>
      <?php if ($errors): ?>
        <div class="el-alert el-alert-error" style="margin:0 0 16px; flex-direction:column; align-items:flex-start;">
          <strong>Xəta baş verdi:</strong>
          <ul style="margin:6px 0 0; padding-left:20px; font-weight:500;">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <form action="<?= e(el_url('magazalar.php')) ?>" method="post">
        <input type="hidden" name="action" value="save_store">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="el-form-grid">
          <div class="el-form-row">
            <label for="stName">Mağaza adı <span class="req">*</span></label>
            <input class="el-input" type="text" name="name" id="stName" maxlength="150" required value="<?= e($fv('name')) ?>" placeholder="Məsələn: Vusal Electronics">
          </div>
          <div class="el-form-row">
            <label for="stCategory">Kateqoriya <span class="req">*</span></label>
            <select class="el-select" name="category" id="stCategory" required>
              <?php foreach ($cats as $slug => $c): ?>
                <option value="<?= e($slug) ?>"<?= $fv('category', 'diger') === $slug ? ' selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="el-form-row">
            <label for="stCity">Şəhər <span class="req">*</span></label>
            <select class="el-select" name="city" id="stCity" required>
              <?php foreach ($cities as $c): ?>
                <option value="<?= e($c) ?>"<?= $fv('city', 'Bakı') === $c ? ' selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="el-form-row">
            <label for="stAddress">Ünvan</label>
            <input class="el-input" type="text" name="address" id="stAddress" maxlength="200" value="<?= e($fv('address')) ?>" placeholder="Məsələn: Nizami küç. 25">
          </div>
          <div class="el-form-row">
            <label for="stPhone">Telefon</label>
            <input class="el-input" type="tel" name="phone" id="stPhone" maxlength="40" value="<?= e($fv('phone', (string) ($user['phone'] ?? ''))) ?>" placeholder="+994 50 123 45 67">
          </div>
          <div class="el-form-row">
            <label for="stEmail">E-poçt</label>
            <input class="el-input" type="email" name="email" id="stEmail" maxlength="160" value="<?= e($fv('email', (string) ($user['email'] ?? ''))) ?>">
          </div>
          <div class="el-form-row el-span-2">
            <label for="stDesc">Mağaza haqqında</label>
            <textarea class="el-textarea" name="description" id="stDesc" maxlength="2000" placeholder="Nə satırsınız, iş saatları, çatdırılma və zəmanət şərtləri..."><?= e($fv('description')) ?></textarea>
          </div>
        </div>
        <div class="el-form-actions" style="margin-top:16px;">
          <a class="el-btn el-btn-ghost" href="<?= e(el_url('magazalar.php')) ?>">Ləğv et</a>
          <button type="submit" class="el-btn el-btn-accent"><?= $isEdit ? 'Yadda saxla' : 'Mağaza yarat' ?></button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <?php if ($stores): ?>
    <div class="el-storegrid">
      <?php foreach ($stores as $st): ?>
        <a class="el-storecard" href="<?= e(el_store_url($st)) ?>">
          <div class="el-store-top">
            <span class="el-store-logo" data-sky-no-translate><?= e(el_initials((string) $st['name'])) ?></span>
            <span>
              <span class="el-store-name" data-sky-no-translate><?= e((string) $st['name']) ?></span>
              <span class="el-store-meta"><?= e(el_cat_name((string) $st['category'])) ?> · <?= e((string) $st['city']) ?></span>
            </span>
          </div>
          <p class="el-store-desc"<?= $st['description'] ? ' data-sky-no-translate' : '' ?>><?= e((string) ($st['description'] ?: 'Mağaza təsviri əlavə edilməyib.')) ?></p>
          <span class="el-store-foot"><?= (int) $st['ad_count'] ?> aktiv elan · Mağazaya keç →</span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="el-empty">
      <div class="el-empty-icon"><?= el_cat_icon('magazalar') ?></div>
      <h3>Hələ mağaza yoxdur</h3>
      <p>İlk mağazanı siz yaradın və elanlarınızı bir vitrində toplayın.</p>
      <a class="el-btn el-btn-primary" href="<?= e($user ? el_url('magazalar.php?create=1') : el_login_url(el_url('magazalar.php?create=1'))) ?>">Mağaza yarat</a>
    </div>
  <?php endif; ?>
</div>

<?php el_footer(); ?>
