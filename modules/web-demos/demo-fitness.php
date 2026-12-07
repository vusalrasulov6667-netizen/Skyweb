<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/fitness-manager.php';
ob_start(static function (string $html): string { return sky_translate_document_html($html); });

$FIT       = require __DIR__ . '/../../config/demo-fitness.php';
$PROG      = require __DIR__ . '/../../config/fitness-programs.php';
$exerciseLib = $PROG['exercises'];
$programs    = $PROG['programs'];
$lang      = current_lang();
$t         = $FIT['texts'][$lang] ?? $FIT['texts']['az'];
$themes    = $FIT['themes'];
$themeKey  = 'sky';
$theme     = $themes[$themeKey];
$is_admin  = isLoggedIn();

/* ——— Chat thread token (per browser) ——— */
$thread = (string) ($_COOKIE['skygym_thread'] ?? '');
if (!preg_match('/^[a-f0-9]{16}$/', $thread)) {
    $thread = bin2hex(random_bytes(8));
    setcookie('skygym_thread', $thread, [
        'expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax',
    ]);
    $_COOKIE['skygym_thread'] = $thread;
}
$memberCode = (string) ($_COOKIE['skygym_member'] ?? '');
$me         = fit_member_by_code($memberCode);
$csrf       = csrf_token();

/** Render a value that is either a 4-language map or a plain string. */
$tr = static function ($value) use ($lang): string {
    if (is_array($value)) return (string) ($value[$lang] ?? ($value['az'] ?? ''));
    return (string) $value;
};

/** Kiçik SVG fiqur — hər hərəkət üçün eyni skelet, JS onu canlandırır. */
$figureSvg = static function (string $anim): string {
    return '<svg class="ex-fig" data-anim="' . e($anim) . '" viewBox="0 0 200 200" aria-hidden="true">'
        . '<ellipse class="ex-shadow" cx="100" cy="176" rx="44" ry="7"/>'
        . '<g class="ex-glow">'
        . '<line class="ex-limb ex-far ex-thigh2"/><line class="ex-limb ex-far ex-shin2"/><line class="ex-limb ex-far ex-foot2"/>'
        . '<line class="ex-limb ex-torso"/><line class="ex-limb ex-thigh"/><line class="ex-limb ex-shin"/><line class="ex-limb ex-foot"/>'
        . '<line class="ex-limb ex-arm"/><line class="ex-limb ex-fore"/>'
        . '<circle class="ex-head" r="8"/>'
        . '<g class="ex-bar" opacity="0"><line class="ex-bar-line" x1="-36" y1="0" x2="36" y2="0"/>'
        . '<circle class="ex-plate" cx="-30" cy="0" r="8"/><circle class="ex-plate" cx="30" cy="0" r="8"/></g>'
        . '<g class="ex-dbg" opacity="0"><circle class="ex-plate" r="6"/></g>'
        . '</g></svg>';
};

$members  = fit_get_members();
/* Gizlilik: məşqçi hamısını, üzv yalnız öz sətrini, qonaq heç kəsi görmür. */
$visibleMembers = [];
if ($is_admin) {
    $visibleMembers = $members;
} elseif ($me) {
    $visibleMembers = array_values(array_filter(
        $members,
        static fn($m) => (string) ($m['code'] ?? '') === (string) ($me['code'] ?? '')
    ));
}
$catalog  = fit_get_catalog();
$recipes  = array_merge($FIT['recipes'], fit_get_recipes());
$products = [];
if (empty($catalog)) {
    $products = $FIT['products'];
} else {
    foreach ($catalog as $p) {
        $products[] = [
            'id'      => (string) ($p['id'] ?? uniqid()),
            'title'   => ['az' => (string) ($p['title'] ?? ''), 'en' => (string) ($p['title'] ?? ''), 'ru' => (string) ($p['title'] ?? ''), 'tr' => (string) ($p['title'] ?? '')],
            'desc'    => ['az' => (string) ($p['desc'] ?? ''), 'en' => (string) ($p['desc'] ?? ''), 'ru' => (string) ($p['desc'] ?? ''), 'tr' => (string) ($p['desc'] ?? '')],
            'price'   => (float) ($p['price'] ?? 0),
            'portion' => ['az' => (string) ($p['portion'] ?? ''), 'en' => (string) ($p['portion'] ?? ''), 'ru' => (string) ($p['portion'] ?? ''), 'tr' => (string) ($p['portion'] ?? '')],
        ];
    }
}

$baseUrl = 'demo-fitness.php?lang=' . urlencode($lang);
$flash   = '';
$flashMap = [
    'member' => $t['reg_ok'],
    'order'  => $t['order_ok'],
    'chat'   => $t['chat_sent'],
    'recipe' => $t['rec_saved'],
    'csrf'   => $t['chat_wait'],
];

/* ——— POST actions ——— */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $token  = (string) ($_POST['csrf'] ?? '');
    $anchor = '#members';

    if (!csrf_verify($token)) {
        header('Location: ' . $baseUrl . '&msg=csrf#top');
        exit;
    }

    $limit = static fn(string $s, int $n): string => mb_substr(trim($s), 0, $n);
    $phoneOk = static fn(string $s): string => (string) preg_replace('/[^0-9+\s()-]/', '', $s);

    if ($action === 'register_member' || $action === 'add_member') {
        $name  = $limit((string) ($_POST['name'] ?? ''), 80);
        $phone = $limit($phoneOk((string) ($_POST['phone'] ?? '')), 24);
        $months = (int) ($_POST['months'] ?? 1);
        if ($months < 1 || $months > 24) $months = 1;
        $days    = $limit((string) ($_POST['days'] ?? ''), 60);
        $package = $limit((string) ($_POST['package'] ?? $t['pkg_monthly']), 40);
        if ($name !== '' && $phone !== '') {
            $created = fit_add_member([
                'name' => $name,
                'phone' => $phone,
                'start_date' => date('Y-m-d'),
                'duration_months' => $months,
                'package_type' => $package,
                'days' => $days !== '' ? $days : '—',
            ]);
            if (($action === 'register_member') && !empty($created['code'])) {
                setcookie('skygym_member', (string) $created['code'], [
                    'expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax',
                ]);
            }
        }
        header('Location: ' . $baseUrl . ($action === 'register_member' ? '&msg=member' : '') . '#members');
        exit;
    }

    if ($action === 'save_product') {
        if ($is_admin) {
            $title = $limit((string) ($_POST['product_title'] ?? ''), 80);
            $price = (float) ($_POST['product_price'] ?? 0);
            if ($title !== '' && $price > 0) {
                fit_save_product([
                    'title' => $title,
                    'desc' => $limit((string) ($_POST['product_desc'] ?? ''), 200),
                    'price' => $price,
                    'portion' => $limit((string) ($_POST['product_portion'] ?? '1 porsiya'), 40),
                ]);
            }
        }
        header('Location: ' . $baseUrl . '#store');
        exit;
    }

    if ($action === 'add_recipe') {
        if ($is_admin) {
            $rtitle = $limit((string) ($_POST['title'] ?? ''), 90);
            $rdesc  = $limit((string) ($_POST['desc'] ?? ''), 400);
            $period = in_array($_POST['period'] ?? '', ['daily', 'weekly', 'monthly'], true) ? (string) $_POST['period'] : 'daily';
            $goal   = in_array($_POST['goal'] ?? '', ['lose', 'gain', 'balance'], true) ? (string) $_POST['goal'] : 'balance';
            $emoji  = $limit((string) ($_POST['emoji'] ?? '🥗'), 8);
            if ($rtitle !== '' && $rdesc !== '') {
                fit_add_recipe([
                    'emoji' => $emoji !== '' ? $emoji : '🥗',
                    'period' => $period,
                    'goal' => $goal,
                    'kcal' => max(0, min(3000, (int) ($_POST['kcal'] ?? 0))),
                    'protein' => max(0, min(300, (int) ($_POST['protein'] ?? 0))),
                    'title' => ['az' => $rtitle],
                    'desc' => ['az' => $rdesc],
                ]);
            }
        }
        header('Location: ' . $baseUrl . '&msg=recipe#nutrition');
        exit;
    }

    if ($action === 'order_product') {
        $pid = (string) ($_POST['product_id'] ?? '');
        $picked = null;
        foreach ($products as $p) {
            if ((string) $p['id'] === $pid) { $picked = $p; break; }
        }
        $name  = $limit((string) ($_POST['name'] ?? ''), 80);
        $phone = $limit($phoneOk((string) ($_POST['phone'] ?? '')), 24);
        if ($picked && $name !== '' && $phone !== '') {
            fit_add_order([
                'product' => $tr($picked['title']),
                'price' => (float) $picked['price'],
                'name' => $name,
                'phone' => $phone,
                'note' => $limit((string) ($_POST['note'] ?? ''), 200),
                'member_code' => (string) ($me['code'] ?? ''),
            ]);
        }
        header('Location: ' . $baseUrl . '&msg=order#store');
        exit;
    }

    if ($action === 'chat_send') {
        $text  = $limit((string) ($_POST['text'] ?? ''), 800);
        $name  = $limit((string) ($_POST['name'] ?? ''), 80);
        $phone = $limit($phoneOk((string) ($_POST['phone'] ?? '')), 24);
        if ($text !== '' && $name !== '') {
            fit_add_message([
                'thread' => $thread,
                'role' => 'client',
                'name' => $name,
                'phone' => $phone,
                'text' => $text,
            ]);
        }
        header('Location: ' . $baseUrl . '&msg=chat#chat');
        exit;
    }

    if ($action === 'coach_reply') {
        $target = (string) ($_POST['thread'] ?? '');
        $text   = $limit((string) ($_POST['text'] ?? ''), 800);
        if ($is_admin && preg_match('/^[a-f0-9]{16}$/', $target) && $text !== '') {
            fit_add_message(['thread' => $target, 'role' => 'coach', 'text' => $text]);
        }
        header('Location: ' . $baseUrl . '#chat');
        exit;
    }

    header('Location: ' . $baseUrl . $anchor);
    exit;
}

$msgKey = (string) ($_GET['msg'] ?? '');
if (isset($flashMap[$msgKey])) $flash = $flashMap[$msgKey];

$myMessages = fit_thread_messages($thread);
$threads    = $is_admin ? fit_chat_threads() : [];
$orders     = $is_admin ? fit_get_orders() : [];
$rules      = $FIT['rules'][$lang] ?? $FIT['rules']['az'];

