<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/fitness-manager.php';
ob_start(static function (string $html): string { return sky_translate_document_html($html); });

$is_admin = isLoggedIn();

// Form post handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_member') {
        fit_add_member([
            'name' => trim($_POST['member_name'] ?? ''),
            'start_date' => $_POST['start_date'] ?? date('Y-m-d'),
            'duration_months' => (int)($_POST['duration_months'] ?? 1),
            'package_type' => $_POST['package_type'] ?? 'Aylıq',
            'days' => $_POST['days'] ?? 'Həftədə 3 dəfə'
        ]);
        header('Location: demo-fitness.php?saved=1');
        exit;
    } elseif ($action === 'save_product') {
        fit_save_product([
            'id' => $_POST['product_id'] ?? '',
            'title' => trim($_POST['product_title'] ?? ''),
            'desc' => trim($_POST['product_desc'] ?? ''),
            'price' => (float)($_POST['product_price'] ?? 0),
            'portion' => trim($_POST['product_portion'] ?? '1 porsiya')
        ]);
        header('Location: demo-fitness.php?product_saved=1');
        exit;
    }
}

$members = fit_get_members();
$catalog = fit_get_catalog();

$demo_texts = [
    'az' => [
        'banner_text' => 'Bu nümunə saytdır — Skyweb tərəfindən hazırlanmışdır',
        'back_to_sky' => 'Skyweb-ə Qayıt',
        'brand_name' => 'SkyGym',
        'brand_sub' => 'Peşəkar Fitness & İdarəetmə Paneli',
        'nav_schedule' => 'Cədvəl',
        'nav_nutrition' => 'Qida Reseptləri',
        'nav_store' => 'İdman Qidaları',
        'nav_members' => 'Üzv Qeydiyyatı',
        'nav_join' => 'Üzv Ol',
        'hero_badge' => 'MƏŞQÇİ İDARƏETMƏ SİSTEMİ',
        'hero_title_1' => 'Məşqçi və Zal',
        'hero_title_2' => 'İdarəetmə Mərkəzi.',
        'hero_desc' => 'Məşqçinin qida reseptləri, əlavələr satış barı, üzvlük müddətləri və gündəlik cədvəl — hamısı tək paneldə.',
        'store_title' => 'Virtual İdman Qidaları Barı',
        'store_sub' => 'Məşqçinin təyin etdiyi xüsusi əlavələr və porsiya qiymətləri.',
        'members_title' => 'Zal Üzvlərinin İzlənməsi',
        'members_sub' => 'Qeydiyyatda olanların başlanğıc tarixi və ödəniş bitmə müddəti.',
        'th_name' => 'Ad Soyad',
        'th_start' => 'Başlanğıc',
        'th_end' => 'Bitmə Tarixi',
        'th_package' => 'Paket',
        'th_days' => 'Məşq Günləri',
        'add_member_btn' => 'Yeni Üzv Əlavə Et',
        'save_product_btn' => 'Məhsul/Əlavə Əlavə Et',
        'footer_desc' => 'Bu fitness demo sistemi Skyweb tərəfindən peşəkar məşqçilər üçün hazırlanmışdır.',
        'all_rights' => 'Bütün hüquqlar qorunur.',
    ],
    'en' => [
        'banner_text' => 'This is a demo website — Created by Skyweb',
        'back_to_sky' => 'Back to Skyweb',
        'brand_name' => 'SkyGym',
        'brand_sub' => 'Professional Fitness & Management Panel',
        'nav_schedule' => 'Schedule',
        'nav_nutrition' => 'Nutrition Recipes',
        'nav_store' => 'Supplements Bar',
        'nav_members' => 'Members Registry',
        'nav_join' => 'Join Now',
        'hero_badge' => 'COACH MANAGEMENT SYSTEM',
        'hero_title_1' => 'Coach & Gym',
        'hero_title_2' => 'Management Center.',
        'hero_desc' => 'Coach nutrition recipes, supplement bar, member subscriptions, and schedule all in one place.',
        'store_title' => 'Virtual Supplements Bar',
        'store_sub' => 'Special supplements curated by the coach with per-portion pricing.',
        'members_title' => 'Gym Members Tracking',
        'members_sub' => 'Start date and subscription expiry tracking for registered athletes.',
        'th_name' => 'Full Name',
        'th_start' => 'Start Date',
        'th_end' => 'Expiry Date',
        'th_package' => 'Package',
        'th_days' => 'Workout Days',
        'add_member_btn' => 'Add New Member',
        'save_product_btn' => 'Save Product / Supplement',
        'footer_desc' => 'This fitness demo system was created by Skyweb for professional coaches.',
        'all_rights' => 'All rights reserved.',
    ],
    'tr' => [
        'banner_text' => 'Bu bir örnek sitedir — Skyweb tarafından hazırlanmıştır',
        'back_to_sky' => 'Skyweb\'e Dön',
        'brand_name' => 'SkyGym',
        'brand_sub' => 'Profesyonel Fitness & Yönetim Paneli',
        'nav_schedule' => 'Program',
        'nav_nutrition' => 'Beslenme Tarifleri',
        'nav_store' => 'Spor Gıdaları Barı',
        'nav_members' => 'Üye Kayıtları',
        'nav_join' => 'Üye Ol',
        'hero_badge' => 'ANTRENÖR YÖNETİM SİSTEMİ',
        'hero_title_1' => 'Antrenör ve Salon',
        'hero_title_2' => 'Yönetim Merkezi.',
        'hero_desc' => 'Antrenör beslenme tarifleri, takviye barı, üyelik süreleri ve günlük program tek panelde.',
        'store_title' => 'Sanal Spor Gıdaları Barı',
        'store_sub' => 'Antrenörün önerdiği özel takviyeler ve porsiyon fiyatları.',
        'members_title' => 'Salon Üyeleri Takibi',
        'members_sub' => 'Kayıtlı üyelerin başlangıç tarihi ve üyelik bitiş süreleri.',
        'th_name' => 'Ad Soyad',
        'th_start' => 'Başlangıç',
        'th_end' => 'Bitiş Tarihi',
        'th_package' => 'Paket',
        'th_days' => 'Antrenman Günleri',
        'add_member_btn' => 'Yeni Üye Ekle',
        'save_product_btn' => 'Ürün / Takviye Kaydet',
        'footer_desc' => 'Bu fitness demo sistemi Skyweb tarafından profesyonel antrenörler için geliştirilmiştir.',
        'all_rights' => 'Tüm hakları saklıdır.',
    ],
    'ru' => [
        'banner_text' => 'Это демонстрационный сайт — Создан в Skyweb',
        'back_to_sky' => 'Назад в Skyweb',
        'brand_name' => 'SkyGym',
        'brand_sub' => 'Профессиональный фитнес и панель управления',
        'nav_schedule' => 'Расписание',
        'nav_nutrition' => 'Рецепты питания',
        'nav_store' => 'Бар добавок',
        'nav_members' => 'Участники клуба',
        'nav_join' => 'Вступить',
        'hero_badge' => 'СИСТЕМА УПРАВЛЕНИЯ ТРЕНЕРА',
        'hero_title_1' => 'Тренер и Зал',
        'hero_title_2' => 'Центр Управления.',
        'hero_desc' => 'Рецепты питания тренера, бар добавок, абонементы и расписание в единой панели.',
        'store_title' => 'Виртуальный бар спортивного питания',
        'store_sub' => 'Специальные добавки от тренера с ценами за порцию.',
        'members_title' => 'Отслеживание членов клуба',
        'members_sub' => 'Даты начала и окончания абонементов зарегистрированных атлетов.',
        'th_name' => 'Имя Фамилия',
        'th_start' => 'Начало',
        'th_end' => 'Окончание',
        'th_package' => 'Пакет',
        'th_days' => 'Дни тренировок',
        'add_member_btn' => 'Добавить участника',
        'save_product_btn' => 'Сохранить продукт',
        'footer_desc' => 'Данная фитнес-система разработана Skyweb.',
        'all_rights' => 'Все права защищены.',
    ],
];

