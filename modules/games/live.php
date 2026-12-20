<?php
/**
 * SKYWEB.AZ — Canlı Viktorina Müsabiqəsi
 * Yayın TikTok / YouTube / Instagram-da, oyun və müştəri bazası burada.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/live-quiz.php';
ob_start(static function (string $html): string { return sky_translate_document_html($html); });

$rawCode = strtoupper((string) ($_GET['room'] ?? ''));
$roomCode = preg_match('/^[A-Z0-9]{6}$/', $rawCode) ? $rawCode : '';
$canHost = isLoggedIn();
$forceHost = isset($_GET['host']) && $canHost;

// Bir mövzudan bir nümunə sual — təlimatdakı "Suallar" bölməsi üçün.
$sampleQuestions = [];
$topicLabels = [
  'Azərbaycan coğrafiyası' => 'Coğrafiya',
  'Azərbaycan tarixi' => 'Tarix',
  'Azərbaycan idmanı' => 'İdman',
  'Azərbaycan incəsənəti' => 'İncəsənət',
  'Azərbaycan təbiəti' => 'Təbiət',
];
foreach (sky_live_questions() as $sqIndex => $sq) {
  if (isset($sampleQuestions[$sq['topic']])) continue;
  $demo = sky_live_question($sqIndex);
  $demo['label'] = $topicLabels[$sq['topic']] ?? $sq['topic'];
  $sampleQuestions[$sq['topic']] = $demo;
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e(__('games_panel_desc', 'Skyweb.az — Biznesiniz üçün Viktorina, Tapmaca, İdman kimi interaktiv mini oyunlar sifariş edin.')) ?>">
  <title><?= e(__('Canlı Viktorina Müsabiqəsi', 'Canlı Viktorina Müsabiqəsi')) ?> — <?= SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/sky.css?v=<?= sky_asset_ver('assets/css/sky.css') ?>">
  <?= render_i18n_script() ?>
  <script defer src="<?= SITE_URL ?>/assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop stop-color='%2322d3ee'/%3E%3Cstop offset='.55' stop-color='%238b5cf6'/%3E%3Cstop offset='1' stop-color='%23f472b6'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='%230b1020'/%3E%3Ccircle cx='32' cy='32' r='9' fill='url(%23g)'/%3E%3Cpath d='M18 18a20 20 0 0 0 0 28M46 18a20 20 0 0 1 0 28' stroke='url(%23g)' stroke-width='4' fill='none' stroke-linecap='round'/%3E%3C/svg%3E">
  <style>
    :root { --lq-bg:#080b16; --lq-card:rgba(20,26,48,.82); --lq-line:rgba(148,163,184,.16); --lq-text:#eef2ff; --lq-muted:#98a2b8; }
    body.lq-body { margin:0; min-height:100vh; background:var(--lq-bg); color:var(--lq-text); font-family:'Outfit',system-ui,sans-serif; font-size:15px; line-height:1.55; overflow-x:hidden; }
    .lq-bg { position:fixed; inset:0; pointer-events:none; z-index:0; background:radial-gradient(900px 520px at 12% -8%,rgba(34,211,238,.16),transparent 62%),radial-gradient(760px 500px at 92% 8%,rgba(139,92,246,.19),transparent 64%),radial-gradient(600px 420px at 50% 102%,rgba(244,114,182,.11),transparent 60%); }
    .lq-bg:after { content:''; position:absolute; inset:0; background-image:linear-gradient(rgba(148,163,184,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(148,163,184,.035) 1px,transparent 1px); background-size:48px 48px; mask-image:linear-gradient(to bottom,#000,transparent 78%); }
    .lq-wrap { position:relative; z-index:1; max-width:1120px; margin:0 auto; padding:22px 20px 56px; }
    .lq-top { display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:26px; }
    .lq-back { color:var(--lq-muted); text-decoration:none; font-size:.86rem; display:inline-flex; align-items:center; gap:6px; }
    .lq-back:hover { color:#22d3ee; }
    .lq-brand { display:flex; align-items:center; gap:10px; margin-left:auto; font-weight:700; letter-spacing:.01em; }
    .lq-brand svg { width:34px; height:34px; filter:drop-shadow(0 4px 14px rgba(139,92,246,.45)); }
    .lq-chip { display:inline-flex; align-items:center; gap:6px; border:1px solid var(--lq-line); background:rgba(148,163,184,.07); border-radius:999px; padding:5px 11px; font-size:.76rem; color:#cbd5e1; letter-spacing:.04em; }
    .lq-dot { width:7px; height:7px; border-radius:50%; background:#fbbf24; box-shadow:0 0 10px rgba(251,191,36,.7); }
    .lq-dot.live { background:#34d399; box-shadow:0 0 12px rgba(52,211,153,.8); animation:lqpulse 1.5s infinite; }
    .lq-dot.done { background:#94a3b8; box-shadow:none; }
    @keyframes lqpulse { 50% { opacity:.45; } }
    .lq-panel { background:var(--lq-card); border:1px solid var(--lq-line); border-radius:24px; padding:28px; box-shadow:0 26px 80px rgba(0,0,0,.42); backdrop-filter:blur(16px); }
    .lq-eyebrow { font-size:.73rem; letter-spacing:.18em; text-transform:uppercase; color:#22d3ee; font-weight:700; margin-bottom:10px; }
    .lq-h1 { font-size:clamp(1.7rem,4vw,2.5rem); line-height:1.12; margin:0 0 10px; font-weight:800; letter-spacing:-.03em; }
    .lq-h1 em { font-style:normal; background:linear-gradient(100deg,#22d3ee,#a78bfa 55%,#f472b6); -webkit-background-clip:text; background-clip:text; color:transparent; }
    .lq-lead { color:var(--lq-muted); margin:0 0 22px; max-width:58ch; }
    .lq-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
    .lq-field { display:flex; flex-direction:column; gap:7px; min-width:0; }
    .lq-field.span { grid-column:1/-1; }
    .lq-field label { font-size:.8rem; color:#cbd5e1; font-weight:600; }
    .lq-input,.lq-select { width:100%; min-height:46px; border-radius:13px; border:1px solid rgba(148,163,184,.22); background:rgba(8,11,22,.72); color:var(--lq-text); padding:11px 14px; font:inherit; font-size:.95rem; outline:none; transition:border-color .2s,box-shadow .2s; }
    .lq-input:focus { border-color:#22d3ee; box-shadow:0 0 0 3px rgba(34,211,238,.13); }
    .lq-input::placeholder { color:#64748b; }
    .lq-check { display:flex; gap:10px; align-items:flex-start; color:var(--lq-muted); font-size:.82rem; grid-column:1/-1; cursor:pointer; }
    .lq-check input { accent-color:#8b5cf6; width:17px; height:17px; flex:0 0 auto; margin-top:2px; }
    .lq-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:22px; }
    .lq-btn { border:0; border-radius:13px; min-height:46px; padding:0 20px; font:inherit; font-weight:700; font-size:.92rem; cursor:pointer; color:#fff; background:rgba(148,163,184,.12); border:1px solid var(--lq-line); transition:transform .15s,filter .2s; }
    .lq-btn:hover { filter:brightness(1.12); transform:translateY(-1px); }
    .lq-btn:active { transform:translateY(0); }
    .lq-btn.primary { background:linear-gradient(105deg,#0891b2,#7c3aed 58%,#db2777); border-color:transparent; box-shadow:0 10px 28px rgba(124,58,237,.32); }
    .lq-btn.ghost { background:transparent; }
    .lq-btn.small { min-height:36px; padding:0 13px; font-size:.8rem; border-radius:10px; }
    .lq-err { color:#fca5a5; font-size:.84rem; min-height:1.2em; margin-top:12px; }
    .lq-toast { position:fixed; left:50%; bottom:26px; transform:translate(-50%,20px); background:rgba(15,23,42,.96); border:1px solid rgba(52,211,153,.4); color:#a7f3d0; padding:10px 18px; border-radius:12px; font-size:.85rem; opacity:0; pointer-events:none; transition:.25s; z-index:20; }
    .lq-toast.show { opacity:1; transform:translate(-50%,0); }
    .lq-head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding-bottom:18px; border-bottom:1px solid var(--lq-line); margin-bottom:20px; }
    .lq-head h2 { margin:0; font-size:1.12rem; font-weight:700; overflow-wrap:anywhere; }
    .lq-code { font-family:ui-monospace,SFMono-Regular,monospace; letter-spacing:.16em; color:#67e8f9; font-size:.88rem; }
    .lq-play { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(260px,1fr); gap:20px; align-items:start; }
    .lq-box { background:rgba(8,11,22,.56); border:1px solid var(--lq-line); border-radius:18px; padding:20px; }
    .lq-topic { color:#a78bfa; font-size:.76rem; letter-spacing:.1em; text-transform:uppercase; font-weight:700; }
    .lq-qnum { color:var(--lq-muted); font-size:.8rem; margin-top:6px; }
    .lq-progress { height:5px; border-radius:99px; background:rgba(148,163,184,.14); margin:14px 0 18px; overflow:hidden; }
    .lq-progress i { display:block; height:100%; background:linear-gradient(90deg,#22d3ee,#a78bfa,#f472b6); border-radius:99px; transition:width .35s; }
    .lq-question { font-size:clamp(1.15rem,2.6vw,1.55rem); font-weight:700; line-height:1.32; margin:0 0 18px; }
    .lq-options { display:grid; gap:10px; }
    .lq-option { width:100%; text-align:left; border:1px solid rgba(148,163,184,.2); background:rgba(148,163,184,.06); color:var(--lq-text); border-radius:14px; padding:14px 16px; font:inherit; font-size:.95rem; cursor:pointer; transition:.18s; min-height:52px; }
    .lq-option:hover:not(:disabled) { border-color:#a78bfa; background:rgba(139,92,246,.14); transform:translateX(2px); }
    .lq-option:disabled { cursor:default; }
    .lq-option.pick { border-color:#22d3ee; background:rgba(34,211,238,.14); }
    .lq-option.right { border-color:#34d399; background:rgba(52,211,153,.16); }
    .lq-option.wrong { border-color:#fb7185; background:rgba(251,113,133,.15); }
    .lq-feedback { margin-top:14px; font-size:.9rem; color:#a7f3d0; }
    .lq-feedback.bad { color:#fda4af; }
    .lq-side { display:flex; flex-direction:column; gap:14px; }
    .lq-score { display:flex; align-items:baseline; justify-content:space-between; }
    .lq-score strong { font-size:2rem; background:linear-gradient(100deg,#22d3ee,#a78bfa); -webkit-background-clip:text; background-clip:text; color:transparent; }
    .lq-list { list-style:none; padding:0; margin:10px 0 0; display:flex; flex-direction:column; gap:8px; }
    .lq-row { display:flex; align-items:center; gap:9px; font-size:.86rem; }
    .lq-rank { width:24px; height:24px; flex:0 0 auto; display:grid; place-items:center; border-radius:8px; background:rgba(148,163,184,.12); font-size:.72rem; font-weight:700; color:#cbd5e1; }
    .lq-row.me .lq-rank { background:linear-gradient(120deg,#0891b2,#7c3aed); color:#fff; }
    .lq-row .lq-name { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lq-row .lq-pts { color:#67e8f9; font-weight:700; }
    .lq-platforms { display:flex; flex-wrap:wrap; gap:8px; }
    .lq-plat { display:inline-flex; align-items:center; gap:7px; border-radius:11px; padding:9px 12px; border:1px solid var(--lq-line); background:rgba(148,163,184,.06); color:var(--lq-text); text-decoration:none; font-size:.82rem; font-weight:600; min-height:40px; }
    .lq-plat:hover { border-color:#22d3ee; background:rgba(34,211,238,.1); }
    .lq-plat i { width:9px; height:9px; border-radius:50%; display:inline-block; }
    .lq-empty { color:var(--lq-muted); font-size:.86rem; }
    .lq-bigcode { font-family:ui-monospace,monospace; font-size:clamp(2rem,6vw,3rem); font-weight:800; letter-spacing:.18em; background:linear-gradient(100deg,#22d3ee,#a78bfa,#f472b6); -webkit-background-clip:text; background-clip:text; color:transparent; }
    .lq-copyrow { display:flex; gap:8px; margin-top:12px; }
    .lq-copyrow .lq-input { flex:1; }
    .lq-stats { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; margin:16px 0; }
    .lq-stat { border:1px solid var(--lq-line); border-radius:14px; padding:12px 14px; background:rgba(8,11,22,.5); }
    .lq-stat span { display:block; color:var(--lq-muted); font-size:.76rem; }
    .lq-stat strong { font-size:1.35rem; }
    .lq-hint { color:var(--lq-muted); font-size:.8rem; margin-top:14px; }
    /* Addım-addım təlimat — oyun necə işləyir */
    .lq-guide { margin:0 0 22px; border:1px solid var(--lq-line); border-radius:22px; overflow:hidden; background:linear-gradient(160deg,rgba(34,211,238,.09),rgba(139,92,246,.07),rgba(244,114,182,.05)); }
    .lq-guide summary { cursor:pointer; list-style:none; display:flex; align-items:center; gap:12px; padding:17px 20px; font-weight:700; }
    .lq-guide summary::-webkit-details-marker { display:none; }
    .lq-guide summary::after { content:'+'; margin-left:auto; width:26px; height:26px; border-radius:9px; display:grid; place-items:center; border:1px solid var(--lq-line); background:rgba(148,163,184,.08); color:#67e8f9; font-size:1rem; }
    .lq-guide[open] summary::after { content:'−'; }
    .lq-guide-icon { width:36px; height:36px; flex:0 0 auto; border-radius:11px; display:grid; place-items:center; font-weight:800; background:linear-gradient(120deg,#0891b2,#7c3aed); box-shadow:0 8px 20px rgba(124,58,237,.28); }
    .lq-guide-body { padding:0 20px 20px; }
    .lq-steps { display:grid; grid-template-columns:1fr; gap:10px; }
    .lq-step { display:grid; grid-template-columns:30px minmax(0,1fr); align-items:start; gap:12px; padding:12px 14px; border-radius:15px; background:rgba(8,11,22,.55); border:1px solid var(--lq-line); min-width:0; }
    .lq-step-num { width:30px; height:30px; border-radius:9px; display:block; text-align:center; line-height:30px; font-weight:800; font-size:.82rem; font-variant-numeric:tabular-nums; color:#e0fbff; border:1px solid rgba(34,211,238,.45); background:linear-gradient(120deg,rgba(8,145,178,.85),rgba(124,58,237,.85)); box-shadow:0 4px 12px rgba(34,211,238,.18); }
    .lq-step strong { display:block; font-size:.88rem; margin-bottom:3px; }
    .lq-step span { display:block; color:var(--lq-muted); font-size:.8rem; line-height:1.5; }
    .lq-guide-foot { margin-top:13px; padding-top:13px; border-top:1px solid var(--lq-line); color:var(--lq-muted); font-size:.82rem; }
    .lq-pills { display:flex; flex-wrap:wrap; gap:7px; margin-top:8px; }
    .lq-pill { border-radius:999px; border:1px solid var(--lq-line); background:rgba(148,163,184,.08); padding:5px 10px; font-size:.74rem; color:#cbd5e1; }
    .lq-sample-head { margin-top:13px; font-size:.78rem; font-weight:800; color:#cbd5e1; }
    .lq-samples { display:grid; grid-template-columns:1fr; gap:8px; margin-top:8px; }
    .lq-sample { border:1px solid var(--lq-line); border-radius:13px; background:rgba(8,11,22,.6); overflow:hidden; }
    .lq-sample summary { cursor:pointer; list-style:none; display:flex; align-items:flex-start; gap:10px; padding:11px 13px; }
    .lq-sample summary::-webkit-details-marker { display:none; }
    .lq-sample summary::after { content:'+'; margin-left:auto; flex:0 0 auto; width:22px; height:22px; border-radius:7px; display:grid; place-items:center; border:1px solid var(--lq-line); color:#67e8f9; font-size:.9rem; }
    .lq-sample[open] summary::after { content:'−'; }
    .lq-sample-body { flex:1; min-width:0; }
    .lq-sample-topic { display:block; color:#67e8f9; font-size:.68rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; margin-bottom:3px; }
    .lq-sample-q { display:block; color:#e2e8f0; font-size:.82rem; line-height:1.45; }
    .lq-sample-opts { display:flex; flex-wrap:wrap; gap:6px; padding:0 13px 12px 45px; }
    .lq-sample-opts span { border:1px solid var(--lq-line); border-radius:8px; padding:5px 9px; font-size:.74rem; color:var(--lq-muted); background:rgba(148,163,184,.06); }
    /* Qalib hədiyyəsi üçün qısa əlaqə forması — oyun bitdikdən sonra */
    .lq-claim { margin-top:14px; border:1px solid var(--lq-line); border-radius:14px; background:rgba(8,11,22,.5); overflow:hidden; }
    .lq-claim summary { cursor:pointer; list-style:none; padding:11px 13px; font-size:.82rem; font-weight:700; color:#a5f3fc; }
    .lq-claim summary::-webkit-details-marker { display:none; }
    .lq-claim-body { padding:0 13px 13px; }
    /* Sifarişçinin öz sualını əlavə etməsi */
    .lq-qform { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:10px; }
    .lq-qform .span { grid-column:1 / -1; }
    .lq-custom-list { margin-top:10px; max-height:190px; overflow:auto; }
    .lq-custom-list .lq-row { align-items:flex-start; gap:8px; }
    .lq-custom-list .lq-name { white-space:normal; line-height:1.4; }
    [hidden] { display:none !important; }
    @media (max-width:820px) { .lq-play { grid-template-columns:1fr; } }
    @media (max-width:560px) { .lq-wrap { padding:16px 13px 40px; } .lq-panel { padding:18px 15px; border-radius:19px; } .lq-grid { grid-template-columns:1fr; } .lq-actions .lq-btn { flex:1; } .lq-brand span { display:none; } .lq-steps { grid-template-columns:1fr; } .lq-guide summary { padding:14px 15px; } .lq-guide-body { padding:0 15px 15px; } .lq-sample-opts { padding-left:13px; } .lq-qform { grid-template-columns:1fr; } }
  </style>
</head>
<body class="lq-body">
  <div class="lq-bg"></div>
  <div class="lq-wrap">
    <header class="lq-top">
      <a class="lq-back" href="<?= SITE_URL ?>/modules/games/">← <?= e(__('Ana səhifəyə qayıt', 'Ana səhifəyə qayıt')) ?></a>
      <div class="lq-brand">
        <svg viewBox="0 0 64 64" aria-hidden="true"><defs><linearGradient id="lqLogo" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#22d3ee"/><stop offset=".55" stop-color="#8b5cf6"/><stop offset="1" stop-color="#f472b6"/></linearGradient></defs><rect width="64" height="64" rx="16" fill="#0b1020"/><circle cx="32" cy="32" r="8" fill="url(#lqLogo)"/><path d="M18 18a20 20 0 0 0 0 28M46 18a20 20 0 0 1 0 28" stroke="url(#lqLogo)" stroke-width="4" fill="none" stroke-linecap="round"/></svg>
        <span>Canlı Viktorina</span>
      </div>
    </header>

    <!-- Addım-addım təlimat: oyun necə işləyir, necə qoşulmaq və necə başlatmaq lazımdır -->
    <details class="lq-guide" open>
      <summary><span class="lq-guide-icon">i</span><span><?= e(__('Oyun necə işləyir? Addım-addım təlimat', 'Oyun necə işləyir? Addım-addım təlimat')) ?></span></summary>
      <div class="lq-guide-body">
        <div class="lq-steps">
          <div class="lq-step"><span class="lq-step-num">1</span><div><strong>Aparıcı otaq yaradır</strong><span>«Aparıcı paneli» düyməsinə kliklə, hesabına daxil ol, «Yeni otaq yarat» seç. Otaq kodunu və qoşulma linkini kopyala.</span></div></div>
          <div class="lq-step"><span class="lq-step-num">2</span><div><strong>Linki canlı yayına qoy</strong><span>Otaq kodunu və ya linki TikTok, YouTube və Instagram canlı yayınına, pinli şərhə və ya story-yə yaz.</span></div></div>
          <div class="lq-step"><span class="lq-step-num">3</span><div><strong>İzləyici otağa qoşulur</strong><span>Bu səhifəyə qayıt, kodu daxil et, adını yaz və «Otağa qoşul» düyməsini bas. Telefon və e-poçt isteyə bağlıdır.</span></div></div>
          <div class="lq-step"><span class="lq-step-num">4</span><div><strong>Aparıcı oyunu başladır</strong><span>Aparıcı konsolunda «Başla» düyməsini bas. Hər sualdan sonra «Növbəti sual» ilə davam et.</span></div></div>
          <div class="lq-step"><span class="lq-step-num">5</span><div><strong>İzləyici cavab verir</strong><span>Ekranda 4 variantdan birini seç. Düz cavab +4 bal; liderlik cədvəli 2 saniyədə yenilənir.</span></div></div>
          <div class="lq-step"><span class="lq-step-num">6</span><div><strong>Yayını bitir, qalibləri gör</strong><span>«Yayını bitir» düyməsi ilə oyunu tamamla. Qaliblər və promo kodu ekranda görünür.</span></div></div>
        </div>
        <div class="lq-guide-foot">
          Oyun bundan ibarətdir: 5 mövzu, 25 sual.
          <div class="lq-pills"><span class="lq-pill">Coğrafiya</span><span class="lq-pill">Tarix</span><span class="lq-pill">İdman</span><span class="lq-pill">İncəsənət</span><span class="lq-pill">Təbiət</span></div>
          <div class="lq-sample-head"><?= e(__('Nümunə suallar', 'Nümunə suallar')) ?></div>
          <div class="lq-samples">
            <?php foreach ($sampleQuestions as $demo): ?>
              <details class="lq-sample">
                <summary><span class="lq-sample-body"><span class="lq-sample-topic"><?= e(__($demo['label'], $demo['label'])) ?></span><span class="lq-sample-q"><?= e($demo['q']) ?></span></span></summary>
                <div class="lq-sample-opts">
                  <?php foreach ($demo['options'] as $opt): ?><span><?= e($opt) ?></span><?php endforeach; ?>
                </div>
              </details>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </details>

    <main>
      <!-- ============ İZLƏYİCİ ============ -->
      <section class="lq-panel" id="viewer" <?= $forceHost ? 'hidden' : '' ?>>
        <div id="joinScreen">
          <div class="lq-eyebrow">Skyweb.az · Live</div>
          <h1 class="lq-h1"><?= e(__('Canlı Viktorina Müsabiqəsi', 'Canlı Viktorina Müsabiqəsi')) ?></h1>
          <p class="lq-lead"><?= e(__('İzləyicilər real vaxtda iştirak edir', 'İzləyicilər real vaxtda iştirak edir')) ?>. TikTok, YouTube və Instagram-da olan canlı yayına qoşul, oyunda iştirak et.</p>
          <div class="lq-grid">
            <div class="lq-field">
              <label for="lqCode">Otaq kodu</label>
              <input class="lq-input" id="lqCode" maxlength="6" autocomplete="off" placeholder="AB12CD" value="<?= e($roomCode) ?>">
            </div>
            <div class="lq-field">
              <label for="lqName">Oyunçu adı</label>
              <input class="lq-input" id="lqName" maxlength="24" autocomplete="name" placeholder="Adınız">
            </div>
          </div>
          <div class="lq-actions"><button class="lq-btn primary" id="lqJoinBtn" type="button">Otağa qoşul</button></div>
          <div class="lq-hint"><?= e(__('Kodu yaz → adını qoy → «Otağa qoşul». Oyun başlayanda sual ekranda görünür.', 'Kodu yaz → adını qoy → «Otağa qoşul». Oyun başlayanda sual ekranda görünür.')) ?></div>
          <div class="lq-err" id="lqJoinErr"></div>
        </div>

        <div id="playScreen" hidden>
          <div class="lq-head">
            <h2 id="lqRoomTitle">Canlı Viktorina</h2>
            <span class="lq-chip"><i class="lq-dot" id="lqStatusDot"></i><span id="lqStatusText">Oyun başlamayıb</span> · <span class="lq-code" id="lqRoomCode"></span></span>
          </div>
          <div class="lq-play">
            <div class="lq-box">
              <div id="idleState">
                <div class="lq-eyebrow">Canlı yayınla oyunu birləşdir</div>
                <h3 class="lq-question" style="margin-bottom:8px">Oyun başlamayıb</h3>
                <p class="lq-lead">Aparıcı yayını başladanda sual burada görünəcək. Canlı yayını izləmək üçün aşağıdakı linklərdən istifadə et.</p>
                <div class="lq-platforms" id="idlePlatforms"></div>
              </div>
              <div id="liveState" hidden>
                <div class="lq-topic" id="lqTopic"></div>
                <div class="lq-qnum">Sual <span id="lqQNum">1</span> / <span id="lqQTotal">25</span></div>
                <div class="lq-progress"><i id="lqProgressBar" style="width:4%"></i></div>
                <h3 class="lq-question" id="lqQuestion"></h3>
                <div class="lq-options" id="lqOptions"></div>
                <div class="lq-feedback" id="lqFeedback" hidden></div>
              </div>
              <div id="finishState" hidden>
                <div class="lq-eyebrow">Yayın bitdi</div>
                <h3 class="lq-question" style="margin-bottom:8px">Qaliblər</h3>
                <ul class="lq-list" id="lqWinners"></ul>
                <p class="lq-lead" style="margin-top:18px">Mükafat kodun <strong class="lq-code" id="lqPromo"></strong></p>
                <div class="lq-platforms" id="finishPlatforms" style="margin-top:14px"></div>
                <details class="lq-claim" id="lqClaim">
                  <summary><?= e(__('Hədiyyəni almaq üçün əlaqə', 'Hədiyyəni almaq üçün əlaqə')) ?></summary>
                  <div class="lq-claim-body">
                    <div class="lq-field"><label for="lqClaimPhone">Telefon</label><input class="lq-input" id="lqClaimPhone" maxlength="24" inputmode="tel" placeholder="+994 50 000 00 00"></div>
                    <div class="lq-field" style="margin-top:8px"><label for="lqClaimEmail">E-poçt</label><input class="lq-input" id="lqClaimEmail" maxlength="90" inputmode="email" placeholder="mail@example.com"></div>
                    <label class="lq-check"><input type="checkbox" id="lqClaimConsent"><span><?= e(__('Hədiyyə üçün məlumatlarımın saxlanmasına razıyam', 'Hədiyyə üçün məlumatlarımın saxlanmasına razıyam')) ?></span></label>
                    <div class="lq-actions" style="margin-top:8px"><button class="lq-btn small primary" id="lqClaimBtn" type="button">Göndər</button></div>
                    <div class="lq-err" id="lqClaimErr"></div>
                  </div>
                </details>
              </div>
            </div>
            <aside class="lq-side">
              <div class="lq-box">
                <div class="lq-score"><span>Sən</span><strong id="lqMyScore">0</strong></div>
                <div class="lq-hint" id="lqMyMeta"></div>
              </div>
              <div class="lq-box">
                <div class="lq-eyebrow">Liderlik cədvəli</div>
                <ul class="lq-list" id="lqBoard"></ul>
              </div>
              <div class="lq-box">
                <div class="lq-eyebrow">Canlı yayına qayıt</div>
                <div class="lq-platforms" id="livePlatforms"></div>
                <div class="lq-actions" style="margin-top:12px"><button class="lq-btn small ghost" id="lqShareBtn" type="button">Paylaş</button></div>
              </div>
            </aside>
          </div>
        </div>
      </section>

      <!-- ============ APARICI ============ -->
      <section class="lq-panel" id="host" <?= $forceHost ? '' : 'hidden' ?>>
        <div id="hostGate" <?= $canHost ? 'hidden' : '' ?>>
          <div class="lq-eyebrow">Aparıcı paneli</div>
          <h1 class="lq-h1">Aparıcı olmaq üçün daxil olun</h1>
          <p class="lq-lead">Otaq yaratmaq və canlı viktorinanı idarə etmək üçün sayt hesabınla giriş et.</p>
          <div class="lq-actions"><a class="lq-btn primary" href="<?= SITE_URL ?>/auth/login.php">Daxil ol</a></div>
        </div>

        <div id="hostCreate" <?= $canHost ? '' : 'hidden' ?>>
          <div class="lq-eyebrow">Aparıcı paneli</div>
          <h1 class="lq-h1">Yeni otaq yarat</h1>
          <p class="lq-lead">Linki TikTok, YouTube və Instagram yayınlarına qoy — izləyicilər telefonlarından qoşulsun.</p>
          <div class="lq-grid">
            <div class="lq-field"><label for="hTitle">Oyunun adı</label><input class="lq-input" id="hTitle" maxlength="60" placeholder="Canlı Viktorina"></div>
            <div class="lq-field"><label for="hPromo">Promo kodu</label><input class="lq-input" id="hPromo" maxlength="24" placeholder="SKY20"></div>
            <div class="lq-field"><label for="hInstagram">Instagram yayın linki</label><input class="lq-input" id="hInstagram" placeholder="https://instagram.com/..."></div>
            <div class="lq-field"><label for="hTiktok">TikTok yayın linki</label><input class="lq-input" id="hTiktok" placeholder="https://tiktok.com/@..."></div>
            <div class="lq-field span"><label for="hYoutube">YouTube yayın linki</label><input class="lq-input" id="hYoutube" placeholder="https://youtube.com/live/..."></div>
          </div>
          <div class="lq-actions"><button class="lq-btn primary" id="hCreateBtn" type="button">Otaq yarat</button></div>
          <div class="lq-err" id="hCreateErr"></div>
          <div style="margin-top:26px">
            <div class="lq-eyebrow">Otaqlarım</div>
            <ul class="lq-list" id="hRooms"><li class="lq-empty">—</li></ul>
          </div>
        </div>

        <div id="hostConsole" hidden>
          <div class="lq-head">
            <div><div class="lq-eyebrow">Aparıcı konsolu</div><h2 id="hRoomTitle">Canlı Viktorina</h2></div>
            <span class="lq-chip"><i class="lq-dot" id="hDot"></i><span id="hStatus">Oyun başlamayıb</span></span>
          </div>
          <div class="lq-box">
            <div class="lq-eyebrow">Otaq kodu</div>
            <div class="lq-bigcode" id="hCode">——————</div>
            <div class="lq-copyrow"><input class="lq-input" id="hJoinUrl" readonly><button class="lq-btn small" id="hCopyBtn" type="button">Linki kopyala</button></div>
            <div class="lq-platforms" id="hPlatforms" style="margin-top:14px"></div>
          </div>
          <div class="lq-stats">
            <div class="lq-stat"><span>İştirakçı</span><strong id="hCount">0</strong></div>
            <div class="lq-stat"><span>Cavablar</span><strong id="hAnswers">0</strong></div>
          </div>
          <div class="lq-actions">
            <button class="lq-btn primary" id="hStartBtn" type="button">Başla</button>
            <button class="lq-btn" id="hNextBtn" type="button">Növbəti sual</button>
            <button class="lq-btn ghost" id="hFinishBtn" type="button">Yayını bitir</button>
          </div>
          <div class="lq-hint">Aparıcı sırası: otaq yarat → linki yayına qoy → «Başla» → «Növbəti sual» → «Yayını bitir». Linki kopyalayıb paylaşmağı unutma.</div>
          <div class="lq-err" id="hConsoleErr"></div>
          <div class="lq-box" style="margin-top:18px" id="hQuestionsBox">
            <div class="lq-eyebrow"><?= e(__('Suallar', 'Suallar')) ?> · <span id="hQuestionTotal">25</span></div>
            <div class="lq-hint" style="margin-top:6px"><?= e(__('Müştərinin öz sualını əlavə etməsi üçün', 'Müştərinin öz sualını əlavə etməsi üçün')) ?></div>
            <div class="lq-actions" style="margin-top:8px"><button class="lq-btn small" id="hQuestionToggle" type="button">Sual əlavə et</button></div>
            <div class="lq-qform" id="hQuestionForm" hidden>
              <div class="lq-field span"><label for="hQText">Sual</label><input class="lq-input" id="hQText" maxlength="240" placeholder="Məsələn: Salonumuz harada yerləşir?"></div>
              <div class="lq-field"><label for="hQOpt1">Variant 1</label><input class="lq-input" id="hQOpt1" maxlength="120"></div>
              <div class="lq-field"><label for="hQOpt2">Variant 2</label><input class="lq-input" id="hQOpt2" maxlength="120"></div>
              <div class="lq-field"><label for="hQOpt3">Variant 3</label><input class="lq-input" id="hQOpt3" maxlength="120"></div>
              <div class="lq-field"><label for="hQOpt4">Variant 4</label><input class="lq-input" id="hQOpt4" maxlength="120"></div>
              <div class="lq-field"><label for="hQAnswer">Düz cavab</label><select class="lq-input" id="hQAnswer"><option value="0">1</option><option value="1">2</option><option value="2">3</option><option value="3">4</option></select></div>
              <div class="lq-field span"><button class="lq-btn small primary" id="hQAddBtn" type="button">Əlavə et</button></div>
              <div class="lq-err span" id="hQErr"></div>
            </div>
            <ul class="lq-list lq-custom-list" id="hCustomList"><li class="lq-empty">—</li></ul>
          </div>
          <div class="lq-box" style="margin-top:18px">
            <div class="lq-eyebrow">Liderlik cədvəli</div>
            <ul class="lq-list" id="hBoard"></ul>
          </div>
          <div class="lq-actions"><button class="lq-btn small ghost" id="hNewBtn" type="button">Yeni otaq yarat</button></div>
        </div>
      </section>
    </main>
  </div>
  <div class="lq-toast" id="lqToast"></div>

<script>
(function () {
  'use strict';
  var API = <?= json_encode(SITE_URL . '/api/live-quiz.php') ?>;
  var CSRF = <?= json_encode(csrf_token()) ?>;
  var HOST = <?= $canHost ? 'true' : 'false' ?>;
  var INITIAL = <?= json_encode($roomCode) ?>;
  var FORCEHOST = <?= $forceHost ? 'true' : 'false' ?>;
  var SHARE = <?= json_encode(SITE_URL . '/modules/games/live.php') ?>;

  function $(id) { return document.getElementById(id); }
  function t(s) {
    return (window.SkyI18n && typeof window.SkyI18n.tr === 'function')
      ? window.SkyI18n.tr(s, undefined, 'az') : s;
  }
  function toast(msg) {
    var el = $('lqToast');
    el.textContent = msg;
    el.classList.add('show');
    setTimeout(function () { el.classList.remove('show'); }, 2200);
  }
  function errMsg(code) {
    var map = {
      room_not_found: 'Otaq tapılmadı', name_required: 'Ad ən az 2 simvol olmalıdır',
      email_invalid: 'E-poçt ünvanı düzgün deyil', consent_required: 'Razılıq tələb olunur',
      join_required: 'Otağa qoşul', not_live: 'Oyun başlamayıb',
      wrong_question: 'Növbəti sualı gözlə', already_answered: 'Növbəti sualı gözlə',
      login_required: 'Daxil ol', csrf: 'Təhlükəsizlik xətası', room_full: 'Otaq doludur',
      not_owner: 'Bu əməliyyat yalnız otaq sahibi üçündür', storage: 'Yadda saxlama xətası',
      method: 'Method Not Allowed', unknown_action: 'Naməlum əməliyyat',
      network: 'Şəbəkə xətası', choice_invalid: 'Yanlış seçim',
      not_finished: 'Oyun bitməyib', contact_required: 'Telefon və ya e-poçt yazın',
      game_running: 'Oyun zamanı sual əlavə edilə bilməz', too_many_questions: 'Limitə çatdınız',
      question_invalid: 'Sual və 4 variant doldurun', answer_invalid: 'Düz cavab seçin'
    };
    return t(map[code] || 'Xəta baş verdi');
  }
  async function call(action, body, host) {
    try {
      var headers = { 'Content-Type': 'application/json' };
      if (host) headers['X-CSRF-Token'] = CSRF;
      var res = await fetch(API + '?action=' + encodeURIComponent(action), {
        method: 'POST', headers: headers, credentials: 'same-origin',
        body: JSON.stringify(Object.assign({ action: action }, body || {}))
      });
      var data = await res.json();
      if (!data.ok && data.error) return { ok: false, error: data.error };
      return data;
    } catch (e) {
      return { ok: false, error: 'network' };
    }
  }

  var code = INITIAL || '';
  var token = '';
  var state = null;
  var lastIndex = -1;
  var pollTimer = null;
  var chosen = -1;
  var questionsLoaded = false;

  function tokenKey(c) { return 'skyweb_live_token_' + c; }
  function setError(id, msg) { $(id).textContent = msg || ''; }

  var lastPollError = '';

  function clearPollError() {
    if (!lastPollError) return;
    if ($('hostConsole') && !$('hostConsole').hidden) setError('hConsoleErr', '');
    var fb = $('lqFeedback');
    if (fb && fb.classList.contains('poll-error')) {
      fb.hidden = true;
      fb.className = 'lq-feedback';
    }
    lastPollError = '';
  }

  function showVisibleError(msg, tracked) {
    if ($('playScreen') && !$('playScreen').hidden) {
      toast(msg);
      var fb = $('lqFeedback');
      if (fb) {
        fb.hidden = false;
        fb.className = 'lq-feedback bad' + (tracked ? ' poll-error' : '');
        fb.textContent = msg;
      }
      return;
    }
    if ($('hostConsole') && !$('hostConsole').hidden) {
      setError('hConsoleErr', msg);
      return;
    }
    setError('lqJoinErr', msg);
  }

  var platformSig = null;
  var platformTemplate = null;

  function buildPlatformTemplate(platforms) {
    var frag = document.createDocumentFragment();
    var pairs = [['youtube', 'YouTube', '#ef4444'], ['instagram', 'Instagram', '#ec4899'], ['tiktok', 'TikTok', '#22d3ee']];
    pairs.forEach(function (p) {
      var url = platforms && platforms[p[0]];
      if (!url) return;
      var a = document.createElement('a');
      a.className = 'lq-plat';
      a.href = url;
      a.target = '_blank';
      a.rel = 'noopener noreferrer';
      var dot = document.createElement('i');
      dot.style.background = p[2];
      a.appendChild(dot);
      a.appendChild(document.createTextNode(t('Yayına get') + ' · ' + t(p[1])));
      frag.appendChild(a);
    });
    if (!frag.childNodes.length) {
      var span = document.createElement('span');
      span.className = 'lq-empty';
      span.textContent = '—';
      frag.appendChild(span);
    }
    return frag;
  }

  function renderPlatforms(node, platforms) {
    if (!node) return;
    var lang = (document.documentElement && document.documentElement.lang) || 'az';
    var sig = lang + '|' + JSON.stringify(platforms || {});
    if (sig !== platformSig) {
      platformSig = sig;
      platformTemplate = buildPlatformTemplate(platforms);
    }
    node.textContent = '';
    if (platformTemplate) node.appendChild(platformTemplate.cloneNode(true));
  }

  function renderBoard(node, board) {
    if (!node) return;
    node.innerHTML = '';
    var rows = (board && board.top) || [];
    if (!rows.length) {
      var li0 = document.createElement('li');
      li0.className = 'lq-empty';
      li0.textContent = '—';
      node.appendChild(li0);
      return;
    }
    rows.forEach(function (row) {
      var li = document.createElement('li');
      li.className = 'lq-row' + (row.is_me ? ' me' : '');
      var rank = document.createElement('span');
      rank.className = 'lq-rank';
      rank.textContent = String(row.rank);
      var name = document.createElement('span');
      name.className = 'lq-name';
      name.textContent = row.name;
      var pts = document.createElement('span');
      pts.className = 'lq-pts';
      pts.textContent = String(row.score) + ' ' + t('Bal');
      li.appendChild(rank); li.appendChild(name); li.appendChild(pts);
      node.appendChild(li);
    });
  }

  function renderQuestion(room) {
    if (!room || !room.question || room.status !== 'live') return;
    var q = room.question;
    if (lastIndex !== q.index) {
      lastIndex = q.index;
      chosen = -1;
      $('lqTopic').textContent = t(q.topic);
      $('lqQNum').textContent = String(q.index + 1);
      $('lqQTotal').textContent = String(q.total);
      $('lqProgressBar').style.width = ((q.index + 1) / q.total * 100) + '%';
      $('lqQuestion').textContent = t(q.q);
      $('lqFeedback').hidden = true;
      var wrap = $('lqOptions');
      wrap.innerHTML = '';
      q.options.forEach(function (opt, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'lq-option';
        b.textContent = t(opt);
        b.addEventListener('click', function () { answer(i); });
        wrap.appendChild(b);
      });
    }
    var answered = room.me && room.me.answered;
    if (answered) {
      var btns = $('lqOptions').querySelectorAll('.lq-option');
      if (chosen >= 0 && btns[chosen]) btns[chosen].classList.add('pick');
      for (var i = 0; i < btns.length; i++) btns[i].disabled = true;
      if ($('lqFeedback').hidden) {
        $('lqFeedback').hidden = false;
        $('lqFeedback').className = 'lq-feedback';
        $('lqFeedback').textContent = t('Növbəti sualı gözlə');
      }
    }
  }

  function renderViewer(room) {
    $('joinScreen').hidden = true;
    $('playScreen').hidden = false;
    $('lqRoomTitle').textContent = room.title;
    $('lqRoomCode').textContent = room.code;
    $('lqStatusDot').className = 'lq-dot' + (room.status === 'live' ? ' live' : (room.status === 'finished' ? ' done' : ''));
    $('lqStatusText').textContent = t(room.status === 'live' ? 'Canlı rejim' : (room.status === 'finished' ? 'Yayın bitdi' : 'Oyun başlamayıb'));
    $('lqMyScore').textContent = String(room.me ? room.me.score : 0);
    $('lqMyMeta').textContent = room.me ? (t('Bal') + ': ' + room.me.score + ' · ' + t('Cavablar') + ': ' + room.me.correct) : '';
    renderBoard($('lqBoard'), room.board);
    renderPlatforms($('idlePlatforms'), room.platforms);
    renderPlatforms($('finishPlatforms'), room.platforms);
    renderPlatforms($('livePlatforms'), room.platforms);
    $('idleState').hidden = room.status !== 'idle';
    $('liveState').hidden = room.status !== 'live';
    $('finishState').hidden = room.status !== 'finished';
    if (room.status === 'finished') {
      var winners = (room.board && room.board.top || []).slice(0, 3);
      var ul = $('lqWinners');
      ul.innerHTML = '';
      winners.forEach(function (row) {
        var li = document.createElement('li');
        li.className = 'lq-row' + (row.is_me ? ' me' : '');
        var r = document.createElement('span'); r.className = 'lq-rank'; r.textContent = String(row.rank);
        var n = document.createElement('span'); n.className = 'lq-name'; n.textContent = row.name;
        var p = document.createElement('span'); p.className = 'lq-pts'; p.textContent = String(row.score) + ' ' + t('Bal');
        li.appendChild(r); li.appendChild(n); li.appendChild(p); ul.appendChild(li);
      });
      $('lqPromo').textContent = room.promo || '—';
    }
    var claim = $('lqClaim');
    if (claim) {
      claim.hidden = room.status !== 'finished';
      var saved = !!(room.me && room.me.contact_saved);
      $('lqClaimBtn').hidden = saved;
      claim.querySelector('summary').textContent = saved ? t('Əlaqə göndərildi') : t('Hədiyyəni almaq üçün əlaqə');
    }
    renderQuestion(room);
  }

  function renderHost(room) {
    $('hostCreate').hidden = true;
    $('hostConsole').hidden = false;
    $('hRoomTitle').textContent = room.title;
    $('hCode').textContent = room.code;
    $('hStatus').textContent = t(room.status === 'live' ? 'Canlı rejim' : (room.status === 'finished' ? 'Yayın bitdi' : 'Oyun başlamayıb'));
    $('hDot').className = 'lq-dot' + (room.status === 'live' ? ' live' : (room.status === 'finished' ? ' done' : ''));
    $('hCount').textContent = String(room.count);
    $('hAnswers').textContent = String(room.answers);
    $('hJoinUrl').value = location.origin + location.pathname + '?room=' + room.code;
    renderPlatforms($('hPlatforms'), room.platforms);
    renderBoard($('hBoard'), room.board);
    $('hNextBtn').disabled = room.status !== 'live';
    $('hFinishBtn').disabled = room.status === 'finished';
    $('hQuestionToggle').disabled = room.status === 'live';
    if (!questionsLoaded) { questionsLoaded = true; loadQuestions(); }
  }

  async function refresh() {
    if (!code) return;
    var res = await call('state', { room: code, token: token }, false);
    if (!res.ok || !res.room) {
      var msg = errMsg(res.error);
      if (msg !== lastPollError) {
        lastPollError = msg;
        showVisibleError(msg, true);
      }
      return;
    }
    clearPollError();
    state = res.room;
    if (token && !state.me) { token = ''; localStorage.removeItem(tokenKey(code)); }
    if (FORCEHOST && HOST) {
      renderHost(state);
    } else if (token) {
      renderViewer(state);
    }
    if (state && state.status === 'finished') stopPoll();
  }

  function stopPoll() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
  }

  function startPoll() {
    stopPoll();
    refresh();
    // Poll only while the tab is visible; finished rooms stop refreshing.
    if (!document.hidden) {
      pollTimer = setInterval(function () {
        if (!document.hidden) refresh();
      }, 3000);
    }
  }

  document.addEventListener('visibilitychange', function () {
    if (!code || !token) return;
    if (document.hidden) stopPoll();
    else if (!state || state.status !== 'finished') startPoll();
  });
  window.addEventListener('pagehide', stopPoll);

  async function answer(i) {
    if (!code || !token || !state || state.status !== 'live') return;
    var btns = $('lqOptions').querySelectorAll('.lq-option');
    for (var k = 0; k < btns.length; k++) btns[k].disabled = true;
    chosen = i;
    if (btns[i]) btns[i].classList.add('pick');
    var res = await call('answer', { room: code, token: token, index: state.index, choice: i }, false);
    if (!res.ok) { showVisibleError(errMsg(res.error), false); return; }
    var fb = $('lqFeedback');
    fb.hidden = false;
    fb.className = 'lq-feedback' + (res.correct ? '' : ' bad');
    fb.textContent = t(res.correct ? 'Doğru cavab!' : 'Yanlış cavab') + ' ' + t('Doğru cavab:') + ' ' + res.answer;
    if (btns[i]) btns[i].classList.toggle('right', !!res.correct);
    refresh();
  }

  function copy(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () { toast(t('Link kopyalandı')); }, function () { fallbackCopy(text); });
    } else { fallbackCopy(text); }
  }
  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); toast(t('Link kopyalandı')); } catch (e) {}
    document.body.removeChild(ta);
  }

  async function loadRooms() {
    if (!HOST) return;
    var res = await call('list', {}, true);
    var ul = $('hRooms');
    ul.innerHTML = '';
    if (!res.ok || !res.rooms || !res.rooms.length) {
      var li = document.createElement('li'); li.className = 'lq-empty'; li.textContent = '—'; ul.appendChild(li);
      return;
    }
    res.rooms.forEach(function (r) {
      var li = document.createElement('li');
      li.className = 'lq-row';
      var a = document.createElement('a');
      a.href = SHARE + '?room=' + r.code + '&host=1';
      a.textContent = r.code + ' · ' + r.title;
      a.style.color = '#67e8f9';
      li.appendChild(a); ul.appendChild(li);
    });
  }

  function renderCustomList(res) {
    $('hQuestionTotal').textContent = String(res.total || 25);
    var ul = $('hCustomList');
    ul.innerHTML = '';
    var rows = (res.custom || []).slice().reverse();
    if (!rows.length) {
      var li0 = document.createElement('li'); li0.className = 'lq-empty'; li0.textContent = '—'; ul.appendChild(li0);
      return;
    }
    rows.forEach(function (q, i) {
      var li = document.createElement('li');
      li.className = 'lq-row';
      var rank = document.createElement('span'); rank.className = 'lq-rank'; rank.textContent = String(rows.length - i);
      var name = document.createElement('span'); name.className = 'lq-name'; name.textContent = q.q;
      li.appendChild(rank); li.appendChild(name); ul.appendChild(li);
    });
  }

  async function loadQuestions() {
    if (!HOST || !code) return;
    var res = await call('questions', { room: code }, true);
    if (!res.ok) { setError('hQErr', errMsg(res.error)); return; }
    renderCustomList(res);
  }

  $('lqJoinBtn').addEventListener('click', async function () {
    var c = $('lqCode').value.trim().toUpperCase();
    if (!/^[A-Z0-9]{6}$/.test(c)) { setError('lqJoinErr', t('Otaq tapılmadı')); return; }
    code = c;
    $('lqCode').value = c;
    var name = $('lqName').value.trim();
    if (name.length < 2) { setError('lqJoinErr', errMsg('name_required')); return; }
    var res = await call('join', { room: c, name: name }, false);
    if (!res.ok) { setError('lqJoinErr', errMsg(res.error)); return; }
    token = res.token;
    localStorage.setItem(tokenKey(c), token);
    lastIndex = -1;
    setError('lqJoinErr', '');
    startPoll();
  });

  $('lqShareBtn').addEventListener('click', function () {
    var url = location.origin + location.pathname + '?room=' + code;
    window.open('https://wa.me/?text=' + encodeURIComponent(t('Canlı Viktorina Müsabiqəsi') + ' — ' + url), '_blank', 'noopener');
  });

  $('hCreateBtn').addEventListener('click', async function () {
    var res = await call('create', {
      title: $('hTitle').value.trim(), promo: $('hPromo').value.trim(),
      instagram: $('hInstagram').value.trim(), youtube: $('hYoutube').value.trim(),
      tiktok: $('hTiktok').value.trim()
    }, true);
    if (!res.ok) { setError('hCreateErr', errMsg(res.error)); return; }
    setError('hCreateErr', '');
    code = res.code;
    token = '';
    questionsLoaded = false;
    renderHost(res.room);
    startPoll();
    loadRooms();
  });

  $('hCopyBtn').addEventListener('click', function () { copy($('hJoinUrl').value); });

  async function hostAction(action) {
    if (!code) return;
    var res = await call(action, { room: code }, true);
    if (!res.ok) { setError('hConsoleErr', errMsg(res.error)); return; }
    setError('hConsoleErr', '');
    if (res.room) { renderHost(res.room); state = res.room; }
  }
  $('hStartBtn').addEventListener('click', function () { hostAction('start'); });
  $('hNextBtn').addEventListener('click', function () { hostAction('next'); });
  $('hFinishBtn').addEventListener('click', function () { hostAction('finish'); });

  $('hQuestionToggle').addEventListener('click', function () {
    var form = $('hQuestionForm');
    form.hidden = !form.hidden;
    if (!form.hidden) $('hQText').focus();
  });

  $('hQAddBtn').addEventListener('click', async function () {
    if (!code) return;
    var body = {
      room: code,
      question: $('hQText').value.trim(),
      option1: $('hQOpt1').value.trim(),
      option2: $('hQOpt2').value.trim(),
      option3: $('hQOpt3').value.trim(),
      option4: $('hQOpt4').value.trim(),
      answer: Number($('hQAnswer').value)
    };
    var res = await call('add-question', body, true);
    if (!res.ok) { setError('hQErr', errMsg(res.error)); return; }
    setError('hQErr', '');
    ['hQText', 'hQOpt1', 'hQOpt2', 'hQOpt3', 'hQOpt4'].forEach(function (id) { $(id).value = ''; });
    $('hQuestionForm').hidden = true;
    toast(t('Sual əlavə edildi'));
    loadQuestions();
  });

  $('lqClaimBtn').addEventListener('click', async function () {
    if (!code || !token) return;
    var res = await call('contact', {
      room: code, token: token,
      phone: $('lqClaimPhone').value.trim(),
      email: $('lqClaimEmail').value.trim(),
      consent: $('lqClaimConsent').checked
    }, false);
    if (!res.ok) { setError('lqClaimErr', errMsg(res.error)); return; }
    setError('lqClaimErr', '');
    $('lqClaim').querySelector('summary').textContent = t('Əlaqə göndərildi');
    $('lqClaimBtn').hidden = true;
    toast(t('Əlaqə göndərildi'));
    if (res.room) state = res.room;
  });
  $('hNewBtn').addEventListener('click', function () {
    if (pollTimer) clearInterval(pollTimer);
    code = ''; state = null; lastIndex = -1; questionsLoaded = false;
    $('hostConsole').hidden = true;
    $('hostCreate').hidden = false;
    loadRooms();
  });

  // Aparıcı düyməsi: giriş varsa konsol, yoxdursa giriş səhifəsi.
  var toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'lq-btn small ghost';
  toggle.textContent = HOST ? t('Aparıcı paneli') : t('Daxil ol');
  toggle.addEventListener('click', function () {
    location.href = HOST
      ? SHARE + (code ? '?room=' + code + '&host=1' : '?host=1')
      : <?= json_encode(SITE_URL . '/auth/login.php') ?>;
  });
  document.querySelector('.lq-top').appendChild(toggle);

  if (FORCEHOST && HOST) {
    loadRooms();
  } else if (code) {
    var saved = localStorage.getItem(tokenKey(code));
    if (saved) { token = saved; startPoll(); }
    else { $('lqJoinBtn').focus(); }
  }
})();
</script>
</body>
</html>
