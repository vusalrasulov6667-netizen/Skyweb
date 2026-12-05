<?php
require_once __DIR__ . '/../../config/lang.php';
ob_start(static function (string $html): string { return sky_translate_document_html($html); });

$demo_texts = [
    'az' => [
        'banner_text' => 'Bu nümunə saytdır — Skyweb tərəfindən hazırlanmışdır',
        'back_to_sky' => 'Skyweb-ə Qayıt',
        'brand_name' => 'APEXFIT',
        'brand_sub' => 'Peşəkar Fitness & Sağlamlıq Studiyası',
        'nav_schedule' => 'Məşq Cədvəli',
        'nav_programs' => 'Fitness Proqramı',
        'nav_nutrition' => 'Qida Resepti',
        'nav_trainers' => 'Məşqçi',
        'nav_gallery' => 'Zal',
        'nav_join' => 'Rezerv Et',
        'hero_badge' => 'BAKININ MÜASİR FİTNESS MƏRKƏZİ',
        'hero_title_1' => 'Formada Qal.',
        'hero_title_2' => 'Sağlam Yaşa.',
        'hero_desc' => 'Peşəkar trenajorlar, fərdi yanaşma və sağlam qidalanma dəstəyi ilə istədiyiniz bədən quruluşuna nail olun.',
        'hero_cta' => 'Məşqə Yazıl',
        'hero_watch' => 'Zalı Kəşf Et',
        'schedule_title' => 'Fitness & Kardio Cədvəli',
        'schedule_sub' => 'Həftə içi və həftə sonu qrup məşqləri.',
        'book_class' => 'Yer Bron Et',
        'nutrition_title' => 'Məşqçinin Qida Resepti',
        'nutrition_sub' => 'Əzələ kütləsini qorumaq və təmiz enerji toplamaq üçün xüsusi peşəkar menyu.',
        'recipe_name' => 'Yüksək Proteinli Fit Kasa',
        'recipe_desc' => 'Təmiz toyuq sinəsi, avokado, kinóa və təzə göyərtilərdən ibarət bərpaedici məşq sonu yeməyi.',
        'recipe_calories' => '480 Kcal • 42g Protein • 12g Yağ',
        'trainers_title' => 'Baş Məşqçi',
        'form_title' => 'Məşqə Onlayn Yazıl',
        'form_sub' => 'Məlumatlarınızı qeyd edin, menecerimiz tezliklə əlaqə saxlasın.',
        'form_name' => 'Adınız və Soyadınız',
        'form_phone' => 'Əlaqə Nömrəsi',
        'form_submit' => 'Müraciəti Göndər',
        'footer_desc' => 'Bu demo fitness klubları üçün Skyweb tərəfindən hazırlanmışdır.',
        'all_rights' => 'Bütün hüquqlar qorunur.',
    ],
    'en' => [
        'banner_text' => 'This is a demo website — Created by Skyweb',
        'back_to_sky' => 'Back to Skyweb',
        'brand_name' => 'APEXFIT',
        'brand_sub' => 'Professional Fitness & Wellness Studio',
        'nav_schedule' => 'Schedule',
        'nav_programs' => 'Fitness Program',
        'nav_nutrition' => 'Nutrition Recipe',
        'nav_trainers' => 'Coach',
        'nav_gallery' => 'Facility',
        'nav_join' => 'Book Now',
        'hero_badge' => 'MODERN FITNESS CENTER',
        'hero_title_1' => 'Stay Fit.',
        'hero_title_2' => 'Live Healthy.',
        'hero_desc' => 'Achieve your dream physique with professional equipment, personal guidance, and proper nutrition support.',
        'hero_cta' => 'Book Workout',
        'hero_watch' => 'Take Tour',
        'schedule_title' => 'Fitness & Cardio Schedule',
        'schedule_sub' => 'Daily group training and cardio sessions.',
        'book_class' => 'Book Spot',
        'nutrition_title' => 'Coach’s Nutrition Recipe',
        'nutrition_sub' => 'Special professional meal plan for clean energy and muscle maintenance.',
        'recipe_name' => 'High Protein Fit Bowl',
        'recipe_desc' => 'Clean chicken breast, avocado, quinoa, and fresh greens for optimal post-workout recovery.',
        'recipe_calories' => '480 Kcal • 42g Protein • 12g Fat',
        'trainers_title' => 'Head Coach',
        'form_title' => 'Online Booking',
        'form_sub' => 'Fill in your details and our manager will reach out shortly.',
        'form_name' => 'Full Name',
        'form_phone' => 'Phone Number',
        'form_submit' => 'Submit Request',
        'footer_desc' => 'This demo was created by Skyweb for fitness clubs.',
        'all_rights' => 'All rights reserved.',
    ],
    'tr' => [
        'banner_text' => 'Bu bir örnek sitedir — Skyweb tarafından hazırlanmıştır',
        'back_to_sky' => 'Skyweb\'e Dön',
        'brand_name' => 'APEXFIT',
        'brand_sub' => 'Profesyonel Fitness & Sağlık Stüdyosu',
        'nav_schedule' => 'Ders Programı',
        'nav_programs' => 'Fitness Programı',
        'nav_nutrition' => 'Beslenme Tarifi',
        'nav_trainers' => 'Eğitmen',
        'nav_gallery' => 'Salon',
        'nav_join' => 'Rezervasyon',
        'hero_badge' => 'MODERN FİTNESS MERKEZİ',
        'hero_title_1' => 'Formda Kal.',
        'hero_title_2' => 'Sağlıklı Yaşa.',
        'hero_desc' => 'Profesyonel ekipmanlar, kişisel rehberlik ve sağlıklı beslenme desteği ile hayalinizdeki fiziksel forma ulaşın.',
        'hero_cta' => 'Antrenman Al',
        'hero_watch' => 'Salonu İncele',
        'schedule_title' => 'Fitness & Kardiyo Programı',
        'schedule_sub' => 'Haftalık grup ve bireysel antrenman saatleri.',
        'book_class' => 'Yer Ayırt',
        'nutrition_title' => 'Antrenörün Beslenme Tarifi',
        'nutrition_sub' => 'Kas kütlesini korumak ve temiz enerji toplamak için özel profesyonel menü.',
        'recipe_name' => 'Yüksek Proteinli Fit Kase',
        'recipe_desc' => 'Temiz tavuk göğsü, avokado, kinoa ve taze yeşilliklerden oluşan antrenman sonrası öğünü.',
        'recipe_calories' => '480 Kcal • 42g Protein • 12g Yağ',
        'trainers_title' => 'Baş Antrenör',
        'form_title' => 'Online Randevu',
        'form_sub' => 'Bilgilerinizi bırakın, yöneticimiz sizinle iletişime geçsin.',
        'form_name' => 'Adınız Soyadınız',
        'form_phone' => 'Telefon Numaranız',
        'form_submit' => 'Talep Gönder',
        'footer_desc' => 'Bu demo spor salonları için Skyweb tarafından geliştirilmiştir.',
        'all_rights' => 'Tüm hakları saklıdır.',
    ],
    'ru' => [
        'banner_text' => 'Это демонстрационный сайт — Создан в Skyweb',
        'back_to_sky' => 'Назад в Skyweb',
        'brand_name' => 'APEXFIT',
        'brand_sub' => 'Профессиональный фитнес и веллнесс',
        'nav_schedule' => 'Расписание',
        'nav_programs' => 'Фитнес-программа',
        'nav_nutrition' => 'Рецепт питания',
        'nav_trainers' => 'Тренер',
        'nav_gallery' => 'Клуб',
        'nav_join' => 'Запись',
        'hero_badge' => 'СОВРЕМЕННЫЙ ФИТНЕС-ЦЕНТР',
        'hero_title_1' => 'Будь в форме.',
        'hero_title_2' => 'Живи здорово.',
        'hero_desc' => 'Достигайте целей с передовыми тренажерами, индивидуальным подходом и поддержкой питания.',
        'hero_cta' => 'Записаться',
        'hero_watch' => 'Обзор',
        'schedule_title' => 'Расписание фитнеса',
        'schedule_sub' => 'Групповые и персональные тренировки.',
        'book_class' => 'Забронировать',
        'nutrition_title' => 'Рецепт питания от тренера',
        'nutrition_sub' => 'Специальное профессиональное меню для восстановления сил.',
        'recipe_name' => 'Протеиновая Фит-Чаша',
        'recipe_desc' => 'Куриная грудка, авокадо, киноа и свежая зелень для идеального восстановления после нагрузок.',
        'recipe_calories' => '480 ккал • 42г белка • 12г жиров',
        'trainers_title' => 'Главный тренер',
        'form_title' => 'Онлайн запись',
        'form_sub' => 'Оставьте заявку, и мы свяжемся с вами.',
        'form_name' => 'Ваше имя',
        'form_phone' => 'Номер телефона',
        'form_submit' => 'Отправить',
        'footer_desc' => 'Демонстрационный сайт разработан Skyweb.',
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
    .hero h1 .highlight {
      color: var(--neon-cyan);
      text-shadow: 0 0 25px rgba(0, 255, 255, 0.3);
    }
    .hero p { font-size: 15px; color: #cbd5e1; max-width: 540px; margin-bottom: 24px; }
    .hero-btns { display: flex; gap: 12px; flex-wrap: wrap; }
    .btn-primary {
      background: var(--neon-cyan);
      color: #000;
      font-weight: 900;
      font-size: 14px;
      padding: 12px 28px;
      border-radius: 999px;
      box-shadow: 0 0 20px var(--neon-glow);
    }
    .btn-outline {
      background: rgba(255,255,255,0.05);
      border: 1px solid var(--border-glass);
      color: #fff;
      font-weight: 700;
      font-size: 14px;
      padding: 12px 24px;
      border-radius: 999px;
    }

    .section-head { text-align: center; margin-bottom: 32px; }
    .section-head h2 { font-family: var(--font-heading); font-size: 28px; font-weight: 800; color: #fff; }
    .section-head p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

    /* Compact Schedule Grid */
    .schedule-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: 16px;
      margin-bottom: 50px;
    }
    .class-card {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      border-radius: 14px;
      padding: 18px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .class-time {
      color: var(--neon-cyan);
      font-weight: 800;
      font-size: 13px;
      margin-bottom: 6px;
      display: flex;
      justify-content: space-between;
    }
    .class-card h3 { font-family: var(--font-heading); font-size: 16px; color: #fff; margin-bottom: 8px; }
    .class-meta { font-size: 12px; color: var(--text-muted); margin-bottom: 14px; }
    .btn-book {
      background: rgba(0, 255, 255, 0.1);
      border: 1px solid var(--neon-cyan);
      color: var(--neon-cyan);
      font-weight: 700;
      padding: 8px;
      border-radius: 8px;
      text-align: center;
      font-size: 13px;
    }
    .btn-book:hover { background: var(--neon-cyan); color: #000; }

    /* Nutrition Recipe Section */
    .nutrition-card {
      background: linear-gradient(135deg, rgba(0,40,40,0.85) 0%, rgba(0,20,20,0.95) 100%);
      border: 1px solid var(--border-glass);
      border-radius: 20px;
      padding: 28px;
      display: grid;
      grid-template-columns: 240px 1fr;
      gap: 24px;
      align-items: center;
      margin-bottom: 50px;
    }
    .nutrition-img {
      width: 100%;
      height: 160px;
      object-fit: cover;
      border-radius: 12px;
      border: 1px solid var(--border-glass);
    }
    .nutrition-info h3 { font-family: var(--font-heading); font-size: 20px; color: #fff; margin-bottom: 6px; }
    .nutrition-info p { font-size: 13px; color: var(--text-muted); margin-bottom: 12px; line-height: 1.5; }
    .nutrition-badge {
      display: inline-block;
      background: rgba(16, 185, 129, 0.15);
      border: 1px solid var(--electric-lime);
      color: var(--electric-lime);
      padding: 4px 10px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 700;
    }

    /* Booking Form Section */
    .join-section {
      background: linear-gradient(135deg, #002b2b 0%, #001919 100%);
      border: 1px solid var(--border-glass);
      border-radius: 20px;
      padding: 36px;
      max-width: 600px;
      margin: 0 auto 60px;
    }
    .join-form { display: flex; flex-direction: column; gap: 14px; margin-top: 20px; }
    .form-group { display: flex; flex-direction: column; gap: 4px; }
    .form-group label { font-size: 12px; font-weight: 700; color: #cbd5e1; }
    .form-group input {
      background: rgba(0, 18, 18, 0.8);
      border: 1px solid var(--border-glass);
      padding: 10px 14px;
      border-radius: 8px;
      color: #fff;
      font-family: inherit;
      outline: none;
      font-size: 14px;
    }
    .form-group input:focus { border-color: var(--neon-cyan); }
    .btn-submit {
      background: var(--neon-cyan);
      color: #000;
      font-weight: 900;
      padding: 12px;
      border-radius: 8px;
      font-size: 14px;
      margin-top: 6px;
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
      .nutrition-card { grid-template-columns: 1fr; }
      .nutrition-img { height: 180px; }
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
      <li><a href="#schedule"><?= e($t['nav_schedule']) ?></a></li>
      <li><a href="#nutrition"><?= e($t['nav_nutrition']) ?></a></li>
      <li><a href="#join"><?= e($t['nav_join']) ?></a></li>
    </ul>
    <a href="#join" class="btn-nav"><?= e($t['nav_join']) ?></a>
  </header>

  <main class="container">
    <!-- Hero -->
    <section class="hero">
      <span class="hero-badge"><?= e($t['hero_badge']) ?></span>
      <h1><?= e($t['hero_title_1']) ?><br><span class="highlight"><?= e($t['hero_title_2']) ?></span></h1>
      <p><?= e($t['hero_desc']) ?></p>
      <div class="hero-btns">
        <a href="#join" class="btn-primary"><?= e($t['hero_cta']) ?></a>
        <a href="#schedule" class="btn-outline"><?= e($t['hero_watch']) ?></a>
      </div>
    </section>

    <!-- Schedule Section -->
    <section id="schedule" style="margin-bottom: 50px;">
      <div class="section-head">
        <h2><?= e($t['schedule_title']) ?></h2>
        <p><?= e($t['schedule_sub']) ?></p>
      </div>

      <div class="schedule-grid">
        <div class="class-card">
          <div>
            <div class="class-time"><span>08:00 - 09:30</span><span>Fitness</span></div>
            <h3>Səhər Kardio & Tonus</h3>
            <div class="class-meta">🥋 Kamran M. • 📍 Zal 1</div>
          </div>
          <button class="btn-book" onclick="bookClass('Səhər Kardio & Tonus')"><?= e($t['book_class']) ?></button>
        </div>
        <div class="class-card">
          <div>
            <div class="class-time"><span>18:30 - 20:00</span><span>Full Body</span></div>
            <h3>Əzələ İnkişafı & Güc</h3>
            <div class="class-meta">🥋 Kamran M. • 📍 Əsas Trenajor</div>
          </div>
          <button class="btn-book" onclick="bookClass('Əzələ İnkişafı & Güc')"><?= e($t['book_class']) ?></button>
        </div>
        <div class="class-card">
          <div>
            <div class="class-time"><span>19:30 - 21:00</span><span>Stretching</span></div>
            <h3>Bədən Çevikliyi & Bərpa</h3>
            <div class="class-meta">🥋 Aysel Ə. • 📍 Studio 2</div>
          </div>
          <button class="btn-book" onclick="bookClass('Bədən Çevikliyi & Bərpa')"><?= e($t['book_class']) ?></button>
        </div>
      </div>
    </section>

    <!-- Nutrition Recipe Section -->
    <section id="nutrition">
      <div class="section-head">
        <h2><?= e($t['nutrition_title']) ?></h2>
        <p><?= e($t['nutrition_sub']) ?></p>
      </div>

      <div class="nutrition-card">
        <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=600&q=80" alt="Nutrition" class="nutrition-img">
        <div class="nutrition-info">
          <h3><?= e($t['recipe_name']) ?></h3>
          <p><?= e($t['recipe_desc']) ?></p>
          <span class="nutrition-badge"><?= e($t['recipe_calories']) ?></span>
        </div>
      </div>
    </section>

    <!-- Booking Form Section -->
    <section id="join" class="join-section">
      <div class="section-head" style="margin-bottom: 20px;">
        <h2><?= e($t['form_title']) ?></h2>
        <p><?= e($t['form_sub']) ?></p>
      </div>
      <form class="join-form" onsubmit="event.preventDefault(); alert('<?= e($t['form_submit']) ?> — OK!');">
        <div class="form-group">
          <label><?= e($t['form_name']) ?></label>
          <input type="text" required placeholder="Ad Soyad">
        </div>
        <div class="form-group">
          <label><?= e($t['form_phone']) ?></label>
          <input type="tel" required placeholder="+994 (50) 000-00-00">
        </div>
        <button type="submit" class="btn-submit"><?= e($t['form_submit']) ?></button>
      </form>
    </section>
  </main>

  <footer>
    <p><?= e($t['footer_desc']) ?></p>
    <p style="margin-top: 4px;">&copy; <?= date('Y') ?> APEXFIT. <?= e($t['all_rights']) ?></p>
  </footer>
</body>
</html>