$lang = current_lang();
$t = $demo_texts[$lang] ?? $demo_texts['az'];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($t['brand_name']) ?> — <?= e($t['brand_sub']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --sky-bg: #001a1a;
      --sky-surface: #002525;
      --sky-card: #002d2d;
      --neon-cyan: #00FFFF;
      --neon-glow: rgba(0, 255, 255, 0.3);
      --electric-lime: #10b981;
      --amber: #f59e0b;
      --text-main: #f1f5f9;
      --text-muted: #94a3b8;
      --border-glass: rgba(0, 255, 255, 0.16);
      --font-heading: 'Outfit', sans-serif;
      --font-body: 'Inter', sans-serif;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      background-color: var(--sky-bg);
      background-image: 
        radial-gradient(circle at 10% 15%, rgba(0, 255, 255, 0.08) 0%, transparent 45%),
        radial-gradient(circle at 90% 60%, rgba(16, 185, 129, 0.07) 0%, transparent 45%);
      color: var(--text-main);
      font-family: var(--font-body);
      line-height: 1.6;
      overflow-x: hidden;
    }
    a { color: inherit; text-decoration: none; }
    button { font-family: inherit; cursor: pointer; border: none; }

    .sky-demo-bar {
      background: linear-gradient(90deg, #001010 0%, #002828 50%, #001010 100%);
      border-bottom: 1px solid var(--border-glass);
      padding: 8px 16px;
      font-size: 13px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 1000;
      backdrop-filter: blur(10px);
    }
    .demo-pill {
      background: rgba(0, 255, 255, 0.15);
      color: var(--neon-cyan);
      border: 1px solid var(--neon-cyan);
      padding: 2px 8px;
      border-radius: 999px;
      font-weight: 800;
      font-size: 11px;
    }
    .demo-back-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: var(--neon-cyan);
      font-weight: 600;
    }
    .demo-back-btn:hover { text-shadow: 0 0 10px var(--neon-cyan); }

    .navbar {
      max-width: 1100px;
      margin: 0 auto;
      padding: 16px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      font-family: var(--font-heading);
      font-weight: 900;
      font-size: 22px;
      color: #fff;
    }
    .brand svg { color: var(--neon-cyan); }
    .nav-links { display: flex; gap: 24px; list-style: none; font-size: 14px; font-weight: 600; }
    .nav-links a { color: var(--text-muted); transition: color 0.2s; }
    .nav-links a:hover { color: var(--neon-cyan); }
    .btn-nav {
      background: var(--neon-cyan);
      color: #000;
      font-weight: 800;
      padding: 8px 20px;
      border-radius: 999px;
      box-shadow: 0 0 15px var(--neon-glow);
      font-size: 13px;
    }

    .container { max-width: 1100px; margin: 0 auto; padding: 0 24px; }

    /* Compact Hero */
    .hero {
      border-radius: 20px;
      margin: 16px auto 40px;
      padding: 50px 36px;
      background: linear-gradient(135deg, rgba(0, 36, 36, 0.95) 0%, rgba(0, 16, 16, 0.98) 100%),
                  url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=1200&q=80') center/cover;
      border: 1px solid var(--border-glass);
      box-shadow: 0 20px 40px rgba(0,0,0,0.5);
    }
    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(0, 255, 255, 0.1);
      border: 1px solid var(--neon-cyan);
      color: var(--neon-cyan);
      padding: 4px 12px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 800;
      margin-bottom: 16px;
    }
    .hero h1 {
      font-family: var(--font-heading);
      font-size: clamp(32px, 5vw, 52px);
      line-height: 1.1;
      font-weight: 900;
      text-transform: uppercase;
      margin-bottom: 14px;
    }
    .hero h1 .highlight { color: var(--neon-cyan); text-shadow: 0 0 25px rgba(0, 255, 255, 0.3); }
    .hero p { font-size: 15px; color: #cbd5e1; max-width: 540px; margin-bottom: 24px; }

    .section-head { text-align: center; margin-bottom: 32px; }
    .section-head h2 { font-family: var(--font-heading); font-size: 26px; font-weight: 800; color: #fff; }
    .section-head p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

    /* Compact Cards & Grids */
    .grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
      margin-bottom: 50px;
    }
    .card-box {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      border-radius: 16px;
      padding: 24px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .card-box h3 { font-family: var(--font-heading); font-size: 18px; color: #fff; margin-bottom: 10px; }
    .card-box p { font-size: 13px; color: var(--text-muted); margin-bottom: 16px; line-height: 1.5; }

    /* Tables */
    .table-wrap {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      border-radius: 16px;
      overflow-x: auto;
      margin-bottom: 50px;
    }
    table { width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; }
    th, td { padding: 12px 16px; border-bottom: 1px solid rgba(255,255,255,0.06); }
    th { background: rgba(0,0,0,0.2); color: var(--neon-cyan); font-weight: 700; }
    td { color: #cbd5e1; }

    /* Forms */
    .admin-form {
      background: rgba(0, 30, 40, 0.9);
      border: 1px solid var(--border-glass);
      border-radius: 16px;
      padding: 24px;
      margin-bottom: 50px;
    }
    .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 14px; }
    .form-group { display: flex; flex-direction: column; gap: 4px; }
    .form-group label { font-size: 12px; font-weight: 700; color: #cbd5e1; }
    .form-group input, .form-group select {
      background: rgba(0, 18, 18, 0.8);
      border: 1px solid var(--border-glass);
      padding: 10px 14px;
      border-radius: 8px;
      color: #fff;
      font-family: inherit;
      outline: none;
      font-size: 13px;
    }
    .form-group input:focus { border-color: var(--neon-cyan); }
    .btn-submit {
      background: var(--neon-cyan);
      color: #000;
      font-weight: 900;
      padding: 10px 20px;
      border-radius: 8px;
      font-size: 13px;
      box-shadow: 0 0 15px var(--neon-glow);
    }

    footer {
      background: #001212;
      border-top: 1px solid var(--border-glass);
      padding: 30px 24px;
      text-align: center;
    }
    footer p { color: var(--text-muted); font-size: 12px; }

    @media (max-width: 768px) {
      .nav-links { display: none; }
      .hero { padding: 36px 20px; }
    }
  </style>
  <link rel="stylesheet" href="assets/demo-kit.css">
  <?= render_i18n_script() ?>
  <script src="../../assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
</head>
<body data-dk-demo="fitness" data-dk-accent="#00FFFF" data-dk-phone="994503936998" data-dk-sticky data-dk-action="submitBooking" data-dk-sticky-label="Rezerv">
  <script src="assets/demo-kit.js"></script>

  <!-- Demo Bar -->
  <div class="sky-demo-bar">
    <div style="display: flex; align-items: center; gap: 8px;">
      <span class="demo-pill">DEMO</span>
      <span><?= e($t['banner_text']) ?></span>
    </div>
    <a href="../../index.php?lang=<?= e($lang) ?>" class="demo-back-btn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
      <?= e($t['back_to_sky']) ?>
    </a>
  </div>

  <!-- Navbar -->
  <header class="navbar">
    <a href="#" class="brand">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <path d="M6 5v14M18 5v14M2 9h4M18 9h4M2 15h4M18 15h4M6 12h12"/>
      </svg>
      <?= e($t['brand_name']) ?>
    </a>
    <ul class="nav-links">
      <li><a href="#nutrition"><?= e($t['nav_nutrition']) ?></a></li>
      <li><a href="#store"><?= e($t['nav_store']) ?></a></li>
      <li><a href="#members"><?= e($t['nav_members']) ?></a></li>
    </ul>
    <a href="#members" class="btn-nav"><?= e($t['nav_join']) ?></a>
  </header>

  <main class="container">
    <!-- Hero -->
    <section class="hero">
      <span class="hero-badge"><?= e($t['hero_badge']) ?></span>
      <h1><?= e($t['hero_title_1']) ?><br><span class="highlight"><?= e($t['hero_title_2']) ?></span></h1>
      <p><?= e($t['hero_desc']) ?></p>
    </section>

    <!-- Nutrition Recipes (Coach created) -->
    <section id="nutrition">
      <div class="section-head">
        <h2><?= e($t['nav_nutrition']) ?></h2>
        <p>Məşqçi tərəfindən xüsusi hazırlanan təmiz qida menyuları</p>
      </div>

      <div class="grid-2">
        <div class="card-box">
          <div>
            <h3>🥗 Məşq Sonu Bərpa Kasesi</h3>
            <p>Toyuq sinəsi, avokado, kinóa və zeytun yağı. Təmiz zülal və sağlam yağ balansı.</p>
          </div>
          <span style="color:var(--electric-lime); font-size:12px; font-weight:700;">480 Kcal • 42g Protein</span>
        </div>
        <div class="card-box">
          <div>
            <h3>🥤 Enerji & Protein Kokteyli</h3>
            <p>Whey proteini, banan, fıstıq ezmesi və badam südü. Məşqdən 45 dəqiqə əvvəl.</p>
          </div>
          <span style="color:var(--electric-lime); font-size:12px; font-weight:700;">320 Kcal • 30g Protein</span>
        </div>
      </div>
    </section>

    <!-- Virtual Supplement Bar (Satış Barı) -->
    <section id="store">
      <div class="section-head">
        <h2><?= e($t['store_title']) ?></h2>
        <p><?= e($t['store_sub']) ?></p>
      </div>

      <div class="grid-2">
        <?php if (empty($catalog)): ?>
          <div class="card-box">
            <h3>Whey Protein Isolate</h3>
            <p>100% təmiz zülal izolyatı. Əzələ bərpası üçün.</p>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
              <strong style="color:var(--neon-cyan); font-size:18px;">4.50 AZN</strong>
              <span style="font-size:12px; background:rgba(0,255,255,0.1); padding:4px 8px; border-radius:6px;">1 porsiya</span>
            </div>
          </div>
          <div class="card-box">
            <h3>Pre-Workout Energy</h3>
            <p>Məşq öncəsi enerji və fokus artırıcı formula.</p>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
              <strong style="color:var(--neon-cyan); font-size:18px;">3.00 AZN</strong>
              <span style="font-size:12px; background:rgba(0,255,255,0.1); padding:4px 8px; border-radius:6px;">1 porsiya</span>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($catalog as $prod): ?>
            <div class="card-box">
              <div>
                <h3><?= e($prod['title']) ?></h3>
                <p><?= e($prod['desc']) ?></p>
              </div>
              <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
                <strong style="color:var(--neon-cyan); font-size:18px;"><?= number_format($prod['price'], 2) ?> AZN</strong>
                <span style="font-size:12px; background:rgba(0,255,255,0.1); padding:4px 8px; border-radius:6px;"><?= e($prod['portion']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if ($is_admin): ?>
        <form method="POST" class="admin-form">
          <h3 style="font-family:var(--font-heading); font-size:16px; margin-bottom:12px; color:var(--neon-cyan);">Məhsul / Əlavə Əlavə Et (Admin)</h3>
          <input type="hidden" name="action" value="save_product">
          <div class="form-row">
            <div class="form-group">
              <label>Məhsul Adı</label>
              <input type="text" name="product_title" required placeholder="Məs: BCAA Powder">
            </div>
            <div class="form-group">
              <label>Qiymət (AZN)</label>
              <input type="number" step="0.1" name="product_price" required placeholder="3.50">
            </div>
            <div class="form-group">
              <label>Porsiya Ölçüsü</label>
              <input type="text" name="product_portion" required placeholder="1 porsiya / 30g">
            </div>
          </div>
          <div class="form-group" style="margin-bottom:14px;">
            <label>Açıqlama</label>
            <input type="text" name="product_desc" placeholder="Məhsul haqqında qısa məlumat">
          </div>
          <button type="submit" class="btn-submit"><?= e($t['save_product_btn']) ?></button>
        </form>
      <?php endif; ?>
    </section>

    <!-- Members Registry Section -->
    <section id="members">
      <div class="section-head">
        <h2><?= e($t['members_title']) ?></h2>
        <p><?= e($t['members_sub']) ?></p>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><?= e($t['th_name']) ?></th>
              <th><?= e($t['th_start']) ?></th>
              <th><?= e($t['th_end']) ?></th>
              <th><?= e($t['th_package']) ?></th>
              <th><?= e($t['th_days']) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($members)): ?>
              <tr>
                <td colspan="5" style="text-align:center; color:var(--text-muted); padding:20px;">Hələ qeydiyyatda üzv yoxdur.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($members as $m): 
                $start = $m['start_date'] ?? date('Y-m-d');
                $months = (int)($m['duration_months'] ?? 1);
                $end = date('Y-m-d', strtotime($start . " + {$months} month"));
              ?>
                <tr>
                  <td><strong><?= e($m['name']) ?></strong></td>
                  <td><?= e($start) ?></td>
                  <td style="color:var(--electric-lime); font-weight:600;"><?= e($end) ?></td>
                  <td><?= e($m['package_type']) ?></td>
                  <td><?= e($m['days']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($is_admin): ?>
        <form method="POST" class="admin-form">
          <h3 style="font-family:var(--font-heading); font-size:16px; margin-bottom:12px; color:var(--neon-cyan);"><?= e($t['add_member_btn']) ?> (Admin)</h3>
          <input type="hidden" name="action" value="add_member">
          <div class="form-row">
            <div class="form-group">
              <label>Ad və Soyad</label>
              <input type="text" name="member_name" required placeholder="Elmir Qasımov">
            </div>
            <div class="form-group">
              <label>Başlanğıc Tarixi</label>
              <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
              <label>Müddət (Ay)</label>
              <select name="duration_months">
                <option value="1">1 Ay (Aylıq)</option>
                <option value="3">3 Ay</option>
                <option value="6">6 Ay</option>
                <option value="12">12 Ay (İllik)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Məşq Rejimi / Günlər</label>
              <input type="text" name="days" placeholder="Həftədə 3 dəfə (1, 3, 5)" required>
            </div>
          </div>
          <button type="submit" class="btn-submit"><?= e($t['add_member_btn']) ?></button>
        </form>
      <?php endif; ?>
    </section>
  </main>

  <footer>
    <p><?= e($t['footer_desc']) ?></p>
    <p style="margin-top: 4px;">&copy; <?= date('Y') ?> <?= e($t['brand_name']) ?>. <?= e($t['all_rights']) ?></p>
  </footer>
</body>
</html>
