<?php
/**
 * SKYWEB.AZ — Analitika Paneli
 * SMM & Data Analitika Dashboard
 */
require_once __DIR__ . '/../../config/config.php';
ob_start(static function (string $html): string { return sky_translate_document_html($html); });
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="description" content="<?= e(__('analytics_panel_desc', 'Skyweb.az Analitika Paneli — Reklam kampaniyalarınızın performansını izləyin, statistikaları təhlil edin.')) ?>">
  <title><?= e(__('analytics_panel_title', 'Analitika Paneli')) ?> — <?= SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/sky.css?v=<?= sky_asset_ver('assets/css/sky.css') ?>">
  <?= render_i18n_script() ?>
  <script src="<?= SITE_URL ?>/assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    /* ── Analitika Paneli Styles ── */
    .analytics-page { padding-top: 90px; min-height: 100vh; }

    /* Breadcrumb */
    .breadcrumb {
      display: flex; align-items: center; gap: 0.5rem;
      font-size: 0.82rem; color: var(--text-muted);
      margin-bottom: 2rem;
    }
    .breadcrumb a { color: var(--neon-cyan); text-decoration: none; }
    .breadcrumb a:hover { text-decoration: underline; }
    .breadcrumb-sep { color: var(--text-muted); opacity: 0.4; }

    /* Page Header */
    .analytics-header {
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 1.5rem; flex-wrap: wrap; margin-bottom: 2.5rem;
    }
    .analytics-header-left { flex: 1; min-width: 200px; }
    .analytics-header-badge {
      display: inline-flex; align-items: center; gap: 0.5rem;
      background: rgba(99,102,241,0.12); border: 1px solid rgba(99,102,241,0.3);
      color: #a5b4fc; border-radius: 999px;
      padding: 0.3rem 1rem; font-size: 0.78rem; font-weight: 600;
      margin-bottom: 0.75rem;
    }
    .analytics-header-badge::before { content: '●'; font-size: 0.6rem; color: #6366f1; }
    .analytics-title {
      font-size: clamp(1.6rem, 4vw, 2.4rem); font-weight: 800;
      line-height: 1.2; margin-bottom: 0.5rem;
    }
    .analytics-subtitle { color: var(--text-muted); font-size: 0.95rem; }

    /* Date Filter */
    .date-filter-group {
      display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;
    }
    @media (max-width: 640px) {
      .analytics-header { gap: 1rem; margin-bottom: 1.75rem; }
      .date-filter-group { width: 100%; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 2px; -webkit-overflow-scrolling: touch; }
      .date-filter-group::-webkit-scrollbar { display: none; }
      .date-filter-btn { flex: 0 0 auto; }
    }
    .date-filter-btn {
      padding: 0.45rem 1rem; border-radius: var(--radius-sm);
      background: rgba(255,255,255,0.04); border: 1px solid var(--sky-border);
      color: var(--text-muted); font-size: 0.82rem; font-weight: 500;
      cursor: pointer; transition: var(--transition); white-space: nowrap;
    }
    .date-filter-btn:hover, .date-filter-btn.active {
      background: rgba(56,189,248,0.1); border-color: var(--neon-cyan);
      color: var(--neon-cyan);
    }
    .date-filter-btn.active { font-weight: 700; }

    /* KPI Cards */
    .kpi-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.25rem; margin-bottom: 2rem;
    }
    .kpi-card {
      background: var(--sky-card); border: 1px solid var(--sky-border);
      border-radius: var(--radius-md); padding: 1.25rem 1.5rem;
      position: relative; overflow: hidden; transition: var(--transition);
    }
    .kpi-card:hover { border-color: var(--sky-border-glow); transform: translateY(-3px); }
    .kpi-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
    }
    .kpi-card.kpi-cyan::before   { background: linear-gradient(90deg, var(--neon-cyan), transparent); }
    .kpi-card.kpi-purple::before { background: linear-gradient(90deg, var(--neon-purple), transparent); }
    .kpi-card.kpi-green::before  { background: linear-gradient(90deg, var(--neon-green), transparent); }
    .kpi-card.kpi-amber::before  { background: linear-gradient(90deg, var(--neon-amber), transparent); }
    .kpi-card.kpi-rose::before   { background: linear-gradient(90deg, var(--neon-rose), transparent); }

    .kpi-label { font-size: 0.78rem; color: var(--text-muted); font-weight: 500; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px; }
    .kpi-value { font-size: 1.9rem; font-weight: 800; line-height: 1; margin-bottom: 0.35rem; }
    .kpi-card.kpi-cyan   .kpi-value { color: var(--neon-cyan); }
    .kpi-card.kpi-purple .kpi-value { color: #a5b4fc; }
    .kpi-card.kpi-green  .kpi-value { color: var(--neon-green); }
    .kpi-card.kpi-amber  .kpi-value { color: var(--neon-amber); }
    .kpi-card.kpi-rose   .kpi-value { color: var(--neon-rose); }
    .kpi-change {
      display: inline-flex; align-items: center; gap: 0.3rem;
      font-size: 0.8rem; font-weight: 600;
    }
    .kpi-change.up   { color: var(--neon-green); }
    .kpi-change.down { color: var(--neon-rose); }
    .kpi-icon {
      position: absolute; right: 1rem; top: 1rem;
      width: 40px; height: 40px; border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      color: currentColor; opacity: 0.18;
    }
    .kpi-icon svg { width: 24px; height: 24px; display: block; }
    .kpi-card.kpi-cyan .kpi-icon { color: var(--neon-cyan); opacity: 0.22; }
    .kpi-card.kpi-purple .kpi-icon { color: #a5b4fc; opacity: 0.22; }
    .kpi-card.kpi-green .kpi-icon { color: var(--neon-green); opacity: 0.22; }
    .kpi-card.kpi-amber .kpi-icon { color: var(--neon-amber); opacity: 0.22; }
    .kpi-card.kpi-rose .kpi-icon { color: var(--neon-rose); opacity: 0.22; }

    /* Charts Grid */
    .charts-grid {
      display: grid; grid-template-columns: 2fr 1fr;
      gap: 1.25rem; margin-bottom: 2rem;
    }
    .charts-grid.charts-grid-2 { grid-template-columns: 1fr 1fr; }
    @media (max-width: 900px) { .charts-grid, .charts-grid.charts-grid-2 { grid-template-columns: 1fr; } }

    .chart-card {
      position: relative; overflow: hidden;
      background: linear-gradient(160deg, rgba(30,41,59,0.72), rgba(15,23,42,0.88));
      border: 1px solid rgba(148,163,184,0.16);
      border-radius: 24px; padding: 1.6rem;
      box-shadow: 0 18px 45px rgba(2,6,23,0.28), inset 0 1px 0 rgba(255,255,255,0.05);
      backdrop-filter: blur(12px);
    }
    .chart-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 1px;
      background: linear-gradient(90deg, transparent, rgba(56,189,248,0.45), rgba(167,139,250,0.35), transparent);
    }
    .chart-card-header {
      display: flex; align-items: flex-start; justify-content: space-between;
      margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;
    }
    .chart-card-title { font-size: 1.1rem; font-weight: 800; letter-spacing: -0.02em; color: #f8fafc; }
    .chart-card-meta { font-size: 0.8rem; color: #94a3b8; margin-top: 0.25rem; line-height: 1.5; }
    .chart-canvas-wrap { position: relative; background: radial-gradient(circle at top, rgba(56,189,248,0.08), rgba(15,23,42,0.22) 55%), rgba(2,6,23,0.18); border: 1px solid rgba(148,163,184,0.10); border-radius: 16px; padding: 1rem; }
    .chart-canvas-wrap canvas { max-height: 240px; }

    /* Platform Cards Grid */
    .platforms-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 1.25rem; margin-bottom: 2rem;
    }
    .platform-card {
      background: var(--sky-card); border: 1px solid var(--sky-border);
      border-radius: var(--radius-md); padding: 1.25rem 1.5rem;
      transition: var(--transition);
    }
    .platform-card:hover { border-color: var(--sky-border-glow); }
    .platform-header { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem; }
    .platform-icon {
      width: 40px; height: 40px; border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem; flex-shrink: 0;
    }
    .platform-icon.meta     { background: rgba(66,103,178,0.2); }
    .platform-icon.google   { background: rgba(234,67,53,0.2); }
    .platform-icon.tiktok   { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.08); }
    .platform-name { font-weight: 700; font-size: 0.95rem; }
    .platform-status { font-size: 0.75rem; color: var(--neon-green); }

    .platform-metric-row {
      display: flex; justify-content: space-between; align-items: center;
      padding: 0.4rem 0; border-bottom: 1px solid rgba(255,255,255,0.04);
      font-size: 0.83rem;
    }
    .platform-metric-row:last-child { border-bottom: none; }
    .platform-metric-label { color: var(--text-muted); }
    .platform-metric-val { font-weight: 600; }

    .progress-bar-wrap { margin-top: 0.75rem; }
    .progress-label { display: flex; justify-content: space-between; font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.3rem; }
    .progress-bar { height: 5px; background: rgba(255,255,255,0.07); border-radius: 99px; overflow: hidden; }
    .progress-fill { height: 100%; border-radius: 99px; transition: width 1s ease; }

    /* Reports Section */
    .reports-section { margin-bottom: 2rem; }
    .section-label-sm {
      font-size: 0.78rem; font-weight: 700; color: var(--neon-cyan);
      text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1rem;
    }
    .reports-header {
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;
    }
    .reports-title { font-size: 1.15rem; font-weight: 700; }
    @media (max-width: 720px) {
      .reports-header { flex-direction: column; align-items: stretch; }
      .search-filter-row { width: 100%; }
      .search-input, .filter-select { width: 100%; min-width: 0; }
    }
    .search-filter-row { display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; }
    .search-input {
      padding: 0.5rem 1rem; background: rgba(255,255,255,0.04);
      border: 1px solid var(--sky-border); border-radius: var(--radius-sm);
      color: var(--text-primary); font-size: 0.85rem; outline: none;
      transition: var(--transition); font-family: var(--font-main); min-width: 200px;
    }
    .search-input:focus { border-color: var(--neon-cyan); background: rgba(56,189,248,0.05); }
    .search-input::placeholder { color: var(--text-muted); }
    .filter-select {
      padding: 0.5rem 1rem; background: rgba(255,255,255,0.04);
      border: 1px solid var(--sky-border); border-radius: var(--radius-sm);
      color: var(--text-primary); font-size: 0.85rem; outline: none;
      cursor: pointer; transition: var(--transition); font-family: var(--font-main);
    }
    .filter-select:focus { border-color: var(--neon-cyan); }
    .filter-select option { background: #0d1127; }

    .reports-table-wrap {
      background: var(--sky-card); border: 1px solid var(--sky-border);
      border-radius: var(--radius-md); overflow: hidden;
    }
    .reports-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .reports-table th {
      padding: 0.9rem 1.25rem; text-align: left; font-size: 0.75rem;
      font-weight: 700; color: var(--text-muted); text-transform: uppercase;
      letter-spacing: 0.5px; background: rgba(255,255,255,0.02);
      border-bottom: 1px solid var(--sky-border);
    }
    .reports-table td {
      padding: 0.9rem 1.25rem; border-bottom: 1px solid rgba(255,255,255,0.04);
      color: var(--text-secondary); vertical-align: middle;
    }
    .reports-table tr:last-child td { border-bottom: none; }
    .reports-table tr:hover td { background: rgba(56,189,248,0.04); }
    .report-name { font-weight: 600; color: var(--text-primary); }

    .status-badge {
      display: inline-block; padding: 0.2rem 0.7rem; border-radius: 999px;
      font-size: 0.72rem; font-weight: 700;
    }
    .status-badge.active  { background: rgba(16,185,129,0.15); color: var(--neon-green); }
    .status-badge.paused  { background: rgba(245,158,11,0.15); color: var(--neon-amber); }
    .status-badge.ended   { background: rgba(148,163,184,0.1); color: var(--text-muted); }

    .btn-sm {
      padding: 0.35rem 0.8rem; border-radius: 6px; font-size: 0.78rem;
      font-weight: 600; cursor: pointer; border: none; transition: var(--transition);
      text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;
    }
    .btn-sm-ghost {
      background: rgba(56,189,248,0.08); color: var(--neon-cyan);
      border: 1px solid rgba(56,189,248,0.25);
    }
    .btn-sm-ghost:hover { background: rgba(56,189,248,0.18); }

    /* Package CTA */
    .packages-section { margin-bottom: 3rem; }
    .packages-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 1.25rem;
    }
    .pkg-card {
      background: var(--sky-card); border: 1px solid var(--sky-border);
      border-radius: var(--radius-lg); padding: 2rem; position: relative;
      transition: var(--transition); overflow: hidden;
    }
    .pkg-card:hover { border-color: var(--sky-border-glow); transform: translateY(-4px); box-shadow: 0 20px 50px -15px rgba(96,200,245,0.15); }
    .pkg-card.featured {
      border-color: rgba(99,102,241,0.5);
      background: linear-gradient(135deg, rgba(99,102,241,0.08) 0%, rgba(13,17,39,0.9) 100%);
    }
    .pkg-popular {
      position: absolute; top: 1rem; right: 1rem;
      background: linear-gradient(135deg, #6366f1, #8b5cf6);
      color: #fff; font-size: 0.7rem; font-weight: 700;
      padding: 0.25rem 0.7rem; border-radius: 999px;
    }
    .pkg-name { font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.5rem; }
    .pkg-desc { font-size: 0.83rem; color: var(--text-muted); margin-bottom: 1.5rem; }
    .pkg-features { list-style: none; margin-bottom: 1.75rem; }
    .pkg-features li {
      display: flex; align-items: flex-start; gap: 0.6rem;
      font-size: 0.85rem; padding: 0.35rem 0; color: var(--text-secondary);
    }
    .pkg-features li::before { content: '✓'; color: var(--neon-green); font-weight: 700; flex-shrink: 0; }
    .pkg-btn {
      display: block; width: 100%; padding: 0.85rem;
      text-align: center; border-radius: var(--radius-sm);
      font-weight: 700; font-size: 0.9rem; cursor: pointer;
      text-decoration: none; border: none; transition: var(--transition);
    }
    .pkg-btn-primary {
      background: linear-gradient(135deg, var(--neon-cyan), #6366f1); color: #fff;
    }
    .pkg-btn-primary:hover { box-shadow: 0 0 25px rgba(56,189,248,0.4); transform: translateY(-2px); }
    .pkg-btn-ghost {
      background: rgba(255,255,255,0.04); color: var(--text-primary);
      border: 1px solid var(--sky-border);
    }
    .pkg-btn-ghost:hover { background: rgba(255,255,255,0.08); border-color: var(--sky-border-glow); }

    /* Payment Modal */
    .pay-modal-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,0.8);
      backdrop-filter: blur(8px); z-index: 10000;
      display: flex; align-items: center; justify-content: center; padding: 1rem;
      opacity: 0; visibility: hidden; transition: var(--transition);
    }
    .pay-modal-overlay.open { opacity: 1; visibility: visible; }
    .pay-modal {
      background: #0d1127; border: 1px solid var(--sky-border);
      border-radius: var(--radius-xl); padding: 2.5rem;
      max-width: 480px; width: 100%; position: relative;
      transform: translateY(20px); transition: transform 0.3s ease;
    }
    .pay-modal-overlay.open .pay-modal { transform: translateY(0); }
    .pay-modal-close {
      position: absolute; top: 1rem; right: 1rem;
      background: rgba(255,255,255,0.06); border: 1px solid var(--sky-border);
      border-radius: 8px; width: 32px; height: 32px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; color: var(--text-muted); font-size: 1.1rem;
      transition: var(--transition);
    }
    .pay-modal-close:hover { background: rgba(244,63,94,0.15); color: var(--neon-rose); }
    .pay-modal-title { font-size: 1.3rem; font-weight: 800; margin-bottom: 0.4rem; }
    .pay-modal-pkg { font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem; }
    .pay-form-group { margin-bottom: 1rem; }
    .pay-form-label { display: block; font-size: 0.82rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.4rem; }
    .pay-form-input {
      width: 100%; padding: 0.75rem 1rem; background: rgba(255,255,255,0.04);
      border: 1px solid var(--sky-border); border-radius: var(--radius-sm);
      color: var(--text-primary); font-size: 0.9rem; outline: none;
      font-family: var(--font-main); transition: var(--transition);
    }
    .pay-form-input:focus { border-color: var(--neon-cyan); background: rgba(56,189,248,0.04); }
    .pay-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .pay-summary {
      background: rgba(56,189,248,0.06); border: 1px solid rgba(56,189,248,0.15);
      border-radius: var(--radius-sm); padding: 1rem; margin: 1.25rem 0;
    }
    .pay-summary-row { display: flex; justify-content: space-between; font-size: 0.85rem; padding: 0.2rem 0; }
    .pay-summary-row.total { font-weight: 700; font-size: 1rem; padding-top: 0.5rem; border-top: 1px solid rgba(255,255,255,0.08); margin-top: 0.3rem; }
    .pay-submit {
      width: 100%; padding: 1rem; border: none; cursor: pointer;
      background: linear-gradient(135deg, var(--neon-cyan), #6366f1);
      color: #fff; font-size: 0.95rem; font-weight: 700;
      border-radius: var(--radius-sm); transition: var(--transition);
    }
    .pay-submit:hover { box-shadow: 0 0 30px rgba(56,189,248,0.4); transform: translateY(-2px); }
    .pay-secure { text-align: center; font-size: 0.75rem; color: var(--text-muted); margin-top: 0.75rem; }

    /* Success Screen */
    .pay-success { text-align: center; display: none; }
    .pay-success-icon { font-size: 3.5rem; margin-bottom: 1rem; }
    .pay-success-title { font-size: 1.4rem; font-weight: 800; margin-bottom: 0.5rem; }
    .pay-success-msg { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem; }

    /* Responsive */
    @media (max-width: 768px) {
      .analytics-header { flex-direction: column; }
      .kpi-grid { grid-template-columns: 1fr 1fr; }
      .reports-table th:nth-child(3),
      .reports-table td:nth-child(3),
      .reports-table th:nth-child(5),
      .reports-table td:nth-child(5) { display: none; }
    }
    @media (max-width: 480px) {
      .kpi-grid { grid-template-columns: 1fr; }
      .pay-form-row { grid-template-columns: 1fr; }
    }
  </style>
  <!-- Favicon (inline SVG) -->
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='6 10 62 76'%3E%3Cdefs%3E%3ClinearGradient id='skySGradFav' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%2338bdf8'/%3E%3Cstop offset='100%25' stop-color='%230284c7'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z' fill='url(%23skySGradFav)'/%3E%3C/svg%3E">
</head>
<body>

<!-- Navbar -->
<nav id="main-navbar" class="navbar" role="navigation" aria-label="Əsas naviqasiya">
  <div class="container nav-inner">
    <?= render_language_switcher('module-lang-switch') ?>
    <a href="<?= SITE_URL ?>" class="logo" id="logo-link" aria-label="Skyweb.az Ana Səhifə">
      <div class="logo-icon" aria-hidden="true">
        <svg class="sky-logo-svg" viewBox="0 0 142 96" fill="none" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="skySGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#38bdf8" />
              <stop offset="100%" stop-color="#0284c7" />
            </linearGradient>
            <filter id="skyLogoGlow" x="-20%" y="-20%" width="140%" height="140%">
              <feGaussianBlur stdDeviation="3" result="blur" />
              <feMerge>
                <feMergeNode in="blur" />
                <feMergeNode in="SourceGraphic" />
              </feMerge>
            </filter>
          </defs>
          <path d="M12,74 L42,74 C50,74 54,70 54,64 C54,58 48,54 40,52 L26,48 C16,45 10,39 10,30 C10,20 18,14 30,14 L56,14 L52,22 L30,22 C26,22 22,25 22,30 C22,35 26,37 30,39 L44,43 C54,46 64,51 64,64 C64,75 56,82 43,82 L12,82 Z" fill="url(#skySGrad)" />
          <g filter="url(#skyLogoGlow)">
            <path d="M48,20 Q64,13 80,13 L110,13" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
            <circle cx="110" cy="13" r="2.2" fill="var(--neon-cyan)" />
            <path d="M54,32 Q70,30 84,30 L110,30" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
            <circle cx="110" cy="30" r="2.2" fill="var(--neon-cyan)" />
            <path d="M60,48 L110,48" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
            <circle cx="110" cy="48" r="2.2" fill="var(--neon-cyan)" />
            <path d="M54,64 Q70,66 84,66 L110,66" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
            <circle cx="110" cy="66" r="2.2" fill="var(--neon-cyan)" />
            <path d="M48,76 Q64,83 80,83 L110,83" stroke="var(--neon-cyan)" stroke-width="1.8" stroke-linecap="round" fill="none" opacity="0.85" />
            <circle cx="110" cy="83" r="2.2" fill="var(--neon-cyan)" />
            <g transform="translate(122, 5)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
              <path d="M2.5,12 h10 a2.5,2.5 0 0,0 2.2,-3.7 a3.5,3.5 0 0,0 -6.2,-2.3 a3,3 0 0,0 -5.3,1.5 a2,2 0 0,0 -0.7,4.5 z" />
            </g>
            <g transform="translate(122, 22)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
              <rect x="1" y="2" width="13" height="4.5" rx="1" />
              <rect x="1" y="8.5" width="13" height="4.5" rx="1" />
              <circle cx="3.5" cy="4.25" r="0.5" fill="var(--neon-cyan)" />
              <circle cx="3.5" cy="10.75" r="0.5" fill="var(--neon-cyan)" />
            </g>
            <g transform="translate(122, 40)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
              <path d="M1,2 L7.5,0.5 L14,2 L14,6 C14,10 11,12.5 7.5,14.5 C4,12.5 1,10 1,6 Z" />
              <path d="M4.5,7.5 L6.5,9.5 L10.5,5.5" />
            </g>
            <g transform="translate(122, 58.5)" stroke="var(--neon-cyan)" stroke-width="1.5" fill="none">
              <circle cx="7.5" cy="7.5" r="7" />
              <ellipse cx="7.5" cy="7.5" rx="2.5" ry="7" />
              <line x1="0.5" y1="7.5" x2="14.5" y2="7.5" stroke-linecap="round" stroke-linejoin="round" />
            </g>
            <g transform="translate(122, 75.5)" stroke="var(--neon-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
              <path d="M 7.5,0 L 14,3.5 L 14,11.5 L 7.5,15 L 1,11.5 L 1,3.5 Z" />
              <path d="M 1,3.5 L 7.5,7.5 L 14,3.5" />
              <path d="M 7.5,7.5 L 7.5,15" />
            </g>
          </g>
        </svg>
      </div>
      <span class="logo-text"><span class="logo-sky">sky</span><span class="logo-web">web</span><span class="dot-az">.az</span></span>
    </a>
    <a href="<?= SITE_URL ?>" style="color: var(--text-muted); text-decoration: none; font-size: 0.85rem; display: flex; align-items: center; gap: 0.4rem;">
      ← Ana səhifəyə qayıt
    </a>
  </div>
</nav>

<main class="analytics-page">
  <div class="container">

    <!-- Breadcrumb -->
    <nav class="breadcrumb" aria-label="Naviqasiya yolu">
      <a href="<?= SITE_URL ?>">Ana Səhifə</a>
      <span class="breadcrumb-sep">/</span>
      <span>Analitika Paneli</span>
    </nav>

    <!-- Page Header -->
    <div class="analytics-header">
      <div class="analytics-header-left">
        <div class="analytics-header-badge">SMM &amp; Data Analitika</div>
        <h1 class="analytics-title">
          Reklam <span class="gradient-text">Analitika</span> Paneli
        </h1>
        <p class="analytics-subtitle">Kampaniya nəticələrinizi aydın göstəricilərlə izləyin, performansı müqayisə edin və növbəti addımlarınızı daha inamla planlaşdırın.</p>
      </div>
      <div class="date-filter-group">
        <button class="date-filter-btn" onclick="setDateFilter(this, 7)">7 gün</button>
        <button class="date-filter-btn active" onclick="setDateFilter(this, 30)">30 gün</button>
        <button class="date-filter-btn" onclick="setDateFilter(this, 90)">3 ay</button>
        <button class="date-filter-btn" onclick="setDateFilter(this, 365)">1 il</button>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid" id="kpi-grid">
      <div class="kpi-card kpi-cyan">
        <div class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></div>
        <div class="kpi-label">Ümumi Baxış</div>
        <div class="kpi-value" data-count="21123" data-suffix="">21,123</div>
        <div class="kpi-change up">↑ +12.4% keçən aya görə</div>
      </div>
      <div class="kpi-card kpi-purple">
        <div class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3l14 9-7 1-4 7z"/><path d="M12 13l4 7"/></svg></div>
        <div class="kpi-label">Klik Sayı</div>
        <div class="kpi-value" data-count="1564" data-suffix="">1,564</div>
        <div class="kpi-change up">↑ +7.8% keçən aya görə</div>
      </div>
      <div class="kpi-card kpi-green">
        <div class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/></svg></div>
        <div class="kpi-label">Dönüşüm Sayı</div>
        <div class="kpi-value" data-count="158" data-suffix="">158</div>
        <div class="kpi-change up">↑ +15.2% keçən aya görə</div>
      </div>
      <div class="kpi-card kpi-amber">
        <div class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M16 12h4"/><circle cx="16.5" cy="12" r="1.2"/></svg></div>
        <div class="kpi-label">Reklam Xərci (AZN)</div>
        <div class="kpi-value" data-count="2083" data-suffix=" ₼">2,083 ₼</div>
        <div class="kpi-change down">↓ -3.1% keçən aya görə</div>
      </div>
      <div class="kpi-card kpi-rose">
        <div class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg></div>
        <div class="kpi-label">ROI</div>
        <div class="kpi-value" data-count="242" data-suffix="%">242%</div>
        <div class="kpi-change up">↑ +18.6% keçən aya görə</div>
      </div>
    </div>

    <div class="analytics-note" role="note" style="margin: 0 0 2rem; padding: 1rem 1.25rem; border-radius: 14px; border: 1px solid rgba(56,189,248,0.22); background: linear-gradient(135deg, rgba(56,189,248,0.10), rgba(99,102,241,0.08)); color: var(--text-secondary); font-size: 0.9rem; line-height: 1.7;">
      <strong style="color: var(--text-primary);">Məlumat qeydi:</strong> Burada təqdim olunan göstəricilər nümunəvi analitika məlumatlarıdır və sizinlə bağlanan müqavilə çərçivəsində seçilən paket xidmətlərinə, kampaniya həcminə və hədəflərə uyğun olaraq dəyişə bilər. Dəqiq paket tərkibi və qiymətləndirmə üçün əməkdaşlarımızla əlaqə saxlayaraq ətraflı məlumat ala bilərsiniz. Bu bölmə sizə imkanları aydın və şəffaf şəkildə tanıtmaq məqsədi daşıyır.
    </div>

    <!-- Charts -->
    <div class="charts-grid">
      <div class="chart-card">
        <div class="chart-card-header">
          <div>
            <div class="chart-card-title">Günlük Performans Məlumatları</div>
            <div class="chart-card-meta">Son 30 gündə reklamınızın gündəlik nəticələri</div>
          </div>
        </div>
        <div style="margin: 0 0 1rem; padding: 0.95rem 1rem; border-radius: 14px; background: linear-gradient(135deg, rgba(56,189,248,0.10), rgba(16,185,129,0.06)); border: 1px solid rgba(56,189,248,0.16); color: var(--text-secondary); font-size: 0.84rem; line-height: 1.7;">
          <strong style="color:var(--text-primary);">Sadə izah:</strong> <span style="color:#7dd3fc;">Baxış</span> — reklamın neçə dəfə görüldüyü, <span style="color:#a78bfa;">Klik</span> — üzərinə neçə dəfə basıldığı, <span style="color:#4ade80;">Dönüşüm</span> — insanın istədiyiniz addımı atmasıdır (məsələn, zəng, yazı və ya sifariş).<br>
          <span style="display:inline-block;margin-top:0.45rem;color:#bae6fd;"><strong style="color:#e0f2fe;">“100 bölmə/miqyas” nədir?</strong> Baxış sayı böyük olduğu üçün qrafikdə “hər 1 vahid = 100 baxış” kimi göstərilir. Məsələn, qrafikdə 150 görürsünüzsə, bu təxminən 15,000 baxış deməkdir. Bu, üç göstəricini eyni qrafikdə rahat müqayisə etmək üçündür.</span>
        </div>
        <div class="chart-canvas-wrap">
          <canvas id="lineChart"></canvas>
        </div>
      </div>
      <div class="chart-card">
        <div class="chart-card-header">
          <div>
            <div class="chart-card-title">Platform Paylanması</div>
            <div class="chart-card-meta">Reklam büdcəsi hansı platformaya gedib?</div>
          </div>
        </div>
        <div style="margin: 0 0 1rem; padding: 0.85rem 1rem; border-radius: 12px; background: rgba(99,102,241,0.07); border: 1px solid rgba(99,102,241,0.14); color: var(--text-secondary); font-size: 0.84rem; line-height: 1.65;">
          <strong style="color:var(--text-primary);">Sadə izah:</strong> Bu dairəvi qrafik büdcənin haraya xərcləndiyini göstərir. Hissə nə qədər böyükdürsə, həmin platformaya o qədər çox büdcə ayrılıb.
        </div>
        <div class="chart-canvas-wrap" style="display:flex;align-items:center;justify-content:center;">
          <canvas id="doughnutChart" style="max-height:220px;max-width:220px;"></canvas>
        </div>
      </div>
    </div>

    <!-- Second row of charts -->
    <div class="charts-grid charts-grid-2">
      <div class="chart-card">
        <div class="chart-card-header">
          <div>
            <div class="chart-card-title">Həftəlik Klik Analizi</div>
            <div class="chart-card-meta">Hansı platformada insanlar reklama daha çox klikləyib?</div>
          </div>
        </div>
        <div style="margin: 0 0 1rem; padding: 0.95rem 1rem; border-radius: 14px; background: linear-gradient(135deg, rgba(167,139,250,0.10), rgba(56,189,248,0.06)); border: 1px solid rgba(167,139,250,0.16); color: var(--text-secondary); font-size: 0.84rem; line-height: 1.7;">
          <strong style="color:var(--text-primary);">Sadə qeyd:</strong> Bu bölmə sizə hansı platformada (<strong style="color:#c4b5fd;">Meta</strong>, <strong style="color:#fca5a5;">Google</strong>, <strong style="color:#67e8f9;">TikTok</strong>) insanların reklamınıza daha çox klik etdiyini sadə şəkildə göstərir. Bunun sayəsində hansı yerin daha yaxşı nəticə verdiyini görür, büdcənizi doğru platformaya yönəldir və reklamdan daha çox fayda əldə edirsiniz.
        </div>
        <div class="chart-canvas-wrap">
          <canvas id="barChart"></canvas>
        </div>
      </div>
      <div class="chart-card">
        <div class="chart-card-header">
          <div>
            <div class="chart-card-title">Dönüşüm Funnel</div>
            <div class="chart-card-meta">Müştərinin ilk baxışdan alışa qədər keçdiyi yol</div>
          </div>
        </div>
        <div style="margin: 0 0 1rem; padding: 0.95rem 1rem; border-radius: 14px; background: linear-gradient(135deg, rgba(245,158,11,0.10), rgba(16,185,129,0.06)); border: 1px solid rgba(245,158,11,0.16); color: var(--text-secondary); font-size: 0.84rem; line-height: 1.7;">
          <strong style="color:var(--text-primary);">Sadə qeyd:</strong> Bu bölmə insanın reklamı görməsindən alış etməsinə qədər keçdiyi addımları göstərir: <strong style="color:#7dd3fc;">Baxış</strong> — reklamı görür, <strong style="color:#a5b4fc;">Klik</strong> — reklama basır, <strong style="color:#c4b5fd;">Maraq</strong> — məhsul/xidmətlə maraqlanır, <strong style="color:#fbbf24;">Əlaqə</strong> — yazır və ya zəng edir, <strong style="color:#4ade80;">Alış</strong> — müştəri məhsulu/xidməti alır və ya istədiyiniz əsas addımı tamamlayır. Bunun sayəsində insanların hansı mərhələdə azaldığını görür, zəif nöqtəni təkmilləşdirir və daha çox müştəri qazanırsınız.
        </div>
        <div class="chart-canvas-wrap">
          <canvas id="funnelBar"></canvas>
        </div>
      </div>
    </div>

    <!-- Platform Breakdown -->
    <div class="section-label-sm">// Platform Statistikaları</div>
    <div style="margin: 0 0 1.25rem; max-width: 760px; color: var(--text-muted); font-size: 0.92rem; line-height: 1.7;">
      Aşağıdakı kartlar hər platformanın nəticəsini sadə şəkildə göstərir: reklam nə qədər görünüb, neçə klik alıb və büdcə necə istifadə olunub.
    </div>
    <div class="platforms-grid">
      <div class="platform-card" style="background: linear-gradient(160deg, rgba(66,103,178,0.16), rgba(15,23,42,0.88)); border:1px solid rgba(99,102,241,0.22); border-radius:20px; box-shadow: 0 14px 35px rgba(2,6,23,0.22);">
        <div class="platform-header">
          <div class="platform-icon meta">📘</div>
          <div>
            <div class="platform-name">Meta Ads (Facebook/Instagram)</div>
            <div class="platform-status">● Aktiv kampaniya</div>
          </div>
        </div>
        <div class="platform-metric-row"><span class="platform-metric-label">Baxış</span><span class="platform-metric-val">142,300</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Klik</span><span class="platform-metric-val">6,840</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">CTR</span><span class="platform-metric-val">4.8%</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Xərc</span><span class="platform-metric-val">1,920 ₼</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Qazanc</span><span class="platform-metric-val">8,640 ₼</span></div>
        <div class="progress-bar-wrap">
          <div class="progress-label"><span>Büdcə istifadəsi</span><span>75%</span></div>
          <div class="progress-bar"><div class="progress-fill" style="width:75%;background:linear-gradient(90deg,#4267B2,#6366f1);"></div></div>
        </div>
        <div style="margin-top:1rem; padding:0.85rem 1rem; border-radius:12px; background:rgba(99,102,241,0.10); border:1px solid rgba(99,102,241,0.18); color:var(--text-secondary); font-size:0.83rem; line-height:1.65;">
          <strong style="color:var(--text-primary);">Sadə qeyd:</strong> Meta (Facebook və Instagram) reklamları sizi gündəlik sosial şəbəkə istifadə edən insanlara göstərir. Brendinizi tanıtmaq və maraqlanan müştərilər tapmaq üçün uyğundur.
        </div>
      </div>

      <div class="platform-card" style="background: linear-gradient(160deg, rgba(234,67,53,0.12), rgba(15,23,42,0.88)); border:1px solid rgba(251,146,60,0.20); border-radius:20px; box-shadow: 0 14px 35px rgba(2,6,23,0.22);">
        <div class="platform-header">
          <div class="platform-icon google">🔴</div>
          <div>
            <div class="platform-name">Google Ads</div>
            <div class="platform-status">● Aktiv kampaniya</div>
          </div>
        </div>
        <div class="platform-metric-row"><span class="platform-metric-label">Baxış</span><span class="platform-metric-val">98,600</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Klik</span><span class="platform-metric-val">4,720</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">CTR</span><span class="platform-metric-val">4.8%</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Xərc</span><span class="platform-metric-val">1,440 ₼</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Qazanc</span><span class="platform-metric-val">6,120 ₼</span></div>
        <div class="progress-bar-wrap">
          <div class="progress-label"><span>Büdcə istifadəsi</span><span>60%</span></div>
          <div class="progress-bar"><div class="progress-fill" style="width:60%;background:linear-gradient(90deg,#EA4335,#FBBC05);"></div></div>
        </div>
        <div style="margin-top:1rem; padding:0.85rem 1rem; border-radius:12px; background:rgba(251,146,60,0.10); border:1px solid rgba(251,146,60,0.18); color:var(--text-secondary); font-size:0.83rem; line-height:1.65;">
          <strong style="color:var(--text-primary);">Sadə qeyd:</strong> Google reklamları məhsul və ya xidmət axtaran insanlara sizi göstərir. Yəni artıq ehtiyacı olan, hazır müştərilərə çatmaq üçün çox faydalıdır.
        </div>
      </div>

      <div class="platform-card" style="background: linear-gradient(160deg, rgba(105,201,208,0.12), rgba(15,23,42,0.88)); border:1px solid rgba(103,232,249,0.20); border-radius:20px; box-shadow: 0 14px 35px rgba(2,6,23,0.22);">
        <div class="platform-header">
          <div class="platform-icon tiktok">🎵</div>
          <div>
            <div class="platform-name">TikTok Ads</div>
            <div class="platform-status" style="color:var(--neon-amber);">● Dayandırılıb</div>
          </div>
        </div>
        <div class="platform-metric-row"><span class="platform-metric-label">Baxış</span><span class="platform-metric-val">43,600</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Klik</span><span class="platform-metric-val">1,280</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">CTR</span><span class="platform-metric-val">2.9%</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Xərc</span><span class="platform-metric-val">480 ₼</span></div>
        <div class="platform-metric-row"><span class="platform-metric-label">Qazanc</span><span class="platform-metric-val">1,960 ₼</span></div>
        <div class="progress-bar-wrap">
          <div class="progress-label"><span>Büdcə istifadəsi</span><span>40%</span></div>
          <div class="progress-bar"><div class="progress-fill" style="width:40%;background:linear-gradient(90deg,#010101,#69C9D0);"></div></div>
        </div>
        <div style="margin-top:1rem; padding:0.85rem 1rem; border-radius:12px; background:rgba(103,232,249,0.08); border:1px solid rgba(103,232,249,0.16); color:var(--text-secondary); font-size:0.83rem; line-height:1.65;">
          <strong style="color:var(--text-primary);">Sadə qeyd:</strong> TikTok reklamları qısa videolarla daha aktiv və gənc auditoriyaya çatmağa kömək edir. Hazırda bu kampaniya dayandırılıb, amma ehtiyac olduqda yenidən aktivləşdirilə bilər.
        </div>
      </div>
    </div>

    <!-- Reports Table -->
    <div class="reports-section">
      <div class="reports-header">
        <div>
          <div class="section-label-sm">// Kampaniya Hesabatları</div>
          <div class="reports-title">Aktiv &amp; Keçmiş Kampaniyalar</div>
        </div>
        <div class="search-filter-row">
          <input type="text" class="search-input" id="reportSearch" placeholder="🔍 Kampaniya axtar..." oninput="filterReports(this.value)">
          <select class="filter-select" id="statusFilter" onchange="filterReports(document.getElementById('reportSearch').value)">
            <option value="">Bütün statuslar</option>
            <option value="Aktiv">Aktiv</option>
            <option value="Dayandırılıb">Dayandırılıb</option>
            <option value="Tamamlandı">Tamamlandı</option>
          </select>
        </div>
      </div>
      <div class="reports-table-wrap">
        <table class="reports-table" id="reportsTable">
          <thead>
            <tr>
              <th>Kampaniya Adı</th>
              <th>Platform</th>
              <th>Baxış</th>
              <th>Klik</th>
              <th>Xərc (AZN)</th>
              <th>ROI</th>
              <th>Status</th>
              <th>Əməliyyat</th>
            </tr>
          </thead>
          <tbody id="reportsBody">
            <tr data-name="Yay Endirimləri Kampaniyası" data-status="Aktiv">
              <td><span class="report-name">Yay Endirimləri Kampaniyası</span></td>
              <td>Meta Ads</td>
              <td>84,200</td>
              <td>3,840</td>
              <td>960 ₼</td>
              <td style="color:var(--neon-green)">+380%</td>
              <td><span class="status-badge active">Aktiv</span></td>
              <td><button class="btn-sm btn-sm-ghost">📊 Hesabat</button></td>
            </tr>
            <tr data-name="Yeni Məhsul Tanıtımı" data-status="Aktiv">
              <td><span class="report-name">Yeni Məhsul Tanıtımı</span></td>
              <td>Google Ads</td>
              <td>58,100</td>
              <td>2,640</td>
              <td>720 ₼</td>
              <td style="color:var(--neon-green)">+290%</td>
              <td><span class="status-badge active">Aktiv</span></td>
              <td><button class="btn-sm btn-sm-ghost">📊 Hesabat</button></td>
            </tr>
            <tr data-name="TikTok Gənclik Kampaniyası" data-status="Dayandırılıb">
              <td><span class="report-name">TikTok Gənclik Kampaniyası</span></td>
              <td>TikTok Ads</td>
              <td>43,600</td>
              <td>1,280</td>
              <td>480 ₼</td>
              <td style="color:var(--neon-amber)">+125%</td>
              <td><span class="status-badge paused">Dayandırılıb</span></td>
              <td><button class="btn-sm btn-sm-ghost">📊 Hesabat</button></td>
            </tr>
            <tr data-name="Bayram Xüsusi Təklif" data-status="Tamamlandı">
              <td><span class="report-name">Bayram Xüsusi Təklif</span></td>
              <td>Meta Ads</td>
              <td>112,400</td>
              <td>5,840</td>
              <td>1,440 ₼</td>
              <td style="color:var(--neon-green)">+442%</td>
              <td><span class="status-badge ended">Tamamlandı</span></td>
              <td><button class="btn-sm btn-sm-ghost">📊 Hesabat</button></td>
            </tr>
            <tr data-name="Brendinq Kampaniyası" data-status="Aktiv">
              <td><span class="report-name">Brendinq Kampaniyası</span></td>
              <td>Google Ads</td>
              <td>40,500</td>
              <td>2,080</td>
              <td>720 ₼</td>
              <td style="color:var(--neon-green)">+310%</td>
              <td><span class="status-badge active">Aktiv</span></td>
              <td><button class="btn-sm btn-sm-ghost">📊 Hesabat</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Packages -->
    <div class="packages-section">
      <div class="section-label-sm">// Xidmət Paketlər</div>
      <h2 style="font-size:1.4rem;font-weight:800;margin-bottom:0.5rem;">SMM &amp; Analitika Paketləri</h2>
      <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:1.5rem;">Biznesinizin ölçüsünə uyğun paket seçin. Bütün paketlər aylıq hesabat daxildir.</p>
      <div class="packages-grid">

        <div class="pkg-card">
          <div class="pkg-name">Başlanğıc</div>
          <div class="pkg-desc">Kiçik bizneslər &amp; startaplar üçün ideal</div>
          <ul class="pkg-features">
            <li>1 platforma (Meta və ya Google)</li>
            <li>Aylıq reklam büdcəsinin idarə edilməsi</li>
            <li>Hər ay 1 kreativ material</li>
            <li>Aylıq performans hesabatı</li>
            <li>E-poçt dəstəyi</li>
          </ul>
          <button class="pkg-btn pkg-btn-ghost" onclick="openPayModal('Başlanğıc Paketi')">Sifariş Ver</button>
        </div>

        <div class="pkg-card featured">
          <div class="pkg-popular">Ən Populyar</div>
          <div class="pkg-name">Peşəkar</div>
          <div class="pkg-desc">Orta ölçülü bizneslər üçün</div>
          <ul class="pkg-features">
            <li>2 platforma (Meta + Google)</li>
            <li>Aylıq reklam büdcəsinin idarə edilməsi</li>
            <li>Həftəlik 2 kreativ material</li>
            <li>Həftəlik analitika hesabatı</li>
            <li>A/B test kampaniyaları</li>
            <li>Şəxsi hesab meneceri</li>
            <li>WhatsApp dəstəyi</li>
          </ul>
          <button class="pkg-btn pkg-btn-primary" onclick="openPayModal('Peşəkar Paketi')">Sifariş Ver</button>
        </div>

        <div class="pkg-card">
          <div class="pkg-name">Korporativ</div>
          <div class="pkg-desc">Böyük bizneslər &amp; e-ticarət üçün</div>
          <ul class="pkg-features">
            <li>Bütün platformalar (Meta + Google + TikTok)</li>
            <li>Limitsiz reklam büdcəsi idarəetməsi</li>
            <li>Gündəlik kreativ məzmun</li>
            <li>Gündəlik analitika paneli</li>
            <li>İnfluencer marketinq dəstəyi</li>
            <li>Dedike hesab meneceri</li>
            <li>7/24 prioritet dəstək</li>
            <li>Hər ay stratejik görüş</li>
          </ul>
          <button class="pkg-btn pkg-btn-ghost" onclick="openPayModal('Korporativ Paketi')">Sifariş Ver</button>
        </div>

      </div>
    </div>

  </div><!-- /container -->
</main>

<!-- Payment Modal -->
<div class="pay-modal-overlay" id="payModal" onclick="handleModalClick(event)">
  <div class="pay-modal" role="dialog" aria-modal="true" aria-labelledby="payModalTitle">
    <button class="pay-modal-close" onclick="closePayModal()" aria-label="Bağla">✕</button>

    <!-- Form -->
    <div id="payFormSection">
      <div class="pay-modal-title" id="payModalTitle">💳 Sifariş &amp; Ödəniş</div>
      <div class="pay-modal-pkg" id="payModalPkg">Paket: —</div>

      <form id="payForm" onsubmit="submitPayment(event)">
        <div class="pay-form-group">
          <label class="pay-form-label" for="pay-name">Ad Soyad *</label>
          <input class="pay-form-input" id="pay-name" type="text" placeholder="Əli Həsənov" required>
        </div>
        <div class="pay-form-row">
          <div class="pay-form-group">
            <label class="pay-form-label" for="pay-phone">Telefon *</label>
            <input class="pay-form-input" id="pay-phone" type="tel" placeholder="+994 55 xxx xx xx" required>
          </div>
          <div class="pay-form-group">
            <label class="pay-form-label" for="pay-email">E-poçt *</label>
            <input class="pay-form-input" id="pay-email" type="email" placeholder="info@biznes.az" required>
          </div>
        </div>
        <div class="pay-form-group">
          <label class="pay-form-label" for="pay-company">Şirkət adı</label>
          <input class="pay-form-input" id="pay-company" type="text" placeholder="Şirkətinizin adı (istəyə bağlı)">
        </div>
        <div class="pay-form-group">
          <label class="pay-form-label" for="pay-note">Qeyd</label>
          <input class="pay-form-input" id="pay-note" type="text" placeholder="Əlavə istəklərinizi yazın...">
        </div>

        <div class="pay-summary" id="paySummary">
          <div class="pay-summary-row"><span>Paket:</span><span id="sumPkg">—</span></div>
          <div class="pay-summary-row"><span>Müddət:</span><span>Aylıq</span></div>
        </div>

        <button type="submit" class="pay-submit">🔐 Sifarişi Təsdiqlə</button>
        <div class="pay-secure">🔒 Məlumatlarınız şifrələnmiş kanalda təhlükəsiz ötürülür</div>
      </form>
    </div>

    <!-- Success -->
    <div class="pay-success" id="paySuccess">
      <div class="pay-success-icon">🎉</div>
      <div class="pay-success-title">Sifarişiniz qəbul edildi!</div>
      <div class="pay-success-msg" id="paySuccessMsg">Tezliklə WhatsApp və ya e-poçt vasitəsilə sizinlə əlaqə saxlayacağıq.</div>
      <button class="pkg-btn pkg-btn-primary" onclick="closePayModal()" style="display:inline-block;width:auto;padding:0.75rem 2rem;">Bağla</button>
    </div>
  </div>
</div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script>
// Date filter
function setDateFilter(btn, days) {
  document.querySelectorAll('.date-filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  // In production, this would fetch new data
  if (typeof skyToast === 'function') skyToast(days + ' günlük məlumatlar yükləndi', '📊', 2500);
}

// Reports filter
function filterReports(query) {
  const statusVal = document.getElementById('statusFilter').value;
  const rows = document.querySelectorAll('#reportsBody tr');
  rows.forEach(row => {
    const name   = (row.dataset.name   || '').toLowerCase();
    const status = (row.dataset.status || '');
    const matchQ = !query || name.includes(query.toLowerCase());
    const matchS = !statusVal || status === statusVal;
    row.style.display = (matchQ && matchS) ? '' : 'none';
  });
}

// Pay modal
let currentPkg = '';
function openPayModal(pkg) {
  currentPkg = pkg;
  document.getElementById('payModalPkg').textContent = 'Paket: ' + pkg;
  document.getElementById('sumPkg').textContent = pkg;
  document.getElementById('payFormSection').style.display = '';
  document.getElementById('paySuccess').style.display = 'none';
  document.getElementById('payForm').reset();
  document.getElementById('payModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closePayModal() {
  document.getElementById('payModal').classList.remove('open');
  document.body.style.overflow = '';
}
function handleModalClick(e) { if (e.target === document.getElementById('payModal')) closePayModal(); }
async function submitPayment(e) {
  e.preventDefault();
  const btn = e.target.querySelector('.pay-submit');
  const orig = btn.textContent;
  btn.textContent = 'Göndərilir...';
  btn.disabled = true;
  await new Promise(r => setTimeout(r, 1400));
  const name = document.getElementById('pay-name').value;
  document.getElementById('payFormSection').style.display = 'none';
  document.getElementById('paySuccess').style.display = '';
  document.getElementById('paySuccessMsg').textContent =
    name + ', sifarişiniz qəbul edildi! Tezliklə WhatsApp (+994 55 000 00 00) vasitəsilə sizinlə əlaqə saxlayacağıq.';
  btn.textContent = orig;
  btn.disabled = false;
}

// Charts
document.addEventListener('DOMContentLoaded', () => {
  Chart.defaults.color = '#94a3b8';
  Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';

  const tr = (s) => (window.SkyI18n && window.SkyI18n.tr) ? window.SkyI18n.tr(s) : s;
  const rand = (min, max) => Math.floor(Math.random() * (max - min) + min);
  const labels30 = Array.from({length: 30}, (_, i) => {
    const d = new Date();
    d.setDate(d.getDate() - 29 + i);
    return d.getDate() + '/' + (d.getMonth() + 1);
  });

  // Data is generated once so switching language does not reshuffle the charts.
  const data = {
    lineViews: labels30.map(() => rand(60, 180)),
    lineClicks: labels30.map(() => rand(200, 600)),
    lineConversions: labels30.map(() => rand(10, 80)),
    barMeta: [820, 940, 780, 1100, 960, 1240, 1080],
    barGoogle: [640, 720, 680, 840, 760, 920, 800],
    barTikTok: [220, 180, 260, 200, 240, 180, 160],
    funnel: [21123, 1564, 782, 349, 158]
  };

  let charts = [];
  function buildCharts() {
    charts.forEach((c) => c.destroy());
    charts = [];

    charts.push(new Chart(document.getElementById('lineChart'), {
      type: 'line',
      data: {
        labels: labels30,
        datasets: [
          { label: tr('Baxış (hər 1 vahid = 100 baxış)'), data: data.lineViews, borderColor: '#38bdf8', backgroundColor: 'rgba(56,189,248,0.08)', tension: 0.4, fill: true, pointRadius: 0, borderWidth: 2.5 },
          { label: tr('Klik'), data: data.lineClicks, borderColor: '#a5b4fc', backgroundColor: 'rgba(165,180,252,0.05)', tension: 0.4, fill: false, pointRadius: 0 },
          { label: tr('Dönüşüm'), data: data.lineConversions, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.05)', tension: 0.4, fill: false, pointRadius: 0 }
        ]
      },
      options: { responsive: true, interaction: { intersect: false, mode: 'index' }, plugins: { legend: { position: 'top', labels: { boxWidth: 10, padding: 16 } } }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, maxTicksLimit: 8 } }, y: { grid: { color: 'rgba(255,255,255,0.04)' } } } }
    }));

    charts.push(new Chart(document.getElementById('doughnutChart'), {
      type: 'doughnut',
      data: {
        labels: ['Meta Ads', 'Google Ads', 'TikTok Ads'],
        datasets: [{
          data: [1920, 1440, 480],
          backgroundColor: ['rgba(66,103,178,0.8)', 'rgba(234,67,53,0.8)', 'rgba(0,0,0,0.6)'],
          borderColor: ['#4267B2', '#EA4335', '#69C9D0'],
          borderWidth: 2
        }]
      },
      options: { responsive: true, cutout: '70%', plugins: { legend: { position: 'bottom', labels: { padding: 16, boxWidth: 12 } } } }
    }));

    charts.push(new Chart(document.getElementById('barChart'), {
      type: 'bar',
      data: {
        labels: [tr('B.E.'), tr('Ç.A.'), tr('Ç.'), tr('C.A.'), tr('C.'), tr('Ş.'), tr('B.')],
        datasets: [
          { label: 'Meta', data: data.barMeta, backgroundColor: 'rgba(66,103,178,0.7)', borderRadius: 4 },
          { label: 'Google', data: data.barGoogle, backgroundColor: 'rgba(234,67,53,0.7)', borderRadius: 4 },
          { label: 'TikTok', data: data.barTikTok, backgroundColor: 'rgba(105,201,208,0.7)', borderRadius: 4 }
        ]
      },
      options: { responsive: true, plugins: { legend: { position: 'top', labels: { boxWidth: 10, padding: 12 } } }, scales: { x: { stacked: false, grid: { display: false } }, y: { grid: { color: 'rgba(255,255,255,0.04)' } } } }
    }));

    charts.push(new Chart(document.getElementById('funnelBar'), {
      type: 'bar',
      data: {
        labels: [tr('Baxış'), tr('Klik'), tr('Maraq'), tr('Əlaqə'), tr('Alış')],
        datasets: [{ label: tr('İstifadəçilər'), data: data.funnel, backgroundColor: ['rgba(56,189,248,0.7)', 'rgba(99,102,241,0.7)', 'rgba(139,92,246,0.7)', 'rgba(245,158,11,0.7)', 'rgba(16,185,129,0.7)'], borderRadius: 6, borderSkipped: false }]
      },
      options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { color: 'rgba(255,255,255,0.04)' } }, y: { grid: { display: false } } } }
    }));
  }

  buildCharts();
  document.addEventListener('sky-lang-changed', buildCharts);});
</script>
</body>
</html>
