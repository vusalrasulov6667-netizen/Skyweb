<?php
/**
 * SkyWeb Classifieds — localization helpers.
 *
 * Reuses the main SkyWeb language engine (config/lang.php + literal dictionary
 * merged from elanlar/i18n-literals-*.php) and adds a markup-aware translator
 * so every hardcoded AZ string on Classifieds pages follows the active language.
 */
declare(strict_types=1);

/**
 * Translate a literal (supports {placeholder} params).
 */
function el_t(string $text, array $params = []): string
{
    $lang = defined('CURRENT_LANG') ? CURRENT_LANG : 'az';
    $out = $text;
    if ($lang !== 'az') {
        $map = sky_literal_map($lang);
        if (isset($map[$text])) {
            $out = (string) $map[$text];
        } else {
            $out = sky_literal_translate($text, $lang);
            if ($out === $text && $map) {
                $out = sky_literal_replace($text, $map, function_exists('sky_literal_index') ? sky_literal_index($lang) : null);
            }
        }
    }
    if ($params) {
        $pairs = [];
        foreach ($params as $k => $v) {
            $pairs['{' . $k . '}'] = (string) $v;
        }
        $out = strtr($out, $pairs);
    }
    return $out;
}

/**
 * Translate a plain text fragment (already entity-decoded) and return escaped
 * HTML-safe text. Returns the original string untouched when nothing changed.
 */
