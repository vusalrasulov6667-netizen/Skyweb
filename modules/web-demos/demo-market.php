<?php
require_once __DIR__ . '/../../config/lang.php';

$lang = isset($_GET['lang']) ? strtolower((string) $_GET['lang']) : 'az';
if (!in_array($lang, ['az', 'en', 'ru', 'tr'], true)) {
    $lang = 'az';
}

$t = [
    'az' => [
        'banner'  => 'Bu nümunə saytdır — Skyweb tərəfindən hazırlanmışdır',
        'back'    => 'Skyweb-ə Qayıt',
        'tagline' => 'Marketlər üçün Proqram',
        'soon'    => 'Bu bölmənin məzmunu hazırlanır.',
        'hint'    => 'Tezliklə satış, anbar və müştəri idarəetməsi burada görünəcək.',
        'footer'  => 'Bütün hüquqlar qorunur.',
    ],
    'en' => [
        'banner'  => 'This is a demo website — Created by Skyweb',
        'back'    => 'Back to Skyweb',
        'tagline' => 'Software for Grocery Stores',
        'soon'    => 'Content for this section is coming soon.',
        'hint'    => 'Sales, inventory and customer management will appear here shortly.',
        'footer'  => 'All rights reserved.',
    ],
    'ru' => [
        'banner'  => 'Это демо-сайт — создан Skyweb',
        'back'    => 'Вернуться на Skyweb',
        'tagline' => 'Программа для магазинов',
        'soon'    => 'Содержимое этого раздела готовится.',
        'hint'    => 'Продажи, склад и управление клиентами появятся здесь в ближайшее время.',
        'footer'  => 'Все права защищены.',
    ],
    'tr' => [
        'banner'  => 'Bu bir demo sitedir — Skyweb tarafından hazırlandı',
        'back'    => "Skyweb'e Dön",
        'tagline' => 'Marketler için Program',
        'soon'    => 'Bu bölümün içeriği hazırlanıyor.',
        'hint'    => 'Satış, depo ve müşteri yönetimi yakında burada görünecek.',
        'footer'  => 'Tüm hakları saklıdır.',
    ],
];
$s = $t[$lang];
$esc = static function (string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="<?= $esc($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SkyMarket — <?= $esc($s['tagline']) ?> | Skyweb.az</title>
  <meta name="robots" content="noindex, follow">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    :root {
      --accent: #22c55e;
      --accent-soft: rgba(34, 197, 94, 0.16);
      --text: #e8f1ff;
      --muted: #93a4bd;
      --line: rgba(148, 163, 184, 0.18);
    }
    html, body { height: 100%; }
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      color: var(--text);
      background:
        radial-gradient(1000px 520px at 12% -10%, rgba(34, 197, 94, 0.22), transparent 60%),
        radial-gradient(900px 480px at 92% 8%, rgba(0, 229, 255, 0.12), transparent 62%),
        #070d16;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }
    .demo-banner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 10px 18px;
      font-size: 0.78rem;
      letter-spacing: 0.02em;
      color: #d7f7e3;
      background: linear-gradient(90deg, rgba(34, 197, 94, 0.20), rgba(34, 197, 94, 0.06));
      border-bottom: 1px solid rgba(34, 197, 94, 0.28);
    }
    .demo-banner a {
      color: #d7f7e3;
      text-decoration: none;
      font-weight: 700;
      white-space: nowrap;
      border: 1px solid rgba(34, 197, 94, 0.5);
      border-radius: 999px;
      padding: 5px 14px;
      transition: background 0.2s ease, transform 0.2s ease;
    }
    .demo-banner a:hover { background: rgba(34, 197, 94, 0.2); transform: translateY(-1px); }
    main {
      flex: 1;
      display: grid;
      place-items: center;
      padding: 48px 20px;
    }
    .card {
      width: min(620px, 100%);
      text-align: center;
      padding: 48px 32px;
      border-radius: 26px;
      border: 1px solid var(--line);
      background: linear-gradient(160deg, rgba(16, 27, 45, 0.94), rgba(9, 16, 28, 0.96));
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.04);
      backdrop-filter: blur(14px);
    }
    .logo {
      width: 86px;
      height: 86px;
      margin: 0 auto 22px;
      border-radius: 24px;
      display: grid;
      place-items: center;
      font-size: 2.3rem;
      background: var(--accent-soft);
      border: 1px solid rgba(34, 197, 94, 0.45);
      box-shadow: 0 18px 40px rgba(34, 197, 94, 0.22);
    }
    h1 {
      margin: 0 0 6px;
      font-size: clamp(1.9rem, 4vw, 2.6rem);
      letter-spacing: -0.02em;
    }
    .tagline {
      margin: 0 0 26px;
      font-size: 1rem;
      font-weight: 600;
      color: var(--accent);
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }
    .soon {
      margin: 0 0 10px;
      font-size: 1.08rem;
      font-weight: 600;
    }
    .hint {
      margin: 0;
      font-size: 0.92rem;
      line-height: 1.6;
      color: var(--muted);
    }
    .dots { display: inline-flex; gap: 7px; margin-top: 26px; }
    .dots span {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--accent);
      opacity: 0.28;
      animation: pulse 1.4s ease-in-out infinite;
    }
    .dots span:nth-child(2) { animation-delay: 0.18s; }
    .dots span:nth-child(3) { animation-delay: 0.36s; }
    @keyframes pulse {
      0%, 100% { opacity: 0.2; transform: scale(0.85); }
      50% { opacity: 1; transform: scale(1); }
    }
    footer {
      padding: 18px;
      text-align: center;
      font-size: 0.76rem;
      color: var(--muted);
      border-top: 1px solid var(--line);
    }
    @media (max-width: 520px) {
      .card { padding: 38px 20px; border-radius: 20px; }
      .demo-banner { font-size: 0.72rem; padding: 9px 12px; }
    }
    @media (prefers-reduced-motion: reduce) {
      .dots span { animation: none; opacity: 0.6; }
    }
  </style>
</head>
<body>
  <div class="demo-banner">
    <span><?= $esc($s['banner']) ?></span>
    <a href="../../index.php?lang=<?= $esc($lang) ?>"><?= $esc($s['back']) ?></a>
  </div>

  <main>
    <section class="card" aria-labelledby="market-title">
      <div class="logo" aria-hidden="true">🛒</div>
      <h1 id="market-title">SkyMarket</h1>
      <p class="tagline"><?= $esc($s['tagline']) ?></p>
      <p class="soon"><?= $esc($s['soon']) ?></p>
      <p class="hint"><?= $esc($s['hint']) ?></p>
      <div class="dots" aria-hidden="true"><span></span><span></span><span></span></div>
    </section>
  </main>

  <footer>© <?= date('Y') ?> Skyweb.az — <?= $esc($s['footer']) ?></footer>
</body>
</html>