/* ——— Theme palette (same maths as the beauty demo, tuned for a dark gym) ——— */
$hx_arr = static function (string $hex): array {
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) return [0, 255, 255];
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
};
$hx_hex = static function (array $c): string {
    return sprintf('#%02x%02x%02x',
        max(0, min(255, (int) round($c[0]))),
        max(0, min(255, (int) round($c[1]))),
        max(0, min(255, (int) round($c[2])))
    );
};
$hx_mix = static function (array $a, array $b, float $t): array {
    $t = max(0.0, min(1.0, $t));
    return [$a[0] + ($b[0] - $a[0]) * $t, $a[1] + ($b[1] - $a[1]) * $t, $a[2] + ($b[2] - $a[2]) * $t];
};
$hx_rgbs = static function (array $c): string {
    return max(0, min(255, (int) round($c[0]))) . ', ' . max(0, min(255, (int) round($c[1]))) . ', ' . max(0, min(255, (int) round($c[2])));
};
$theme_palette = static function (array $th) use ($hx_arr, $hx_hex, $hx_mix, $hx_rgbs): array {
    $p    = $hx_arr((string) ($th['primary'] ?? '#00ffff'));
    $s    = $hx_arr((string) ($th['secondary'] ?? '#10b981'));
    $deep = [1, 16, 18];
    $ink  = $hx_mix($deep, $p, 0.05);
    $surf = $hx_mix($deep, $p, 0.10);
    return [
        'bg'      => $hx_hex($hx_mix($deep, $p, 0.03)),
        'surface' => $hx_hex($surf),
        'card'    => $hx_hex($hx_mix($deep, $p, 0.13)),
        'card2'   => $hx_hex($hx_mix($deep, $p, 0.18)),
        'border'  => 'rgba(' . $hx_rgbs($p) . ', 0.20)',
        'glow'    => 'rgba(' . $hx_rgbs($p) . ', 0.30)',
        'accent'  => $hx_hex($p),
        'accent2' => $hx_hex($s),
        'accent_rgb' => $hx_rgbs($p),
    ];
};
$palette = $theme_palette($theme);