function el_translate_plain(string $plain, array $map, ?array $index = null): string
{
    if ($plain === '' || !$map) {
        return $plain;
    }
    $translated = null;
    if (isset($map[$plain])) {
        $translated = (string) $map[$plain];
    } else {
        $try = sky_literal_replace($plain, $map, $index);
        if ($try !== $plain) {
            $translated = $try;
        }
    }
    if ($translated === null || $translated === $plain) {
        return $plain;
    }
    return htmlspecialchars($translated, ENT_NOQUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Translate rendered Classifieds HTML in the active language.
 *
 * - Text nodes are translated when their (trimmed) text matches a literal or
 *   contains known literal fragments.
 * - placeholder / title / aria-label / alt attributes are translated.
 * - Form `value` attributes are NEVER touched (user data).
 * - <head>, <script>, <style>, <noscript>, <textarea>, <title> and any
 *   subtree marked with data-sky-no-translate are skipped entirely (UGC safe).
 */
function el_translate_html(string $html): string
{
    $lang = defined('CURRENT_LANG') ? CURRENT_LANG : 'az';
    if ($lang === 'az' || $html === '') {
        return $html;
    }
    $map = sky_literal_map($lang);
    if (!$map) {
        return $html;
    }
    $index = function_exists('sky_literal_index') ? sky_literal_index($lang) : null;

    $parts = preg_split(
        '/(<!--[\s\S]*?-->|<script\b[^>]*>[\s\S]*?<\/script>|<style\b[^>]*>[\s\S]*?<\/style>|<\/?[a-zA-Z][^>]*>)/i',
        $html,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );
    if ($parts === false) {
        return $html;
    }

    $voidTags = [
        'area' => 1, 'base' => 1, 'br' => 1, 'col' => 1, 'embed' => 1, 'hr' => 1,
        'img' => 1, 'input' => 1, 'link' => 1, 'meta' => 1, 'param' => 1,
        'source' => 1, 'track' => 1, 'wbr' => 1,
    ];
    $rawSkipTags = ['script' => 1, 'style' => 1, 'noscript' => 1, 'title' => 1, 'svg' => 1, 'head' => 1];
    // Tags whose attributes (e.g. placeholder) should still translate while
    // their inner text is user-entered content and must stay untouched.
    $contentSkipTags = ['textarea' => 1];
    $attrList = ['placeholder', 'title', 'aria-label', 'alt', 'data-confirm'];
    $out = '';
    $stack = []; // each: ['tag' => string, 'skip' => bool]
    $skipDepth = 0;

    $count = count($parts);
    for ($i = 0; $i < $count; $i++) {
        $token = $parts[$i];
        if ($token === '') {
            continue;
        }
        if ($token[0] !== '<') {
            if ($skipDepth > 0) {
                $out .= $token;
                continue;
            }
            if (trim($token) === '') {
                $out .= $token;
                continue;
            }
            if (!preg_match('/^(\s*)([\s\S]*?)(\s*)$/u', $token, $m)) {
                $out .= $token;
                continue;
            }
            $plain = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $translated = el_translate_plain($plain, $map, $index);
            $out .= $translated === $plain ? $token : ($m[1] . $translated . $m[3]);
            continue;
        }

        // Comment / doctype / CDATA unchanged.
        if (str_starts_with($token, '<!--') || str_starts_with($token, '<!')) {
            $out .= $token;
            continue;
        }

        $isClose = (bool) preg_match('#^</\s*([a-zA-Z][\w:-]*)#', $token, $cm);
        if ($isClose) {
            $tag = strtolower($cm[1]);
            // Pop the matching tag (and any deeper unclosed nodes defensively).
            for ($j = count($stack) - 1; $j >= 0; $j--) {
                if ($stack[$j]['tag'] === $tag) {
                    while (count($stack) > $j) {
                        $node = array_pop($stack);
                        if ($node['skip']) {
                            $skipDepth = max(0, $skipDepth - 1);
                        }
                    }
                    break;
                }
            }
            $out .= $token;
            continue;
        }

        if (!preg_match('#^<\s*([a-zA-Z][\w:-]*)#', $token, $om)) {
            $out .= $token;
            continue;
        }
        $tag = strtolower($om[1]);
        $isSelfClosing = (bool) preg_match('#/\s*>$#', $token) || isset($voidTags[$tag]);
        $hasNoTranslate = (bool) preg_match('/\bdata-sky-no-translate\b/i', $token);
        $skipThis = $skipDepth > 0 || isset($rawSkipTags[$tag]) || $hasNoTranslate;
        $skipContent = $skipThis || isset($contentSkipTags[$tag]);
        $attrSkip = [];
        if (preg_match('/\bdata-sky-notr-attrs\s*=\s*(["\'])(.*?)\1/i', $token, $am)) {
            foreach (preg_split('/[\s,]+/', strtolower($am[2])) ?: [] as $a) {
                if ($a !== '') {
                    $attrSkip[$a] = true;
                }
            }
        }

        if (!$skipThis) {
            $translatedTag = preg_replace_callback(
                '/(\b(?:' . implode('|', array_map(static fn($a) => preg_quote($a, '/'), $attrList)) . ')\s*=\s*)(["\'])(.*?)\2/is',
                static function (array $am) use ($map, $attrSkip, $index): string {
                    $name = strtolower(trim($am[1], " \t\r\n="));
                    if (isset($attrSkip[$name])) {
                        return $am[0];
                    }
                    $val = html_entity_decode($am[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $translated = null;
                    if (isset($map[$val])) {
                        $translated = (string) $map[$val];
                    } else {
                        $try = sky_literal_replace($val, $map, $index);
                        if ($try !== $val) {
                            $translated = $try;
                        }
                    }
                    if ($translated === null || $translated === $val) {
                        return $am[0];
                    }
                    return $am[1] . $am[2] . htmlspecialchars($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8') . $am[2];
                },
                $token
            );
            if (is_string($translatedTag)) {
                $token = $translatedTag;
            }
        }
        $out .= $token;

        if (!$isSelfClosing) {
            $stack[] = ['tag' => $tag, 'skip' => $skipContent];
            if ($skipContent) {
                $skipDepth++;
            }
        }
    }
    return $out;
}

/**
 * Start the page output buffer (called once from el_header).
 */
function el_output_start(): void
{
    static $started = false;
    if ($started) {
        return;
    }
    $started = true;
    ob_start('el_translate_html');
}

/**
 * Flush the page output buffer (called from el_footer).
 */
function el_output_end(): void
{
    if (ob_get_level() > 0) {
        ob_end_flush();
    }
}
