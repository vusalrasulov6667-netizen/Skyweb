<?php
/**
 * SKYWEB.AZ — Multi-Language (i18n) Engine
 * Supported Languages in exact order:
 * 1. Azerbaijani (az) — Default
 * 2. Turkish (tr)
 * 3. English (en)
 * 4. Russian (ru)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Shared HTML escaping helper — one definition for all pages and APIs. */
if (!function_exists('e')) {
    function e(string $str): string {
        return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

/** Stable asset version: changes only when the file actually changes. */
if (!function_exists('sky_asset_ver')) {
    function sky_asset_ver(string $relative): string {
        $path = dirname(__DIR__) . '/' . ltrim($relative, '/');
        $mtime = @filemtime($path);
        return $mtime ? (string) $mtime : '1';
    }
}

$SUPPORTED_LANGUAGES = [
    'az' => [
        'code'      => 'az',
        'name'      => 'Azərbaycan',
        'short'     => 'AZ',
        'flag_img'  => 'https://flagcdn.com/w40/az.png',
        'flag_img2x'=> 'https://flagcdn.com/w80/az.png',
        'flag_alt'  => 'Azerbaijan',
    ],
    'ru' => [
        'code'      => 'ru',
        'name'      => 'Русский',
        'short'     => 'RU',
        'flag_img'  => 'https://flagcdn.com/w40/ru.png',
        'flag_img2x'=> 'https://flagcdn.com/w80/ru.png',
        'flag_alt'  => 'Russia',
    ],
    'en' => [
        'code'      => 'en',
        'name'      => 'English',
        'short'     => 'ENG',
        'flag_img'  => 'https://flagcdn.com/w40/gb.png',
        'flag_img2x'=> 'https://flagcdn.com/w80/gb.png',
        'flag_alt'  => 'United Kingdom',
    ],
    'tr' => [
        'code'      => 'tr',
        'name'      => 'Türkçe',
        'short'     => 'TR',
        'flag_img'  => 'https://flagcdn.com/w40/tr.png',
        'flag_img2x'=> 'https://flagcdn.com/w80/tr.png',
        'flag_alt'  => 'Turkey',
    ],
];

// Handle language selection from GET parameter. Query values can be arrays —
// normalize to a scalar string first to avoid a fatal TypeError on PHP 8.
$requested_lang = $_GET['lang'] ?? null;
if (is_string($requested_lang) && array_key_exists($requested_lang, $SUPPORTED_LANGUAGES)) {
    $_SESSION['sky_lang'] = $requested_lang;
    setcookie('sky_lang', $requested_lang, time() + (86400 * 30), '/');
}

// Determine active language
$active_lang = 'az';
$session_lang = $_SESSION['sky_lang'] ?? null;
$cookie_lang = $_COOKIE['sky_lang'] ?? null;
if (is_string($session_lang) && array_key_exists($session_lang, $SUPPORTED_LANGUAGES)) {
    $active_lang = $session_lang;
} elseif (is_string($cookie_lang) && array_key_exists($cookie_lang, $SUPPORTED_LANGUAGES)) {
    $active_lang = $cookie_lang;
}

if (!defined('CURRENT_LANG')) {
    define('CURRENT_LANG', $active_lang);
}

// Load Translations
$lang_dir = dirname(__DIR__) . '/lang';

// Always load AZ as baseline fallback
$translations_fallback = [];
if (file_exists($lang_dir . '/az.php')) {
    $translations_fallback = require $lang_dir . '/az.php';
}

$translations_current = [];
if ($active_lang !== 'az' && file_exists($lang_dir . '/' . $active_lang . '.php')) {
    $translations_current = require $lang_dir . '/' . $active_lang . '.php';
}

$GLOBAL_TRANSLATIONS = array_merge($translations_fallback, $translations_current);

/**
 * Literal translation layer — covers hardcoded strings that never received keys.
 * Loaded lazily so pages/APIs in AZ (or endpoints that never translate
 * literals) do not parse the ~260 KB dictionary on every request.
 */
$SKY_EXTRA_I18N = null;
function sky_extra_i18n(): array {
    global $SKY_EXTRA_I18N;
    if (is_array($SKY_EXTRA_I18N)) return $SKY_EXTRA_I18N;
    $file = dirname(__DIR__) . '/config/i18n-literals.php';
    $loaded = is_file($file) ? require $file : [];
    $SKY_EXTRA_I18N = is_array($loaded) ? $loaded : [];
    return $SKY_EXTRA_I18N;
}

/**
 * Translate a raw Azerbaijani literal using the extra literal dictionary.
 * Exact match first, then a match against AZ dictionary values (reverse lookup).
 */
function sky_literal_translate(string $text, ?string $lang = null): string {
    global $translations_fallback, $GLOBAL_TRANSLATIONS;
    $lang = $lang ?: CURRENT_LANG;
    if ($lang === 'az') return $text;

    $key = trim($text);
    $extra = sky_extra_i18n();
    $literals = $extra['literals'] ?? [];
    if (isset($literals[$key]) && is_array($literals[$key])) {
        return $literals[$key][$lang] ?? $literals[$key]['az'] ?? $text;
    }
    // Reverse lookup: if this literal is an AZ dictionary value, reuse its key.
    static $reverse = null;
    if ($reverse === null) {
        $reverse = [];
        foreach (($translations_fallback ?? []) as $k => $v) {
            if (is_string($v) && $v !== '' && !isset($reverse[$v])) $reverse[$v] = $k;
        }
    }
    if (isset($reverse[$key]) && isset($GLOBAL_TRANSLATIONS[$reverse[$key]])) {
        return $GLOBAL_TRANSLATIONS[$reverse[$key]];
    }
    return $text;
}

/** Build the AZ → active-language literal map used by both SSR and client-facing helpers. */
function sky_literal_map(?string $lang = null): array {
    global $translations_fallback, $GLOBAL_TRANSLATIONS;
    $lang = $lang ?: CURRENT_LANG;
    if ($lang === 'az') return [];

    static $mapCache = [];
    if (isset($mapCache[$lang])) return $mapCache[$lang];

    // Helpers may be called with an explicit language that differs from the
    // request language (saved-CV translation, CLI tests). Load that dictionary
    // instead of reusing $GLOBAL_TRANSLATIONS from the current request.
    static $dictCache = [];
    if ($lang !== CURRENT_LANG) {
        if (!array_key_exists($lang, $dictCache)) {
            $file = dirname(__DIR__) . '/lang/' . $lang . '.php';
            $dictCache[$lang] = file_exists($file) ? (require $file) : [];
        }
        $targetDict = array_merge($translations_fallback ?? [], $dictCache[$lang]);
    } else {
        $targetDict = $GLOBAL_TRANSLATIONS;
    }

    $extra = sky_extra_i18n();
    $map = [];
    foreach (($extra['literals'] ?? []) as $az => $row) {
        if (is_array($row) && isset($row[$lang]) && $row[$lang] !== $az) $map[$az] = $row[$lang];
    }
    foreach (($translations_fallback ?? []) as $key => $az) {
        // $translations_fallback is key => AZ value. Explicit literals above win
        // so ambiguous words like "Premium" are not stolen by another key.
        if (!is_string($az) || $az === '' || isset($map[$az]) || !isset($targetDict[$key])) continue;
        $to = $targetDict[$key];
        if (is_string($to) && $to !== '' && $to !== $az) $map[$az] = $to;
    }
    return $mapCache[$lang] = $map;
}

/**
 * Build a bounded, word-aware replacement regex for a literal map.
 *
 * A plain strtr()/substring match corrupts proper names and derived words:
 * "Ay" => "Month" turned "Aysel" into "Monthsel", "Qeydiyyat" => "Registration"
 * produced "Registrationdan", and "Əli" => "Ali" broke "Əliyev". Literal keys are
 * therefore matched as whole word fragments (letter boundaries only, so values
 * such as " ədəd" still match after a digit). Only keys actually present in the
 * subject are compiled, which keeps the pattern small on large pages.
 */
/** Build (once per language) the first-two-character key index for fast literal lookup. */
function sky_literal_index(?string $lang = null): array {
    global $SKY_LITERAL_INDEXES;
    $lang = $lang ?: CURRENT_LANG;
    if (isset($SKY_LITERAL_INDEXES[$lang])) return $SKY_LITERAL_INDEXES[$lang];
    $pairs = [];
    $single = [];
    foreach (sky_literal_map($lang) as $az => $to) {
        $az = (string) $az;
        if ($az === '') continue;
        if (mb_strlen($az, 'UTF-8') < 2) {
            $single[] = $az;
        } else {
            $pairs[mb_substr($az, 0, 2, 'UTF-8')][] = $az;
        }
    }
    return $SKY_LITERAL_INDEXES[$lang] = ['pairs' => $pairs, 'single' => $single];
}

/**
 * Collect map entries whose key literally occurs in $subject.
 * With a prebuilt index only keys sharing a bigram with the subject are probed.
 */
function sky_literal_used_keys(string $subject, array $map, ?array $index = null): array {
    $used = [];
    if ($index !== null) {
        if (!function_exists('mb_str_split')) {
            $chars = preg_split('//u', $subject, -1, PREG_SPLIT_NO_EMPTY);
        } else {
            $chars = mb_str_split($subject, 1, 'UTF-8');
        }
        if (is_array($chars)) {
            $n = count($chars);
            $seen = [];
            for ($i = 0; $i + 1 < $n; $i++) {
                $pair = $chars[$i] . $chars[$i + 1];
                if (isset($seen[$pair])) continue;
                $seen[$pair] = true;
                if (!isset($index['pairs'][$pair])) continue;
                foreach ($index['pairs'][$pair] as $az) {
                    if (!isset($used[$az]) && isset($map[$az]) && strpos($subject, $az) !== false) {
                        $used[$az] = $map[$az];
                    }
                }
            }
            foreach ($index['single'] as $az) {
                if (!isset($used[$az]) && isset($map[$az]) && strpos($subject, $az) !== false) {
                    $used[$az] = $map[$az];
                }
            }
            return $used;
        }
    }
    foreach ($map as $az => $to) {
        if (is_string($az) && $az !== '' && strpos($subject, $az) !== false) $used[$az] = $to;
    }
    return $used;
}

function sky_literal_replace(string $subject, array $map, ?array $index = null): string {
    if (!$map) return $subject;
    $used = sky_literal_used_keys($subject, $map, $index);
    if (!$used) return $subject;

    uksort($used, static function ($a, $b): int {
        return mb_strlen((string)$b, 'UTF-8') <=> mb_strlen((string)$a, 'UTF-8');
    });
    $parts = [];
    foreach ($used as $az => $to) {
        $parts[] = preg_quote((string)$az, '/');
    }
    $pattern = '/(?<!\p{L})(?:' . implode('|', $parts) . ')(?!\p{L})/u';
    $result = preg_replace_callback($pattern, static function (array $m) use ($used): string {
        return (string)($used[$m[0]] ?? $m[0]);
    }, $subject);

    // Never fall back to substring replacement: that is exactly the corruption
    // this helper prevents. If PCRE cannot compile, leave the text untouched.
    return $result === null ? $subject : $result;
}

/**
 * Translate all known hardcoded literals inside a rendered HTML fragment.
 * Used for stored CV documents so an old saved CV follows the active language
 * when it is opened later.
 */
function sky_translate_html_literals(string $html, ?string $lang = null): string {
    $lang = $lang ?: CURRENT_LANG;
    if ($lang === 'az') return $html;
    $map = sky_literal_map($lang);
    return $map ? sky_literal_replace($html, $map, sky_literal_index($lang)) : $html;
}

/**
 * Output-buffer translation for legacy pages that still print hardcoded AZ text.
 * Script/style blocks and comments are protected so inline logic, CSS and
 * data attributes are never altered — only visible markup is translated.
 */
function sky_translate_document_html(string $html, ?string $lang = null): string {
    $lang = $lang ?: CURRENT_LANG;
    if ($lang === 'az') return $html;
    $map = sky_literal_map($lang);
    if (!$map) return $html;

    $protected = [];
    $protectedResult = preg_replace_callback(
        '/<script\b[^>]*>[\s\S]*?<\/script>|<style\b[^>]*>[\s\S]*?<\/style>|<title\b[^>]*>[\s\S]*?<\/title>|<meta\b[^>]*>|<!--[\s\S]*?-->|<([a-zA-Z][\w:-]*)\b[^>]*\bdata-sky-no-translate\b[^>]*>[\s\S]*?<\/\1>/i',
        static function (array $m) use (&$protected): string {
            $token = '@@SKY_PROTECTED_' . count($protected) . '@@';
            $protected[$token] = $m[0];
            return $token;
        },
        $html
    );
    if ($protectedResult === null) return $html;
    $sourceHtml = $protectedResult;

    // Single pass over the document instead of one preg_match_all +
    // preg_replace per dictionary key (previously >1000 full-page regex runs).
    $used = [];
    foreach ($map as $az => $to) {
        if (is_string($az) && $az !== '' && strpos($sourceHtml, $az) !== false) $used[$az] = $to;
    }

    $html = $sourceHtml;
    $reverse = [];
    if ($used) {
        uksort($used, static function ($a, $b): int {
            return mb_strlen((string)$b, 'UTF-8') <=> mb_strlen((string)$a, 'UTF-8');
        });
        $parts = [];
        foreach ($used as $az => $to) {
            $parts[] = preg_quote((string)$az, '/');
        }
        $pattern = '/(?<!\p{L})(?:' . implode('|', $parts) . ')(?!\p{L})/u';
        $counts = [];
        $translated = preg_replace_callback($pattern, static function (array $m) use ($used, &$counts): string {
            $az = $m[0];
            $target = (string)($used[$az] ?? $az);
            if (!isset($counts[$target])) $counts[$target] = [];
            $counts[$target][$az] = ($counts[$target][$az] ?? 0) + 1;
            return $target;
        }, $sourceHtml);
        if ($translated !== null) $html = $translated;

        // Page-specific target → source map; longest/most frequent AZ source wins.
        foreach ($counts as $target => $sources) {
            arsort($sources);
            $reverse[$target] = array_key_first($sources);
        }
    }

    if ($protected) $html = strtr($html, $protected);

    // Expose the page-specific target → source map to sky-i18n.js. It is added
    // after translation, so it never becomes part of the translated text.
    if ($reverse) {
        $payload = json_encode(
            ['lang' => $lang, 'map' => $reverse],
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );
        $script = '<script>window.__SKY_SSR_REVERSE__ = ' . $payload . ';</script>';
        // Must be the LAST </body>: index.php contains a JS string literal with
        // '</body></html>' inside document.write(). Replacing the first match
        // would corrupt that string and throw a client-side SyntaxError.
        $pos = strrpos(strtolower($html), '</body>');
        if ($pos !== false) {
            $html = substr($html, 0, $pos) . $script . substr($html, $pos);
        }
    }

    return $html;
}

/**
 * Get translated text by key
 */
function __(string $key, ?string $default = null): string {
    global $GLOBAL_TRANSLATIONS;
    if (isset($GLOBAL_TRANSLATIONS[$key])) {
        return $GLOBAL_TRANSLATIONS[$key];
    }
    return $default !== null ? $default : $key;
}

/**
 * Shorthand alias for __()
 */
function t(string $key, ?string $default = null): string {
    return __($key, $default);
}

/**
 * Get active language code
 */
function current_lang(): string {
    return CURRENT_LANG;
}

/**
 * Get current language details
 */
function current_lang_info(): array {
    global $SUPPORTED_LANGUAGES;
    return $SUPPORTED_LANGUAGES[CURRENT_LANG] ?? $SUPPORTED_LANGUAGES['az'];
}

/**
 * Get all supported languages list
 */
function all_languages(): array {
    global $SUPPORTED_LANGUAGES;
    return $SUPPORTED_LANGUAGES;
}

/**
 * Generate URL with changed language parameter
 */
function lang_url(string $lang_code): string {
    $query = $_GET;
    $query['lang'] = $lang_code;
    $base_url = strtok($_SERVER["REQUEST_URI"] ?? '', '?');
    return $base_url . '?' . http_build_query($query);
}

/**
 * True only for the site homepage (index.php in the web root).
 *
 * The language switcher is intentionally available on the homepage alone.
 * Every other page still honours ?lang=, the cookie and the session — it just
 * does not expose the selector UI. Use SCRIPT_NAME (not basename()) so that
 * module index.php files are not mistaken for the homepage.
 */
function sky_is_homepage(): bool {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($script === '') {
        return false;
    }
    if (defined('SITE_URL')) {
        $base = rtrim((string)parse_url(SITE_URL, PHP_URL_PATH), '/');
        $home = $base === '' ? '/index.php' : $base . '/index.php';
        return $script === $home;
    }
    // Fallback for contexts where config/config.php is not loaded.
    return (bool)preg_match('#^(?:sky/)?index\.php$#i', ltrim($script, '/'));
}

/**
 * Render JSON Script Tag containing all language dictionaries for JS
 */
function render_i18n_script(): string {
    require_once __DIR__ . '/i18n-payload.php';

    // Content signature is derived from file metadata; no need to load all
    // dictionaries and JSON-encode 500+ KB just to render a script tag.
    $sig = sky_i18n_signature();
    $base = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';

    $fontsUrl = 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900'
              . '&family=Outfit:wght@300;400;500;600;700;800;900'
              . '&family=JetBrains+Mono:wght@400;600&display=swap';

    // Fonts load asynchronously (preload → stylesheet) instead of a blocking
    // @import chain inside sky.css. Dictionary scripts are deferred so they
    // never block first paint.
    return '<link rel="preconnect" href="https://fonts.googleapis.com">'
         . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
         . '<link rel="preload" as="style" href="' . e($fontsUrl) . '"'
         . ' onload="this.onload=null;this.rel=\'stylesheet\'">'
         . '<noscript><link rel="stylesheet" href="' . e($fontsUrl) . '"></noscript>'
         . '<script defer src="' . e($base . '/i18n-data.php?v=' . $sig) . '"></script>';
}

/**
 * Render Language Switcher HTML (Desktop Header)
 */
function render_language_switcher(string $custom_class = '', bool $force = false): string {
    // Homepage only by default — other pages can opt in explicitly (e.g. Classifieds).
    if (!$force && !sky_is_homepage()) {
        return '';
    }
    $current  = current_lang();
    $languages = all_languages();
    $curLang  = $languages[$current];

    /* ── Trigger button ─────────────────────────────────────────────── */
    $html  = '<div class="sky-lang-dropdown ' . e($custom_class) . '" id="sky-lang-selector">';
    $html .= '<button type="button" class="sky-lang-btn" id="sky-lang-btn"'
           . ' aria-haspopup="true" aria-expanded="false"'
           . ' aria-label="' . e($curLang['name']) . ' — ' . e(__('lang_switch_aria', 'Dil seçin')) . '">';

    /* Flag image — no invisible emoji text, no duplicate code rendering */
    $html .= '<span class="sky-lang-flag">'
           . '<img src="'    . e($curLang['flag_img'])   . '"'
           . ' srcset="'     . e($curLang['flag_img2x']) . ' 2x"'
           . ' alt="'        . e($curLang['flag_alt'])   . '"'
           . ' class="sky-flag-img" width="22" height="15" loading="eager">'
           . '</span>';

    /* Language code — shown exactly once */
    $html .= '<span class="sky-lang-code">' . e($curLang['short']) . '</span>';
    $html .= '<svg class="sky-lang-arrow" viewBox="0 0 24 24" width="12" height="12"'
           . ' fill="none" stroke="currentColor" stroke-width="2.5"'
           . ' stroke-linecap="round" stroke-linejoin="round">'
           . '<polyline points="6 9 12 15 18 9"></polyline></svg>';
    $html .= '</button>';

    /* ── Dropdown menu ─────────────────────────────────────────────── */
    $html .= '<div class="sky-lang-menu" id="sky-lang-menu" role="menu" aria-labelledby="sky-lang-btn">';
    foreach ($languages as $code => $lang) {
        $isActive = ($code === $current) ? 'active' : '';
        $html .= '<a href="' . e(lang_url($code)) . '"'
               . ' class="sky-lang-option ' . $isActive . '"'
               . ' role="menuitem" aria-label="' . e($lang['name']) . '"'
               . ($isActive ? ' aria-current="true"' : '') . '>';
        $html .= '<span class="sky-lang-opt-flag">'
               . '<img src="'  . e($lang['flag_img'])   . '"'
               . ' srcset="'   . e($lang['flag_img2x']) . ' 2x"'
               . ' alt="'      . e($lang['flag_alt'])   . '"'
               . ' class="sky-flag-img" width="22" height="15" loading="lazy">'
               . '</span>';
        $html .= '<span class="sky-lang-opt-name">' . e($lang['name']) . '</span>';
        $html .= '<span class="sky-lang-opt-badge">' . e($lang['short']) . '</span>';
        if ($isActive) {
            $html .= '<svg class="sky-lang-check" viewBox="0 0 24 24" width="14" height="14"'
                   . ' fill="none" stroke="var(--neon-cyan)" stroke-width="2.5"'
                   . ' stroke-linecap="round" stroke-linejoin="round">'
                   . '<polyline points="20 6 9 17 4 12"></polyline></svg>';
        }
        $html .= '</a>';
    }
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

/**
 * Render Mobile Language Selector HTML
 */
function render_mobile_language_selector(bool $force = false): string {
    // Homepage only by default — mobile bar follows the same rule as the desktop menu.
    if (!$force && !sky_is_homepage()) {
        return '';
    }
    $current   = current_lang();
    $languages = all_languages();

    $html = '<div class="sky-lang-mobile-bar" role="navigation" aria-label="' . e(__('lang_menu_aria', 'Dil seçimi')) . '">';
    foreach ($languages as $code => $lang) {
        $isActive  = ($code === $current) ? 'active' : '';
        $ariaLabel = e($lang['name']) . ($isActive ? ' — ' . e(__('lang_current_aria', 'seçilib')) : '');
        $html .= '<a href="' . e(lang_url($code)) . '"'
               . ' class="sky-lang-mobile-item ' . $isActive . '"'
               . ' aria-label="' . $ariaLabel . '"'
               . ($isActive ? ' aria-current="true"' : '') . '>';
        $html .= '<span class="sky-lang-mobile-flag">'
               . '<img src="'  . e($lang['flag_img'])   . '"'
               . ' srcset="'   . e($lang['flag_img2x']) . ' 2x"'
               . ' alt="'      . e($lang['flag_alt'])   . '"'
               . ' class="sky-flag-img" width="20" height="14" loading="lazy">'
               . '</span>';
        $html .= '<span class="sky-lang-mobile-code">' . e($lang['short']) . '</span>';
        $html .= '</a>';
    }
    $html .= '</div>';

    return $html;
}