$avatarLetter = static function (string $name): string {
    $name = trim($name);
    return $name === '' ? '?' : mb_strtoupper(mb_substr($name, 0, 1));
};
$maskName = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    if (count($parts) < 2) return (string) ($parts[0] ?? '');
    return $parts[0] . ' ' . mb_strtoupper(mb_substr($parts[1], 0, 1)) . '.';
};
$fmtTime = static function (string $iso): string {
    $ts = strtotime($iso) ?: time();
    return date('d.m H:i', $ts);
};
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($t['brand_name']) ?> — <?= e($t['brand_sub']) ?></title>
  <meta name="description" content="<?= e($t['hero_desc']) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --sky-bg: <?= $palette['bg'] ?>;
      --sky-surface: <?= $palette['surface'] ?>;
      --sky-card: <?= $palette['card'] ?>;
      --neon-cyan: <?= $palette['accent'] ?>;
      --neon-glow: <?= $palette['glow'] ?>;
      --electric-lime: <?= $palette['accent2'] ?>;
      --amber: #f59e0b;
      --text-main: #f1f5f9;
      --text-muted: #94a3b8;
      --border-glass: <?= $palette['border'] ?>;
      --font-heading: 'Outfit', sans-serif;
      --font-body: 'Inter', sans-serif;
    }
    <?php foreach ($themes as $tk => $th): $tp = $theme_palette($th); ?>
    body[data-theme="<?= e($tk) ?>"] {
      --sky-bg: <?= $tp['bg'] ?>;
      --sky-surface: <?= $tp['surface'] ?>;
      --sky-card: <?= $tp['card'] ?>;
      --neon-cyan: <?= $tp['accent'] ?>;
      --neon-glow: <?= $tp['glow'] ?>;
      --electric-lime: <?= $tp['accent2'] ?>;
      --border-glass: <?= $tp['border'] ?>;
      --dk-accent: <?= $tp['accent'] ?>;
      --dk-accent-rgb: <?= $tp['accent_rgb'] ?>;
    }
    <?php endforeach; ?>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; scroll-padding-top: 70px; }
    body {
      background-color: var(--sky-bg);
      background-image:
        radial-gradient(circle at 10% 12%, var(--neon-glow) 0%, transparent 42%),
        radial-gradient(circle at 92% 55%, var(--neon-glow) 0%, transparent 40%);
      color: var(--text-main);
      font-family: var(--font-body);
      line-height: 1.6;
      overflow-x: hidden;
      transition: background-color .25s ease;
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
    .demo-back-btn { display: inline-flex; align-items: center; gap: 6px; color: var(--neon-cyan); font-weight: 600; }
    .demo-back-btn:hover { text-shadow: 0 0 10px var(--neon-cyan); }

    .navbar {
      max-width: 1100px;
      margin: 0 auto;
      padding: 16px 24px;
      display: flex;
      align-items: center;
      gap: 16px;
      justify-content: space-between;
      flex-wrap: wrap;
    }
    .brand {
      display: flex; align-items: center; gap: 10px;
      font-family: var(--font-heading); font-weight: 900; font-size: 22px; color: #fff;
    }
    .brand svg { color: var(--neon-cyan); }
    .nav-links { display: flex; gap: 16px; list-style: none; font-size: 13.5px; font-weight: 600; }
    .nav-links a { color: var(--text-muted); transition: color 0.2s; }
    .nav-links a:hover { color: var(--neon-cyan); }
    .nav-tools { display: flex; align-items: center; gap: 12px; }
    .btn-nav {
      background: var(--neon-cyan); color: #001414; font-weight: 800;
      padding: 8px 20px; border-radius: 999px; box-shadow: 0 0 15px var(--neon-glow); font-size: 13px;
    }

    /* Theme picker */
    .theme-picker { display: flex; align-items: center; gap: 8px; }
    .theme-picker .tp-label { font-size: 11px; color: var(--text-muted); font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .theme-dots { display: flex; gap: 5px; padding: 4px 7px; background: rgba(0,0,0,.35); border: 1px solid var(--border-glass); border-radius: 999px; }
    .theme-dot {
      width: 13px; height: 13px; border-radius: 50%; padding: 0;
      background: var(--dot); box-shadow: 0 0 0 1px rgba(255,255,255,.28);
      transition: transform .15s ease, box-shadow .15s ease;
    }
    .theme-dot:hover { transform: scale(1.2); }
    .theme-dot.active { box-shadow: 0 0 0 2px #001414, 0 0 0 4px var(--dot); }

    .container { max-width: 1100px; margin: 0 auto; padding: 0 24px; }

    /* Hero */
    .hero {
      position: relative;
      border-radius: 22px;
      margin: 8px auto 42px;
      padding: 64px 40px 56px;
      overflow: hidden;
      border: 1px solid var(--border-glass);
      box-shadow: 0 24px 50px rgba(0,0,0,.55);
      background: #001414;
    }
    .hero::before {
      content: "";
      position: absolute; inset: 0;
      background: url('../../assets/images/skygym-bg.jpg') center 35%/cover no-repeat;
      opacity: .55;
      filter: saturate(.9) contrast(1.05);
      transform: scale(1.02);
    }
    .hero::after {
      content: "";
      position: absolute; inset: 0;
      background:
        linear-gradient(100deg, rgba(0,18,18,.96) 0%, rgba(0,18,18,.86) 42%, rgba(0,18,18,.35) 100%),
        radial-gradient(circle at 80% 20%, var(--neon-glow) 0%, transparent 55%);
    }
    .hero > * { position: relative; z-index: 1; }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(0, 0, 0, .45); border: 1px solid var(--neon-cyan); color: var(--neon-cyan);
      padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 800; margin-bottom: 18px;
      backdrop-filter: blur(4px);
    }
    .hero h1 {
      font-family: var(--font-heading); font-size: clamp(30px, 5vw, 54px);
      line-height: 1.06; font-weight: 900; letter-spacing: -.01em; margin-bottom: 16px; max-width: 15ch;
    }
    .hero h1 .highlight { color: var(--neon-cyan); text-shadow: 0 0 28px var(--neon-glow); }
    .hero p { font-size: 15px; color: #d3dde0; max-width: 52ch; margin-bottom: 26px; }
    .hero-tags { display: flex; flex-wrap: wrap; gap: 10px; }
    .hero-tag {
      font-size: 12px; font-weight: 700; color: #cfe3e3;
      background: rgba(255,255,255,.07); border: 1px solid var(--border-glass);
      padding: 7px 13px; border-radius: 999px;
    }
    .hero-tag strong { color: var(--neon-cyan); }
    .welcome-note {
      display: inline-flex; align-items: center; gap: 8px;
      margin-top: 20px; padding: 8px 14px; border-radius: 999px;
      background: rgba(255,255,255,.08); border: 1px solid var(--border-glass); font-size: 13px;
    }
    .welcome-note b { color: var(--neon-cyan); }

    .section-head { text-align: center; margin-bottom: 26px; }
    .section-head h2 { font-family: var(--font-heading); font-size: 27px; font-weight: 800; color: #fff; }
    .section-head p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

    .flash {
      max-width: 1100px; margin: 0 auto 26px; padding: 12px 18px;
      border-radius: 12px; font-size: 14px; font-weight: 600;
      background: rgba(16, 185, 129, .12); border: 1px solid rgba(16, 185, 129, .45); color: #bbf7d0;
    }

    /* Filter chips */
    .chip-row { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin-bottom: 22px; }
    .chip {
      background: rgba(255,255,255,.05); border: 1px solid var(--border-glass);
      color: var(--text-muted); padding: 6px 14px; border-radius: 999px;
      font-size: 12px; font-weight: 700; transition: all .15s ease;
    }
    .chip:hover { color: #fff; border-color: var(--neon-cyan); }
    .chip.active { background: var(--neon-cyan); color: #001414; border-color: var(--neon-cyan); }
    .chip-divider { width: 1px; align-self: stretch; background: var(--border-glass); margin: 2px 6px; }

    /* Recipes */
    .recipe-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 18px; margin-bottom: 30px; }
    .recipe-card {
      background: var(--sky-card);
      border: 1px solid var(--border-glass);
      border-radius: 18px; padding: 22px;
      display: flex; flex-direction: column; gap: 12px;
      position: relative; overflow: hidden;
      transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
    }
    .recipe-card::before {
      content: ""; position: absolute; inset: 0 auto 0 0; width: 3px;
      background: linear-gradient(var(--neon-cyan), var(--electric-lime));
      opacity: .85;
    }
    .recipe-card:hover { transform: translateY(-3px); border-color: var(--neon-cyan); box-shadow: 0 14px 30px rgba(0,0,0,.35); }
    .recipe-emoji {
      width: 46px; height: 46px; display: grid; place-items: center; font-size: 24px;
      border-radius: 12px; background: rgba(255,255,255,.06); border: 1px solid var(--border-glass);
    }
    .recipe-card h3 { font-family: var(--font-heading); font-size: 17px; color: #fff; line-height: 1.25; }
    .recipe-card p { font-size: 13px; color: var(--text-muted); line-height: 1.55; flex: 1; }
    .recipe-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .pill {
      font-size: 11px; font-weight: 800; letter-spacing: .02em;
      padding: 4px 10px; border-radius: 999px;
      background: rgba(255,255,255,.07); color: #dbe7e7; border: 1px solid var(--border-glass);
    }
    .pill.kcal { color: var(--electric-lime); border-color: rgba(16,185,129,.4); }
    .pill.protein { color: var(--neon-cyan); border-color: var(--border-glass); }
    .pill.goal-lose { color: #fca5a5; }
    .pill.goal-gain { color: #fdba74; }
    .pill.goal-balance { color: #a7f3d0; }
    .empty-note { text-align: center; color: var(--text-muted); font-size: 14px; padding: 24px 0; }

    /* Store */
    .store-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; margin-bottom: 34px; }
    .product-card {
      background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 16px;
      padding: 20px; display: flex; flex-direction: column; gap: 10px;
    }
    .product-card h3 { font-family: var(--font-heading); font-size: 16px; color: #fff; }
    .product-card p { font-size: 12.5px; color: var(--text-muted); flex: 1; }
    .product-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .price { font-family: var(--font-heading); font-size: 18px; font-weight: 800; color: var(--neon-cyan); }
    .portion { font-size: 11px; background: rgba(255,255,255,.06); padding: 4px 8px; border-radius: 6px; color: var(--text-muted); }
    .btn-order {
      background: transparent; border: 1px solid var(--neon-cyan); color: var(--neon-cyan);
      font-weight: 800; font-size: 12px; padding: 7px 14px; border-radius: 8px; transition: all .15s ease;
    }
    .btn-order:hover { background: var(--neon-cyan); color: #001414; }

    /* Forms */
    .admin-form, .panel-card {
      background: rgba(0, 22, 26, .92);
      border: 1px solid var(--border-glass);
      border-radius: 16px; padding: 22px; margin-bottom: 34px;
    }
    .panel-card h3 { font-family: var(--font-heading); font-size: 16px; margin-bottom: 12px; color: var(--neon-cyan); }
    .admin-badge {
      display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 800;
      background: rgba(255,255,255,.07); border: 1px solid var(--border-glass);
      padding: 3px 9px; border-radius: 999px; color: var(--text-muted); margin-bottom: 10px;
    }
    .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 14px; }
    .form-group { display: flex; flex-direction: column; gap: 4px; }
    .form-group label { font-size: 12px; font-weight: 700; color: #cbd5e1; }
    .form-group input, .form-group select, .form-group textarea {
      background: rgba(0, 18, 18, 0.85);
      border: 1px solid var(--border-glass);
      padding: 10px 14px; border-radius: 8px; color: #fff;
      font-family: inherit; outline: none; font-size: 13px; width: 100%;
      color-scheme: dark;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--neon-cyan); }
    .form-group textarea { resize: vertical; min-height: 74px; }
    .btn-submit {
      background: var(--neon-cyan); color: #001414; font-weight: 900;
      padding: 10px 20px; border-radius: 8px; font-size: 13px; box-shadow: 0 0 15px var(--neon-glow);
    }
    .btn-ghost {
      background: transparent; border: 1px solid var(--border-glass); color: var(--text-muted);
      padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 700;
    }

    /* Rules */
    .rules-box {
      position: relative; border-radius: 20px; overflow: hidden; margin-bottom: 46px;
      border: 1px solid var(--border-glass);
      background: url('../../assets/images/skygym-bg-2.jpg') center/cover no-repeat;
    }
    .rules-box::before {
      content: ""; position: absolute; inset: 0;
      background: linear-gradient(90deg, rgba(0, 16, 18, .96), rgba(0, 16, 18, .80));
    }
    .rules-inner { position: relative; z-index: 1; padding: 30px 28px; }
    .rules-inner h2 { font-family: var(--font-heading); font-size: 25px; color: #fff; margin-bottom: 4px; }
    .rules-inner > p { color: var(--text-muted); font-size: 13px; margin-bottom: 18px; }
    .rules-list { list-style: none; display: grid; gap: 10px; counter-reset: rule; }
    .rules-list li {
      counter-increment: rule; position: relative; padding-left: 40px;
      font-size: 14px; color: #d7e2e2;
    }
    .rules-list li::before {
      content: counter(rule);
      position: absolute; left: 0; top: 1px;
      width: 26px; height: 26px; border-radius: 8px; display: grid; place-items: center;
      background: var(--neon-cyan); color: #001414; font-weight: 900; font-size: 13px;
    }

    /* Chat */
    .chat-wrap { display: grid; gap: 18px; margin-bottom: 46px; }
    .chat-box {
      background: var(--sky-card); border: 1px solid var(--border-glass);
      border-radius: 18px; padding: 20px; display: flex; flex-direction: column; gap: 14px;
    }
    .chat-log { display: flex; flex-direction: column; gap: 10px; max-height: 400px; overflow-y: auto; padding-right: 4px; }
    .bubble {
      max-width: 84%; padding: 10px 14px; border-radius: 14px; font-size: 13.5px; line-height: 1.55;
      word-break: break-word; white-space: pre-wrap;
    }
    .bubble.client { align-self: flex-end; background: var(--neon-cyan); color: #001414; border-bottom-right-radius: 4px; }
    .bubble.coach { align-self: flex-start; background: rgba(255,255,255,.07); border: 1px solid var(--border-glass); color: #e8f1f1; border-bottom-left-radius: 4px; }
    .bubble .meta { display: block; font-size: 10px; opacity: .65; margin-top: 3px; }
    .chat-form { display: grid; gap: 10px; border-top: 1px solid var(--border-glass); padding-top: 14px; }
    .chat-form textarea { min-height: 64px; }
    .chat-ident { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .thread {
      border: 1px solid var(--border-glass); border-radius: 14px; padding: 14px;
      background: rgba(0,0,0,.2);
    }
    .thread summary {
      cursor: pointer; list-style: none; display: flex; align-items: center; gap: 10px;
      font-size: 13px; font-weight: 700; color: #e6eeee;
    }
    .thread summary::-webkit-details-marker { display: none; }
    .thread-avatar {
      width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center;
      background: var(--neon-cyan); color: #001414; font-weight: 900; font-size: 13px;
    }
    .thread-body { margin-top: 12px; display: grid; gap: 10px; }
    .thread-meta { font-size: 11px; color: var(--text-muted); }

    /* Workout programs */
    .program-tabs {
      display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-bottom: 22px;
    }
    .program-tab {
      background: rgba(255,255,255,.05); border: 1px solid var(--border-glass);
      color: var(--text-muted); padding: 10px 20px; border-radius: 14px;
      font-size: 13px; font-weight: 800; display: flex; align-items: center; gap: 8px;
      transition: all .16s ease;
    }
    .program-tab b { font-family: var(--font-heading); font-size: 20px; line-height: 1; }
    .program-tab:hover { color: #fff; border-color: var(--neon-cyan); }
    .program-tab.active {
      background: var(--neon-cyan); border-color: var(--neon-cyan); color: #001414;
      box-shadow: 0 0 22px var(--neon-glow);
    }
    .program-panel { display: none; }
    .program-panel.active { display: block; }
    .program-note {
      text-align: center; color: var(--text-muted); font-size: 13.5px;
      max-width: 62ch; margin: 0 auto 20px;
    }
    .program-day { margin-bottom: 26px; }
    .day-title {
      display: flex; align-items: center; gap: 10px;
      font-family: var(--font-heading); font-size: 17px; color: #fff;
      margin: 0 0 14px; padding-bottom: 8px; border-bottom: 1px solid var(--border-glass);
    }
    .day-num {
      width: 26px; height: 26px; border-radius: 8px; display: grid; place-items: center;
      background: var(--neon-cyan); color: #001414; font-size: 13px; font-weight: 900;
    }
    .ex-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(255px, 1fr)); gap: 16px; }
    .ex-card {
      background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 16px;
      overflow: hidden; display: flex; flex-direction: column;
      transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
    }
    .ex-card:hover { transform: translateY(-3px); border-color: var(--neon-cyan); box-shadow: 0 16px 34px rgba(0,0,0,.4); }
    .ex-stage {
      position: relative; background:
        radial-gradient(circle at 50% 32%, var(--neon-glow) 0%, transparent 62%),
        linear-gradient(160deg, rgba(0,0,0,.55), rgba(0,0,0,.15));
      border-bottom: 1px solid var(--border-glass);
    }
    .ex-fig { display: block; width: 100%; height: auto; aspect-ratio: 1 / 0.92; }
    .ex-fig .ex-limb { stroke: var(--neon-cyan); stroke-width: 6.5; stroke-linecap: round; fill: none; }
    .ex-fig .ex-limb.ex-far { stroke: var(--electric-lime); opacity: .45; stroke-width: 6; }
    .ex-fig .ex-head { fill: var(--neon-cyan); }
    .ex-fig .ex-glow { filter: drop-shadow(0 0 6px var(--neon-glow)); }
    .ex-fig .ex-shadow { fill: rgba(0,0,0,.45); }
    .ex-fig .ex-bar-line { stroke: #cbd5e1; stroke-width: 4; stroke-linecap: round; }
    .ex-fig .ex-plate { fill: #94a3b8; stroke: #e2e8f0; stroke-width: 1.5; }
    .ex-fig .ex-db { fill: #94a3b8; }
    .ex-loop {
      position: absolute; right: 10px; top: 10px; font-size: 10px; font-weight: 800;
      letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted);
      background: rgba(0,0,0,.45); border: 1px solid var(--border-glass);
      padding: 3px 8px; border-radius: 999px;
    }
    .ex-body { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 8px; }
    .ex-body h4 { font-family: var(--font-heading); font-size: 15.5px; color: #fff; line-height: 1.25; }
    .ex-cue { font-size: 12.5px; color: var(--text-muted); line-height: 1.5; flex: 1; }
    .ex-meta { display: flex; flex-wrap: wrap; gap: 6px; }
    .ex-meta .pill { font-size: 10.5px; }
    .program-cta {
      text-align: center; font-size: 13px; color: var(--text-muted);
      border: 1px dashed var(--border-glass); border-radius: 14px; padding: 14px 18px;
    }
    .program-cta a { color: var(--neon-cyan); font-weight: 800; }
    .members-note {
      font-size: 12.5px; color: var(--text-muted); text-align: center;
      margin: -10px auto 16px; max-width: 60ch;
    }
    .members-locked {
      text-align: center; background: var(--sky-card); border: 1px solid var(--border-glass);
      border-radius: 16px; padding: 34px 22px; margin-bottom: 26px;
    }
    .members-locked .lock-ico {
      width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center;
      margin: 0 auto 12px; background: rgba(255,255,255,.06); border: 1px solid var(--border-glass);
      color: var(--neon-cyan); font-size: 20px;
    }
    .members-locked p { font-size: 13.5px; color: var(--text-muted); margin-bottom: 16px; }

    /* Tables */
    .table-wrap {
      background: var(--sky-card); border: 1px solid var(--border-glass);
      border-radius: 16px; overflow-x: auto; margin-bottom: 30px;
    }
    table { width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; }
    th, td { padding: 12px 16px; border-bottom: 1px solid rgba(255,255,255,0.06); }
    th { background: rgba(0,0,0,0.2); color: var(--neon-cyan); font-weight: 700; white-space: nowrap; }
    td { color: #cbd5e1; }
    tr:last-child td { border-bottom: none; }

    /* Order modal */
    .modal { position: fixed; inset: 0; z-index: 1200; display: grid; place-items: center; padding: 20px; background: rgba(0,0,0,.7); backdrop-filter: blur(4px); }
    .modal[hidden] { display: none; }
    .modal-card {
      width: min(440px, 100%); background: #04191c; border: 1px solid var(--neon-cyan);
      border-radius: 18px; padding: 24px; box-shadow: 0 30px 70px rgba(0,0,0,.6);
      display: grid; gap: 12px;
    }
    .modal-card h3 { font-family: var(--font-heading); font-size: 18px; color: #fff; }
    .modal-card .m-sub { font-size: 12px; color: var(--text-muted); margin-top: -8px; }
    .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }

    footer { background: #001212; border-top: 1px solid var(--border-glass); padding: 30px 24px; text-align: center; }
    footer p { color: var(--text-muted); font-size: 12px; }

    @media (max-width: 1180px) {
      .theme-picker .tp-label { display: none; }
      .nav-links { gap: 13px; font-size: 12.8px; }
    }
    @media (max-width: 980px) {
      .nav-links { gap: 10px; font-size: 12px; }
      .btn-nav { padding: 7px 14px; font-size: 12px; }
    }
    @media (max-width: 820px) {
      .nav-links { display: none; }
      .hero { padding: 44px 22px 40px; }
      .hero h1 { max-width: none; }
      .chat-ident { grid-template-columns: 1fr; }
      .navbar { padding: 12px 16px; }
      .theme-picker .tp-label { display: none; }
    }
    @media (max-width: 480px) {
      .theme-dots { gap: 4px; }
      .theme-dot { width: 11px; height: 11px; }
      .btn-nav { padding: 7px 14px; font-size: 12px; }
    }
  </style>
  <link rel="stylesheet" href="assets/demo-kit.css">
  <?= render_i18n_script() ?>
  <script src="../../assets/js/sky-i18n.js?v=<?= sky_asset_ver('assets/js/sky-i18n.js') ?>"></script>
</head>
<body data-dk-demo="fitness" data-theme="sky" data-dk-accent="<?= e($palette['accent']) ?>" data-dk-phone="994503936998" data-dk-sticky data-dk-action="submitBooking" data-dk-sticky-label="Rezerv">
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
      <li><a href="#program"><?= e($t['nav_program']) ?></a></li>
      <li><a href="#chat"><?= e($t['nav_chat']) ?></a></li>
      <li><a href="#rules"><?= e($t['nav_rules']) ?></a></li>
      <li><a href="#members"><?= e($t['nav_members']) ?></a></li>
    </ul>
    <div class="nav-tools">
      <div class="theme-picker" title="<?= e($t['theme_label']) ?>">
        <span class="tp-label"><?= e($t['theme_label']) ?></span>
        <div class="theme-dots" role="group" aria-label="<?= e($t['theme_label']) ?>">
          <?php foreach ($themes as $tk => $th): ?>
            <button type="button"
                    class="theme-dot<?= $tk === $themeKey ? ' active' : '' ?>"
                    data-theme-key="<?= e($tk) ?>"
                    style="--dot: <?= e($th['primary']) ?>"
                    aria-label="<?= e($th['label']) ?>"
                    title="<?= e($th['label']) ?>"></button>
          <?php endforeach; ?>
        </div>
      </div>
      <a href="#join" class="btn-nav"><?= e($t['nav_join']) ?></a>
    </div>
  </header>

  <main class="container" id="top">
    <?php if ($flash !== ''): ?>
      <div class="flash" role="status"><?= e($flash) ?></div>
    <?php endif; ?>

    <!-- Hero -->
    <section class="hero">
      <span class="hero-badge"><?= e($t['hero_badge']) ?></span>
      <h1><?= e($t['hero_title_1']) ?><br><span class="highlight"><?= e($t['hero_title_2']) ?></span></h1>
      <p><?= e($t['hero_desc']) ?></p>
      <div class="hero-tags">
        <span class="hero-tag"><strong><?= count($recipes) ?></strong> <?= e($t['nav_nutrition']) ?></span>
        <span class="hero-tag"><strong><?= count($products) ?></strong> <?= e($t['nav_store']) ?></span>
        <span class="hero-tag"><?= e($t['chat_title']) ?></span>
      </div>
      <?php if ($me): ?>
        <div class="welcome-note">
          <?= e($t['welcome']) ?>, <b><?= e((string) ($me['name'] ?? '')) ?></b>
          <span style="opacity:.7">· <?= e((string) ($me['code'] ?? '')) ?></span>
        </div>
      <?php endif; ?>
    </section>

    <!-- Nutrition / recipes -->
    <section id="nutrition">
      <div class="section-head">
        <h2><?= e($t['nutrition_title']) ?></h2>
        <p><?= e($t['nutrition_sub']) ?></p>
      </div>

      <div class="chip-row" id="recipeFilters">
        <button type="button" class="chip active" data-filter="period" data-value="all"><?= e($t['filter_all']) ?></button>
        <button type="button" class="chip" data-filter="period" data-value="daily"><?= e($t['filter_daily']) ?></button>
        <button type="button" class="chip" data-filter="period" data-value="weekly"><?= e($t['filter_weekly']) ?></button>
        <button type="button" class="chip" data-filter="period" data-value="monthly"><?= e($t['filter_monthly']) ?></button>
        <span class="chip-divider" aria-hidden="true"></span>
        <button type="button" class="chip active" data-filter="goal" data-value="all"><?= e($t['goal_all']) ?></button>
        <button type="button" class="chip" data-filter="goal" data-value="lose"><?= e($t['goal_lose']) ?></button>
        <button type="button" class="chip" data-filter="goal" data-value="gain"><?= e($t['goal_gain']) ?></button>
        <button type="button" class="chip" data-filter="goal" data-value="balance"><?= e($t['goal_balance']) ?></button>
      </div>

      <div class="recipe-grid" id="recipeGrid">
        <?php if (empty($recipes)): ?>
          <p class="empty-note" style="grid-column:1/-1;"><?= e($t['recipes_empty']) ?></p>
        <?php endif; ?>
        <?php foreach ($recipes as $r):
            $rp = (string) ($r['period'] ?? 'daily');
            $rg = (string) ($r['goal'] ?? 'balance');
            $periodLabel = $t['filter_' . $rp] ?? $rp;
            $goalLabel = $t['goal_' . $rg] ?? $rg;
        ?>
          <article class="recipe-card" data-period="<?= e($rp) ?>" data-goal="<?= e($rg) ?>">
            <div class="recipe-emoji"><?= e((string) ($r['emoji'] ?? '🥗')) ?></div>
            <h3><?= e($tr($r['title'] ?? '')) ?></h3>
            <p><?= e($tr($r['desc'] ?? '')) ?></p>
            <div class="recipe-meta">
              <span class="pill"><?= e($periodLabel) ?></span>
              <span class="pill goal-<?= e($rg) ?>"><?= e($goalLabel) ?></span>
              <span class="pill kcal"><?= (int) ($r['kcal'] ?? 0) ?> <?= e($t['unit_kcal']) ?></span>
              <span class="pill protein"><?= (int) ($r['protein'] ?? 0) ?> g <?= e($t['unit_protein']) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <p class="empty-note" id="recipeEmpty" hidden><?= e($t['recipes_empty']) ?></p>

      <?php if ($is_admin): ?>
        <form method="POST" class="admin-form" id="recipeForm">
          <span class="admin-badge">🛠 <?= e($t['admin_title']) ?> — <?= e($t['admin_hint']) ?></span>
          <h3 style="font-family:var(--font-heading); font-size:16px; margin-bottom:12px; color:var(--neon-cyan);"><?= e($t['recipe_add_title']) ?></h3>
          <input type="hidden" name="action" value="add_recipe">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <div class="form-row">
            <div class="form-group">
              <label><?= e($t['rec_title']) ?></label>
              <input type="text" name="title" required maxlength="90" placeholder="Toyuq və düyü">
            </div>
            <div class="form-group">
              <label><?= e($t['rec_emoji']) ?></label>
              <input type="text" name="emoji" maxlength="8" placeholder="🍗" value="🥗">
            </div>
            <div class="form-group">
              <label><?= e($t['rec_period']) ?></label>
              <select name="period">
                <option value="daily"><?= e($t['filter_daily']) ?></option>
                <option value="weekly"><?= e($t['filter_weekly']) ?></option>
                <option value="monthly"><?= e($t['filter_monthly']) ?></option>
              </select>
            </div>
            <div class="form-group">
              <label><?= e($t['rec_goal']) ?></label>
              <select name="goal">
                <option value="balance"><?= e($t['goal_balance']) ?></option>
                <option value="lose"><?= e($t['goal_lose']) ?></option>
                <option value="gain"><?= e($t['goal_gain']) ?></option>
              </select>
            </div>
            <div class="form-group">
              <label><?= e($t['rec_kcal']) ?></label>
              <input type="number" name="kcal" min="0" max="3000" placeholder="450">
            </div>
            <div class="form-group">
              <label><?= e($t['rec_protein']) ?></label>
              <input type="number" name="protein" min="0" max="300" placeholder="40">
            </div>
          </div>
          <div class="form-group" style="margin-bottom:14px;">
            <label><?= e($t['rec_desc']) ?></label>
            <textarea name="desc" required maxlength="400"></textarea>
          </div>
          <button type="submit" class="btn-submit"><?= e($t['rec_save']) ?></button>
        </form>
      <?php endif; ?>
    </section>

    <!-- Supplement store -->
    <section id="store">
      <div class="section-head">
        <h2><?= e($t['store_title']) ?></h2>
        <p><?= e($t['store_sub']) ?></p>
      </div>

      <div class="store-grid">
        <?php foreach ($products as $p): ?>
          <div class="product-card">
            <h3><?= e($tr($p['title'])) ?></h3>
            <p><?= e($tr($p['desc'])) ?></p>
            <div class="product-foot">
              <div>
                <span class="price"><?= number_format((float) $p['price'], 2) ?> AZN</span>
                <span class="portion"><?= e($tr($p['portion'])) ?></span>
              </div>
              <button type="button" class="btn-order"
                      data-order-id="<?= e((string) $p['id']) ?>"
                      data-order-title="<?= e($tr($p['title'])) ?>"
                      data-order-price="<?= number_format((float) $p['price'], 2) ?> AZN"><?= e($t['order_btn']) ?></button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($is_admin): ?>
        <form method="POST" class="admin-form">
          <span class="admin-badge">🛠 <?= e($t['admin_title']) ?></span>
          <h3 style="font-family:var(--font-heading); font-size:16px; margin-bottom:12px; color:var(--neon-cyan);"><?= e($t['add_product_btn']) ?></h3>
          <input type="hidden" name="action" value="save_product">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <div class="form-row">
            <div class="form-group">
              <label><?= e($t['th_product']) ?></label>
              <input type="text" name="product_title" required maxlength="80" placeholder="BCAA Powder">
            </div>
            <div class="form-group">
              <label><?= e($t['th_price']) ?> (AZN)</label>
              <input type="number" step="0.1" min="0.1" name="product_price" required placeholder="3.50">
            </div>
            <div class="form-group">
              <label><?= e($t['rec_period']) ?></label>
              <input type="text" name="product_portion" required maxlength="40" placeholder="1 porsiya / 30g">
            </div>
          </div>
          <div class="form-group" style="margin-bottom:14px;">
            <label><?= e($t['rec_desc']) ?></label>
            <input type="text" name="product_desc" maxlength="200">
          </div>
          <button type="submit" class="btn-submit"><?= e($t['rec_save']) ?></button>
        </form>
      <?php endif; ?>
    </section>

    <!-- Workout programs -->
    <section id="program">
      <div class="section-head">
        <h2><?= e($t['program_title']) ?></h2>
        <p><?= e($t['program_sub']) ?></p>
      </div>

      <div class="program-tabs" role="tablist">
        <?php $firstTab = true; foreach ($programs as $pk => $p): ?>
          <button type="button" class="program-tab<?= $firstTab ? ' active' : '' ?>"
                  data-program="<?= e($pk) ?>" role="tab" aria-selected="<?= $firstTab ? 'true' : 'false' ?>">
            <b><?= e($pk) ?></b> <?= e($t['program_tab_' . $pk] ?? $t['program_day']) ?>
          </button>
        <?php $firstTab = false; endforeach; ?>
      </div>

      <?php $firstPanel = true; foreach ($programs as $pk => $p): ?>
        <div class="program-panel<?= $firstPanel ? ' active' : '' ?>" data-panel="<?= e($pk) ?>">
          <p class="program-note"><?= e($tr($p['note'])) ?></p>
          <?php foreach ($p['days'] as $di => $day): ?>
            <?php if (count($p['days']) > 1): ?>
              <h3 class="day-title"><span class="day-num"><?= $di + 1 ?></span> <?= e($tr($day['name'])) ?></h3>
            <?php endif; ?>
            <div class="ex-grid">
              <?php foreach ($day['ex'] as $exKey):
                  $exr = $exerciseLib[$exKey] ?? null;
                  if (!$exr) continue;
                  $isTime = $exKey === 'plank';
              ?>
                <article class="ex-card">
                  <div class="ex-stage">
                    <?= $figureSvg((string) ($exr['anim'] ?? $exKey)) ?>
                    <span class="ex-loop">↻</span>
                  </div>
                  <div class="ex-body">
                    <h4><?= e($tr($exr['name'])) ?></h4>
                    <p class="ex-cue"><?= e($tr($exr['cue'])) ?></p>
                    <div class="ex-meta">
                      <span class="pill kcal"><?= (int) $exr['sets'] ?> <?= e($t['program_sets']) ?> ×
                        <?= (int) $exr['reps'] ?> <?= e($isTime ? $t['program_seconds'] : $t['program_reps']) ?></span>
                      <span class="pill protein"><?= e($t['program_target']) ?>: <?= e($tr($exr['muscle'])) ?></span>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
          <p class="program-cta"><?= e($t['program_cta']) ?> <a href="#chat"><?= e($t['nav_chat']) ?></a></p>
          <p class="program-start"><a href="#program" class="btn-nav"><?= e($t['lesson_start']) ?></a></p>
        </div>
      <?php $firstPanel = false; endforeach; ?>
    </section>

    <!-- Coach chat -->
    <section id="chat">
      <div class="section-head">
        <h2><?= e($t['chat_title']) ?></h2>
        <p><?= e($t['chat_sub']) ?></p>
      </div>

      <div class="chat-wrap">
        <div class="chat-box">
          <div class="chat-log" id="chatLog">
            <?php if (empty($myMessages)): ?>
              <div class="bubble coach"><?= e($t['chat_intro']) ?><span class="meta"><?= e($t['chat_coach']) ?></span></div>
            <?php endif; ?>
            <?php foreach ($myMessages as $m):
                $isCoach = ($m['role'] ?? 'client') === 'coach';
            ?>
              <div class="bubble <?= $isCoach ? 'coach' : 'client' ?>">
                <?= nl2br(e((string) ($m['text'] ?? ''))) ?>
                <span class="meta"><?= e($isCoach ? $t['chat_coach'] : $t['chat_you']) ?> · <?= e($fmtTime((string) ($m['at'] ?? ''))) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <form method="POST" class="chat-form">
            <input type="hidden" name="action" value="chat_send">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <div class="chat-ident">
              <div class="form-group">
                <label><?= e($t['chat_name']) ?></label>
                <input type="text" name="name" required maxlength="80"
                       value="<?= e((string) ($me['name'] ?? '')) ?>" placeholder="Elmir">
              </div>
              <div class="form-group">
                <label><?= e($t['chat_phone']) ?></label>
                <input type="tel" name="phone" maxlength="24"
                       value="<?= e((string) ($me['phone'] ?? '')) ?>" placeholder="+994 50 000 00 00">
              </div>
            </div>
            <div class="form-group">
              <label class="sr-only" for="chatText"><?= e($t['chat_placeholder']) ?></label>
              <textarea id="chatText" name="text" required maxlength="800" placeholder="<?= e($t['chat_placeholder']) ?>"></textarea>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
              <span class="thread-meta"><?= e(empty($myMessages) ? '' : $t['chat_wait']) ?></span>
              <button type="submit" class="btn-submit"><?= e($t['chat_send']) ?></button>
            </div>
          </form>
        </div>

        <?php if ($is_admin): ?>
          <div class="panel-card">
            <span class="admin-badge">🛠 <?= e($t['admin_title']) ?></span>
            <h3><?= e($t['chat_threads']) ?></h3>
            <?php if (empty($threads)): ?>
              <p class="empty-note"><?= e($t['chat_no_threads']) ?></p>
            <?php else: ?>
              <?php foreach ($threads as $th):
                  $lastClient = '';
                  foreach ($th['messages'] as $mm) {
                      if (($mm['role'] ?? 'client') === 'client') $lastClient = (string) ($mm['name'] ?? '');
                  }
                  $thName = $th['name'] !== '' ? $th['name'] : $lastClient;
              ?>
                <details class="thread" style="margin-bottom:10px;">
                  <summary>
                    <span class="thread-avatar"><?= e($avatarLetter($thName)) ?></span>
                    <span><?= e($thName !== '' ? $thName : '—') ?></span>
                    <span class="thread-meta" style="margin-left:auto;"><?= e($th['phone']) ?> · <?= e($fmtTime((string) ($th['last_at'] ?? ''))) ?></span>
                  </summary>
                  <div class="thread-body">
                    <?php foreach ($th['messages'] as $m):
                        $isCoach = ($m['role'] ?? 'client') === 'coach';
                    ?>
                      <div class="bubble <?= $isCoach ? 'coach' : 'client' ?>">
                        <?= nl2br(e((string) ($m['text'] ?? ''))) ?>
                        <span class="meta"><?= e($isCoach ? $t['chat_coach'] : ($thName !== '' ? $thName : $t['chat_you'])) ?> · <?= e($fmtTime((string) ($m['at'] ?? ''))) ?></span>
                      </div>
                    <?php endforeach; ?>
                    <form method="POST" class="chat-form" style="border-top:none; padding-top:0;">
                      <input type="hidden" name="action" value="coach_reply">
                      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                      <input type="hidden" name="thread" value="<?= e($th['thread']) ?>">
                      <div class="form-group">
                        <textarea name="text" required maxlength="800" placeholder="<?= e($t['chat_reply_ph']) ?>"></textarea>
                      </div>
                      <button type="submit" class="btn-submit"><?= e($t['chat_reply_btn']) ?></button>
                    </form>
                  </div>
                </details>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Gym rules -->
    <section class="rules-box" id="rules">
      <div class="rules-inner">
        <h2><?= e($t['rules_title']) ?></h2>
        <p><?= e($t['rules_sub']) ?></p>
        <ol class="rules-list">
          <?php foreach ($rules as $rule): ?>
            <li><?= e((string) $rule) ?></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>

    <!-- Members -->
    <section id="members">
      <div class="section-head">
        <h2><?= e($t['members_title']) ?></h2>
        <p><?= e($t['members_sub']) ?></p>
      </div>

      <?php if (!$is_admin && !$me): ?>
        <div class="members-locked">
          <div class="lock-ico">🔒</div>
          <p><?= e($t['members_locked']) ?></p>
          <a href="#join" class="btn-nav"><?= e($t['nav_join']) ?></a>
        </div>
      <?php else: ?>
      <p class="members-note"><?= e($is_admin ? $t['members_admin_note'] : $t['members_own_note']) ?></p>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><?= e($t['th_name']) ?></th>
              <?php if ($is_admin): ?><th><?= e($t['th_phone']) ?></th><?php endif; ?>
              <th><?= e($t['th_start']) ?></th>
              <th><?= e($t['th_end']) ?></th>
              <th><?= e($t['th_package']) ?></th>
              <th><?= e($t['th_days']) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($visibleMembers)): ?>
              <tr>
                <td colspan="<?= $is_admin ? 6 : 5 ?>" style="text-align:center; color:var(--text-muted); padding:20px;"><?= e($t['members_empty']) ?></td>
              </tr>
            <?php else: ?>
              <?php foreach ($visibleMembers as $m):
                  $start  = $m['start_date'] ?? date('Y-m-d');
                  $months = (int) ($m['duration_months'] ?? 1);
                  $end    = date('Y-m-d', strtotime($start . ' +' . $months . ' month'));
                  $mine   = $me && ($me['code'] ?? '') === ($m['code'] ?? '');
                  $shown  = ($is_admin || $mine) ? (string) ($m['name'] ?? '') : $maskName((string) ($m['name'] ?? ''));
              ?>
                <tr<?= $mine ? ' style="background:rgba(255,255,255,.05);"' : '' ?>>
                  <td><strong><?= e($shown) ?></strong><?php if ($mine): ?> <span class="pill"><?= e($t['chat_you']) ?></span><?php endif; ?></td>
                  <?php if ($is_admin): ?><td><?= e((string) ($m['phone'] ?? '—')) ?></td><?php endif; ?>
                  <td><?= e($start) ?></td>
                  <td style="color:var(--electric-lime); font-weight:600;"><?= e($end) ?></td>
                  <td><?= e((string) ($m['package_type'] ?? '')) ?></td>
                  <td><?= e((string) ($m['days'] ?? '')) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <?php if ($is_admin): ?>
        <div class="panel-card">
          <span class="admin-badge">🛠 <?= e($t['admin_title']) ?></span>
          <h3><?= e($t['orders_title']) ?></h3>
          <?php if (empty($orders)): ?>
            <p class="empty-note"><?= e($t['orders_empty']) ?></p>
          <?php else: ?>
            <div class="table-wrap" style="margin-bottom:0;">
              <table>
                <thead>
                  <tr>
                    <th><?= e($t['th_product']) ?></th>
                    <th><?= e($t['th_price']) ?></th>
                    <th><?= e($t['th_name']) ?></th>
                    <th><?= e($t['th_phone']) ?></th>
                    <th><?= e($t['th_status']) ?></th>
                    <th><?= e($t['th_date']) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($orders as $o): ?>
                    <tr>
                      <td><?= e((string) ($o['product'] ?? '')) ?></td>
                      <td><?= number_format((float) ($o['price'] ?? 0), 2) ?> AZN</td>
                      <td><?= e((string) ($o['name'] ?? '')) ?></td>
                      <td><?= e((string) ($o['phone'] ?? '')) ?></td>
                      <td><span class="pill"><?= e($t['status_new']) ?></span></td>
                      <td><?= e($fmtTime((string) ($o['at'] ?? ''))) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Join / membership (separate from the member list) -->
    <section id="join">
      <div class="section-head">
        <h2><?= e($t['reg_title']) ?></h2>
        <p><?= e($t['reg_sub']) ?></p>
      </div>

      <div class="panel-card">
        <?php if ($me): ?>
          <p class="members-note" style="margin:0 0 14px; text-align:left;">
            <?= e($t['welcome']) ?>, <b style="color:var(--neon-cyan)"><?= e((string) ($me['name'] ?? '')) ?></b>
            <span style="opacity:.7">· <?= e((string) ($me['code'] ?? '')) ?></span>
          </p>
        <?php endif; ?>
        <form method="POST">
          <input type="hidden" name="action" value="register_member">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <div class="form-row">
            <div class="form-group">
              <label><?= e($t['reg_name']) ?></label>
              <input type="text" name="name" required maxlength="80" value="<?= e((string) ($me['name'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label><?= e($t['reg_phone']) ?></label>
              <input type="tel" name="phone" required maxlength="24" value="<?= e((string) ($me['phone'] ?? '')) ?>" placeholder="+994 50 000 00 00">
            </div>
            <div class="form-group">
              <label><?= e($t['reg_package']) ?></label>
              <select name="package">
                <option value="<?= e($t['pkg_monthly']) ?>"><?= e($t['pkg_monthly']) ?></option>
                <option value="<?= e($t['pkg_quarter']) ?>"><?= e($t['pkg_quarter']) ?></option>
                <option value="<?= e($t['pkg_half']) ?>"><?= e($t['pkg_half']) ?></option>
                <option value="<?= e($t['pkg_year']) ?>"><?= e($t['pkg_year']) ?></option>
              </select>
            </div>
            <div class="form-group">
              <label><?= e($t['reg_months']) ?></label>
              <select name="months">
                <option value="1">1</option>
                <option value="3">3</option>
                <option value="6">6</option>
                <option value="12">12</option>
              </select>
            </div>
            <div class="form-group">
              <label><?= e($t['reg_days']) ?></label>
              <input type="text" name="days" maxlength="60" placeholder="Həftədə 3 dəfə (1, 3, 5)">
            </div>
          </div>
          <button type="submit" class="btn-submit"><?= e($t['reg_submit']) ?></button>
        </form>
      </div>
    </section>
  </main>

  <footer>
    <p><?= e($t['footer_desc']) ?></p>
    <p style="margin-top: 4px;">&copy; <?= date('Y') ?> <?= e($t['brand_name']) ?>. <?= e($t['all_rights']) ?></p>
  </footer>

  <!-- Order modal -->
  <div class="modal" id="orderModal" hidden>
    <form method="POST" class="modal-card" id="orderForm">
      <h3><?= e($t['order_title']) ?></h3>
      <p class="m-sub" id="orderProduct">—</p>
      <input type="hidden" name="action" value="order_product">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="product_id" id="orderId" value="">
      <div class="form-group">
        <label><?= e($t['order_name']) ?></label>
        <input type="text" name="name" required maxlength="80" value="<?= e((string) ($me['name'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label><?= e($t['order_phone']) ?></label>
        <input type="tel" name="phone" required maxlength="24" value="<?= e((string) ($me['phone'] ?? '')) ?>" placeholder="+994 50 000 00 00">
      </div>
      <div class="form-group">
        <label><?= e($t['order_note']) ?></label>
        <input type="text" name="note" maxlength="200">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-ghost" id="orderCancel"><?= e($t['order_close']) ?></button>
        <button type="submit" class="btn-submit"><?= e($t['order_send']) ?></button>
      </div>
    </form>
  </div>

  <script>
  (function () {
    // ——— Theme picker (persisted per browser) ———
    var accents = <?= json_encode(array_map(static fn($th) => $th['primary'], $themes)) ?>;
    var keys = <?= json_encode(array_keys($themes)) ?>;
    function applyAccent(key) {
      if (accents[key]) {
        document.body.dataset.dkAccent = accents[key];
        document.documentElement.style.setProperty('--dk-accent', accents[key]);
      }
    }
    try {
      var saved = localStorage.getItem('skygym-theme');
      if (saved && keys.indexOf(saved) !== -1) document.body.dataset.theme = saved;
    } catch (e) {}
    applyAccent(document.body.dataset.theme);
    document.querySelectorAll('.theme-dot').forEach(function (dot) {
      var key = dot.dataset.themeKey;
      dot.classList.toggle('active', key === document.body.dataset.theme);
      dot.addEventListener('click', function () {
        document.body.dataset.theme = key;
        applyAccent(key);
        document.querySelectorAll('.theme-dot').forEach(function (d) {
          d.classList.toggle('active', d === dot);
        });
        try { localStorage.setItem('skygym-theme', key); } catch (e) {}
      });
    });

    // ——— Recipe filters ———
    var grid = document.getElementById('recipeGrid');
    var chips = document.querySelectorAll('#recipeFilters .chip');
    var empty = document.getElementById('recipeEmpty');
    var state = { period: 'all', goal: 'all' };
    function applyFilters() {
      if (!grid) return;
      var shown = 0;
      grid.querySelectorAll('.recipe-card').forEach(function (card) {
        var ok = (state.period === 'all' || card.dataset.period === state.period)
              && (state.goal === 'all' || card.dataset.goal === state.goal);
        card.style.display = ok ? '' : 'none';
        if (ok) shown++;
      });
      if (empty) empty.hidden = shown !== 0;
    }
    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        state[chip.dataset.filter] = chip.dataset.value;
        document.querySelectorAll('#recipeFilters .chip[data-filter="' + chip.dataset.filter + '"]').forEach(function (c) {
          c.classList.toggle('active', c === chip);
        });
        applyFilters();
      });
    });

    // ——— Order modal ———
    var modal = document.getElementById('orderModal');
    var orderTitle = document.getElementById('orderProduct');
    var orderId = document.getElementById('orderId');
    document.querySelectorAll('.btn-order').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (!modal) return;
        orderId.value = btn.dataset.orderId || '';
        orderTitle.textContent = (btn.dataset.orderTitle || '') + ' · ' + (btn.dataset.orderPrice || '');
        modal.hidden = false;
        var first = modal.querySelector('input[name="name"]');
        if (first) first.focus();
      });
    });
    function closeModal() { if (modal) modal.hidden = true; }
    var cancel = document.getElementById('orderCancel');
    if (cancel) cancel.addEventListener('click', closeModal);
    if (modal) {
      modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
    }

    // ——— Chat: keep the newest message in view ———
    var log = document.getElementById('chatLog');
    if (log) log.scrollTop = log.scrollHeight;
  })();
  </script>

  <script>
  /* ——— Məşq hərəkətlərinin animasiyası (SVG skelet) ——— */
  (function () {
    var L = { torso: 46, neck: 16, upper: 24, fore: 24, thigh: 32, shin: 32, foot: 13 };

    /* Bucaqlar «yuxarı»dan ölçülür: 0 = yuxarı, 90 = sağ, 180 = aşağı. */
    var POSES = {
      squat: {
        dur: 3600, shadow: [100, 178, 46],
        a: { hip: [100, 110], torso: 10, arm: 200, fore: 330, thigh: 180, shin: 185, foot: 85, bar: 'back', knee: 165, bodyTilt: 5, muscle: 'quads' },
        b: { hip: [100, 125], torso: 25, arm: 200, fore: 330, thigh: 150, shin: 195, foot: 85, bar: 'back', knee: 150, bodyTilt: -2, muscle: 'quads' }
      },
      deadlift: {
        dur: 3200, shadow: [104, 178, 48],
        a: { hip: [100, 108], torso: 10, arm: 178, fore: 178, thigh: 182, shin: 182, foot: 90, bar: 'hands', knee: 108, muscle: 'back' },
        b: { hip: [104, 114], torso: 62, arm: 180, fore: 180, thigh: 172, shin: 178, foot: 90, bar: 'hands', knee: 114, muscle: 'back' }
      },
      lunge: {
        dur: 3200, shadow: [104, 178, 50],
        a: { hip: [100, 108], torso: 8, arm: 180, fore: 180, thigh: 178, shin: 182, foot: 90, thigh2: 184, shin2: 178, knee: 165, muscle: 'legs' },
        b: { hip: [104, 120], torso: 12, arm: 176, fore: 182, thigh: 142, shin: 205, foot: 90, thigh2: 212, shin2: 160, knee: 150, muscle: 'legs' }
      },
      pushup: {
        dur: 3200, shadow: [113, 156, 66],
        a: { hip: [108, 116], torso: 92, hand: [168, 150], thigh: 248, shin: 250, foot: 20, bend: -1, muscle: 'chest' },
        b: { hip: [108, 128], torso: 92, hand: [168, 150], thigh: 248, shin: 250, foot: 20, bend: -1, muscle: 'chest' }
      },
      plank: {
        dur: 3400, shadow: [113, 156, 66],
        a: { hip: [108, 115], torso: 90, hand: [168, 150], thigh: 248, shin: 250, foot: 20, bend: -1, muscle: 'core' },
        b: { hip: [108, 115], torso: 90, hand: [168, 150], thigh: 248, shin: 250, foot: 20, bend: -1, muscle: 'core' }
      },
      pullup: {
        dur: 3200, shadow: [100, 186, 28],
        a: { hip: [100, 124], torso: 0, hand: [100, 40], thigh: 180, shin: 180, foot: 90, bar: 'fixed', bend: 1, muscle: 'lats' },
        b: { hip: [100, 98], torso: 0, hand: [100, 40], thigh: 176, shin: 184, foot: 90, bar: 'fixed', bend: 1, muscle: 'lats' }
      },
      press: {
        dur: 3000, shadow: [100, 178, 44],
        a: { hip: [100, 108], torso: 4, arm: 130, fore: 175, thigh: 180, shin: 180, foot: 90, db: true, muscle: 'shoulders' },
        b: { hip: [100, 106], torso: 2, arm: 8, fore: 4, thigh: 180, shin: 180, foot: 90, db: true, muscle: 'shoulders' }
      },
      curl: {
        dur: 3200, shadow: [100, 178, 44],
        a: { hip: [100, 108], torso: 6, arm: 182, fore: 182, thigh: 180, shin: 180, foot: 90, db: true, muscle: 'biceps' },
        b: { hip: [100, 108], torso: 6, arm: 182, fore: 40, thigh: 180, shin: 180, foot: 90, db: true, muscle: 'biceps' }
      },
      row: {
        dur: 3000, shadow: [104, 178, 50],
        a: { hip: [104, 116], torso: 62, arm: 182, fore: 182, thigh: 174, shin: 180, foot: 90, db: true, muscle: 'back' },
        b: { hip: [104, 116], torso: 62, arm: 202, fore: 330, thigh: 174, shin: 180, foot: 90, db: true, muscle: 'back' }
      },
      crunch: {
        dur: 3400, shadow: [95, 160, 54],
        a: { hip: [90, 152], torso: 270, hand: [36, 146], thigh: 44, shin: 130, foot: 90 },
        b: { hip: [90, 152], torso: 305, hand: [36, 146], thigh: 44, shin: 130, foot: 90 }
      }
    };

    function J(o, a, len) {
      var r = a * Math.PI / 180;
      return [o[0] + Math.sin(r) * len, o[1] - Math.cos(r) * len];
    }

    /* İki bəndli IK: çiyin və əl verilir, dirsək tapılır. */
    function IK(s, h, l1, l2, bend) {
      var dx = h[0] - s[0], dy = h[1] - s[1];
      var d = Math.sqrt(dx * dx + dy * dy) || 0.001;
      d = Math.min(d, l1 + l2 - 0.01);
      var a = (l1 * l1 - l2 * l2 + d * d) / (2 * d);
      var hh = Math.sqrt(Math.max(0, l1 * l1 - a * a));
      var mx = s[0] + dx * a / d, my = s[1] + dy * a / d;
      var px = -dy / d, py = dx / d;
      return [mx + px * hh * (bend || 1), my + py * hh * (bend || 1)];
    }

    function mixPose(a, b, t) {
      var p = {};
      ['torso', 'arm', 'fore', 'thigh', 'shin', 'foot', 'thigh2', 'shin2', 'foot2', 'bend'].forEach(function (k) {
        var av = a[k] === undefined ? (b[k] === undefined ? 0 : b[k]) : a[k];
        var bv = b[k] === undefined ? av : b[k];
        p[k] = av + (bv - av) * t;
      });
      ['hip', 'hand'].forEach(function (k) {
        if (a[k]) {
          p[k] = [a[k][0] + (b[k][0] - a[k][0]) * t, a[k][1] + (b[k][1] - a[k][1]) * t];
        }
      });
      p.bar = a.bar || b.bar || null;
      p.db = a.db || b.db;
      return p;
    }

    function setLine(el, A, B) {
      el.setAttribute('x1', A[0].toFixed(1));
      el.setAttribute('y1', A[1].toFixed(1));
      el.setAttribute('x2', B[0].toFixed(1));
      el.setAttribute('y2', B[1].toFixed(1));
    }

    function draw(refs, id, t) {
  // Draw human-like figure instead of stick figure
  var ex = POSES[id];
  var p = mixPose(ex.a, ex.b, t);
  var cx = 150, cy = 100;
  var scale = 0.8;
  
  // Helper to convert pose to screen coords
  function toScreen(pose) {
  return {
  head: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale],
  shoulder: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 20 * scale],
  elbow: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 40 * scale],
  hand: [cx + (pose.hand[0] - 100) * scale, cy - (pose.hand[1] - 100) * scale],
  hip: [cx + (pose.hip[0] - 100) * scale, cy],
  knee: [cx + (pose.hip[0] - 100) * scale, cy + 20 * scale],
  foot: [cx + (pose.foot[0] - 100) * scale, cy + 40 * scale]
  };
  }
  
  var s = toScreen(p);
  
  // Head
  ctx.beginPath();
  ctx.arc(s.head[0], s.head[1], 8 * scale, 0, Math.PI * 2);
  ctx.fillStyle = '#ffcc99';
  ctx.fill();
  
  // Torso
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.hip[0], s.hip[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 6 * scale;
  ctx.stroke();
  
  // Arms
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.elbow[0], s.elbow[1]);
  ctx.lineTo(s.hand[0], s.hand[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 4 * scale;
  ctx.stroke();
  
  // Legs
  ctx.beginPath();
  ctx.moveTo(s.hip[0], s.hip[1]);
  ctx.lineTo(s.knee[0], s.knee[1]);
  ctx.lineTo(s.foot[0], s.foot[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 5 * scale;
  ctx.stroke();
}
  // Draw human-like figure instead of stick figure
  var ex = POSES[id];
  var p = mixPose(ex.a, ex.b, t);
  var cx = 150, cy = 100;
  var scale = 0.8;
  
  // Helper to convert pose to screen coords
  function toScreen(pose) {
  return {
  head: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale],
  shoulder: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 20 * scale],
  elbow: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 40 * scale],
  hand: [cx + (pose.hand[0] - 100) * scale, cy - (pose.hand[1] - 100) * scale],
  hip: [cx + (pose.hip[0] - 100) * scale, cy],
  knee: [cx + (pose.hip[0] - 100) * scale, cy + 20 * scale],
  foot: [cx + (pose.foot[0] - 100) * scale, cy + 40 * scale]
  };
  }
  
  var s = toScreen(p);
  
  // Head
  ctx.beginPath();
  ctx.arc(s.head[0], s.head[1], 8 * scale, 0, Math.PI * 2);
  ctx.fillStyle = '#ffcc99';
  ctx.fill();
  
  // Torso
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.hip[0], s.hip[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 6 * scale;
  ctx.stroke();
  
  // Arms
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.elbow[0], s.elbow[1]);
  ctx.lineTo(s.hand[0], s.hand[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 4 * scale;
  ctx.stroke();
  
  // Legs
  ctx.beginPath();
  ctx.moveTo(s.hip[0], s.hip[1]);
  ctx.lineTo(s.knee[0], s.knee[1]);
  ctx.lineTo(s.foot[0], s.foot[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 5 * scale;
  ctx.stroke();
}
  // Draw human-like figure instead of stick figure
  var ex = POSES[id];
  var p = mixPose(ex.a, ex.b, t);
  var cx = 150, cy = 100;
  var scale = 0.8;
  
  // Helper to convert pose to screen coords
  function toScreen(pose) {
  return {
  head: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale],
  shoulder: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 20 * scale],
  elbow: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 40 * scale],
  hand: [cx + (pose.hand[0] - 100) * scale, cy - (pose.hand[1] - 100) * scale],
  hip: [cx + (pose.hip[0] - 100) * scale, cy],
  knee: [cx + (pose.hip[0] - 100) * scale, cy + 20 * scale],
  foot: [cx + (pose.foot[0] - 100) * scale, cy + 40 * scale]
  };
  }
  
  var s = toScreen(p);
  
  // Head
  ctx.beginPath();
  ctx.arc(s.head[0], s.head[1], 8 * scale, 0, Math.PI * 2);
  ctx.fillStyle = '#ffcc99';
  ctx.fill();
  
  // Torso
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.hip[0], s.hip[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 6 * scale;
  ctx.stroke();
  
  // Arms
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.elbow[0], s.elbow[1]);
  ctx.lineTo(s.hand[0], s.hand[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 4 * scale;
  ctx.stroke();
  
  // Legs
  ctx.beginPath();
  ctx.moveTo(s.hip[0], s.hip[1]);
  ctx.lineTo(s.knee[0], s.knee[1]);
  ctx.lineTo(s.foot[0], s.foot[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 5 * scale;
  ctx.stroke();
}
  // Draw human-like figure instead of stick figure
  var ex = POSES[id];
  var p = mixPose(ex.a, ex.b, t);
  var cx = 150, cy = 100;
  var scale = 0.8;
  
  // Helper to convert pose to screen coords
  function toScreen(pose) {
  return {
  head: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale],
  shoulder: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 20 * scale],
  elbow: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 40 * scale],
  hand: [cx + (pose.hand[0] - 100) * scale, cy - (pose.hand[1] - 100) * scale],
  hip: [cx + (pose.hip[0] - 100) * scale, cy],
  knee: [cx + (pose.hip[0] - 100) * scale, cy + 20 * scale],
  foot: [cx + (pose.foot[0] - 100) * scale, cy + 40 * scale]
  };
  }
  
  var s = toScreen(p);
  
  // Head
  ctx.beginPath();
  ctx.arc(s.head[0], s.head[1], 8 * scale, 0, Math.PI * 2);
  ctx.fillStyle = '#ffcc99';
  ctx.fill();
  
  // Torso
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.hip[0], s.hip[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 6 * scale;
  ctx.stroke();
  
  // Arms
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.elbow[0], s.elbow[1]);
  ctx.lineTo(s.hand[0], s.hand[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 4 * scale;
  ctx.stroke();
  
  // Legs
  ctx.beginPath();
  ctx.moveTo(s.hip[0], s.hip[1]);
  ctx.lineTo(s.knee[0], s.knee[1]);
  ctx.lineTo(s.foot[0], s.foot[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 5 * scale;
  ctx.stroke();
}
  // Draw human-like figure instead of stick figure
  var ex = POSES[id];
  var p = mixPose(ex.a, ex.b, t);
  var cx = 150, cy = 100;
  var scale = 0.8;
  
  // Helper to convert pose to screen coords
  function toScreen(pose) {
  return {
  head: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale],
  shoulder: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 20 * scale],
  elbow: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 40 * scale],
  hand: [cx + (pose.hand[0] - 100) * scale, cy - (pose.hand[1] - 100) * scale],
  hip: [cx + (pose.hip[0] - 100) * scale, cy],
  knee: [cx + (pose.hip[0] - 100) * scale, cy + 20 * scale],
  foot: [cx + (pose.foot[0] - 100) * scale, cy + 40 * scale]
  };
  }
  
  var s = toScreen(p);
  
  // Head
  ctx.beginPath();
  ctx.arc(s.head[0], s.head[1], 8 * scale, 0, Math.PI * 2);
  ctx.fillStyle = '#ffcc99';
  ctx.fill();
  
  // Torso
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.hip[0], s.hip[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 6 * scale;
  ctx.stroke();
  
  // Arms
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.elbow[0], s.elbow[1]);
  ctx.lineTo(s.hand[0], s.hand[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 4 * scale;
  ctx.stroke();
  
  // Legs
  ctx.beginPath();
  ctx.moveTo(s.hip[0], s.hip[1]);
  ctx.lineTo(s.knee[0], s.knee[1]);
  ctx.lineTo(s.foot[0], s.foot[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 5 * scale;
  ctx.stroke();
}
  // Draw human-like figure instead of stick figure
  var ex = POSES[id];
  var p = mixPose(ex.a, ex.b, t);
  var cx = 150, cy = 100;
  var scale = 0.8;
  
  // Helper to convert pose to screen coords
  function toScreen(pose) {
  return {
  head: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale],
  shoulder: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 20 * scale],
  elbow: [cx + (pose.hip[0] - 100) * scale, cy - (pose.hip[1] - 100) * scale - 40 * scale],
  hand: [cx + (pose.hand[0] - 100) * scale, cy - (pose.hand[1] - 100) * scale],
  hip: [cx + (pose.hip[0] - 100) * scale, cy],
  knee: [cx + (pose.hip[0] - 100) * scale, cy + 20 * scale],
  foot: [cx + (pose.foot[0] - 100) * scale, cy + 40 * scale]
  };
  }
  
  var s = toScreen(p);
  
  // Head
  ctx.beginPath();
  ctx.arc(s.head[0], s.head[1], 8 * scale, 0, Math.PI * 2);
  ctx.fillStyle = '#ffcc99';
  ctx.fill();
  
  // Torso
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.hip[0], s.hip[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 6 * scale;
  ctx.stroke();
  
  // Arms
  ctx.beginPath();
  ctx.moveTo(s.shoulder[0], s.shoulder[1]);
  ctx.lineTo(s.elbow[0], s.elbow[1]);
  ctx.lineTo(s.hand[0], s.hand[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 4 * scale;
  ctx.stroke();
  
  // Legs
  ctx.beginPath();
  ctx.moveTo(s.hip[0], s.hip[1]);
  ctx.lineTo(s.knee[0], s.knee[1]);
  ctx.lineTo(s.foot[0], s.foot[1]);
  ctx.strokeStyle = '#333';
  ctx.lineWidth = 5 * scale;
  ctx.stroke();
}
      var ex = POSES[id];
      var p = mixPose(ex.a, ex.b, t);
      var hip = p.hip;
      var sh = J(hip, p.torso, L.torso);
      var head = J(sh, p.torso, L.neck);

      var knee = J(hip, p.thigh, L.thigh);
      var ankle = J(knee, p.shin, L.shin);
      var toe = J(ankle, p.foot, L.foot);

      var knee2 = J(hip, p.thigh2 || p.thigh, L.thigh);
      var ankle2 = J(knee2, p.shin2 || p.shin, L.shin);
      var toe2 = J(ankle2, p.foot2 || p.foot, L.foot);

      var elbow, hand;
      if (p.hand) {
        hand = p.hand;
        elbow = IK(sh, hand, L.upper, L.fore, p.bend);
      } else {
        elbow = J(sh, p.arm, L.upper);
        hand = J(elbow, p.fore, L.fore);
      }

      setLine(refs.torso, hip, sh);
      setLine(refs.thigh, hip, knee);
      setLine(refs.shin, knee, ankle);
      setLine(refs.foot, ankle, toe);
      setLine(refs.thigh2, [hip[0] - 5, hip[1]], [knee2[0] - 5, knee2[1]]);
      setLine(refs.shin2, [knee2[0] - 5, knee2[1]], [ankle2[0] - 5, ankle2[1]]);
      setLine(refs.foot2, [ankle2[0] - 5, ankle2[1]], [toe2[0] - 5, toe2[1]]);
      setLine(refs.arm, sh, elbow);
      setLine(refs.fore, elbow, hand);
      refs.head.setAttribute('cx', head[0].toFixed(1));
      refs.head.setAttribute('cy', head[1].toFixed(1));

      if (p.bar === 'back') {
        refs.bar.setAttribute('opacity', '1');
        refs.bar.setAttribute('transform',
          'translate(' + sh[0].toFixed(1) + ',' + (sh[1] - 4).toFixed(1) + ') rotate(0)');
        refs.db.setAttribute('opacity', '0');
      } else if (p.bar === 'hands') {
        refs.bar.setAttribute('opacity', '1');
        refs.bar.setAttribute('transform', 'translate(' + hand[0].toFixed(1) + ',' + hand[1].toFixed(1) + ') rotate(0)');
        refs.db.setAttribute('opacity', '0');
      } else if (p.bar === 'fixed') {
        refs.bar.setAttribute('opacity', '1');
        refs.bar.setAttribute('transform', 'translate(100,32) rotate(0)');
        refs.db.setAttribute('opacity', '0');
      } else {
        refs.bar.setAttribute('opacity', '0');
      }

      if (p.db) {
        refs.db.setAttribute('opacity', '1');
        refs.db.setAttribute('transform', 'translate(' + hand[0].toFixed(1) + ',' + hand[1].toFixed(1) + ')');
      } else if (p.bar !== 'fixed') {
        refs.db.setAttribute('opacity', '0');
      }
    }

    var nodes = [];
    document.querySelectorAll('.ex-fig').forEach(function (svg, i) {
      var id = svg.dataset.anim;
      if (!POSES[id]) return;
      var q = function (s) { return svg.querySelector('.' + s); };
      var refs = {
        torso: q('ex-torso'), thigh: q('ex-thigh'), shin: q('ex-shin'), foot: q('ex-foot'),
        thigh2: q('ex-thigh2'), shin2: q('ex-shin2'), foot2: q('ex-foot2'),
        arm: q('ex-arm'), fore: q('ex-fore'), head: q('ex-head'),
        bar: q('ex-bar'), db: q('ex-dbg')
      };
      var sh = svg.querySelector('.ex-shadow');
      var shp = POSES[id].shadow;
      if (sh && shp) {
        sh.setAttribute('cx', shp[0]);
        sh.setAttribute('cy', shp[1]);
        sh.setAttribute('rx', shp[2]);
      }
      nodes.push({ refs: refs, id: id, dur: POSES[id].dur, offset: i * 340, visible: false });
    });

    if (!nodes.length) return;

    var io = null;
    if ('IntersectionObserver' in window) {
      io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          var node = nodes.find(function (n) { return n.refs.torso.closest('svg') === en.target; });
          if (node) node.visible = en.isIntersecting;
        });
      }, { rootMargin: '120px' });
    }

    nodes.forEach(function (n) {
      if (io) io.observe(n.refs.torso.closest('svg'));
      else n.visible = true;
      draw(n.refs, n.id, 0);
    });

    var t0 = performance.now();
    function frame(now) {
      nodes.forEach(function (n) {
        if (!n.visible) return;
        var phase = ((now - t0 + n.offset) % n.dur) / n.dur;
        var t = (1 - Math.cos(phase * Math.PI * 2)) / 2;
        draw(n.refs, n.id, t);
      });
      requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);

    /* ——— Proqram tabları ——— */
    var tabs = document.querySelectorAll('.program-tab');
    var panels = document.querySelectorAll('.program-panel');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var key = tab.dataset.program;
        tabs.forEach(function (x) {
          var on = x === tab;
          x.classList.toggle('active', on);
          x.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach(function (p) { p.classList.toggle('active', p.dataset.panel === key); });
        nodes.forEach(function (n) { n.visible = false; });
        var active = document.querySelector('.program-panel.active');
        if (active) {
          active.querySelectorAll('.ex-fig').forEach(function (svg) {
            var node = nodes.find(function (n) { return n.refs.torso.closest('svg') === svg; });
            if (node) node.visible = true;
          });
        }
      });
    });
  })();
  </script>
</body>
</html>
