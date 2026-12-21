<?php
/**
 * SKYWEB.AZ — Shared i18n payload builder.
 *
 * Single source of truth for the client-side dictionaries. Both the inline
 * markup helper (config/lang.php) and i18n-data.php build the payload here so
 * the browser always receives the CURRENT lang/*.php strings. No generated
 * cache file can go stale on deployment.
 */

if (!function_exists('sky_i18n_payload')) {
    function sky_i18n_payload(): array {
        $root = dirname(__DIR__);
        $lang_dir = $root . '/lang';
        $all = [];
        foreach (['az', 'en', 'ru', 'tr'] as $code) {
            $file = $lang_dir . '/' . $code . '.php';
            if (is_file($file)) {
                $loaded = require $file;
                if (is_array($loaded)) {
                    $all[$code] = $loaded;
                }
            }
        }

        // Reverse map: AZ dictionary value -> key. Lets the client translate
        // legacy hardcoded literals that exactly match an existing string.
        $reverse = [];
        foreach (($all['az'] ?? []) as $k => $v) {
            if (is_string($v) && $v !== '' && !isset($reverse[$v])) {
                $reverse[$v] = $k;
            }
        }

        $extra_file = $root . '/config/i18n-literals.php';
        $extra = is_file($extra_file) ? require $extra_file : [];
        if (!is_array($extra)) {
            $extra = [];
        }

        return [
            'dicts'    => $all,
            'reverse'  => $reverse,
            'literals' => $extra['literals'] ?? [],
            'ab'       => $extra['autobio'] ?? [],
        ];
    }
}

if (!function_exists('sky_i18n_signature')) {
    /**
     * Cheap version signature based on source file metadata. Changes whenever
     * any language dictionary or literal file is deployed.
     */
    function sky_i18n_signature(): string {
        $root = dirname(__DIR__);
        $parts = [];
        foreach ([
            'lang/az.php', 'lang/en.php', 'lang/ru.php', 'lang/tr.php',
            'config/i18n-literals.php',
            'elanlar/i18n-literals-ui.php', 'elanlar/i18n-literals-catalog.php',
            'elanlar/i18n-literals-forms.php', 'elanlar/i18n-literals-extra.php',
        ] as $rel) {
            $p = $root . '/' . $rel;
            $parts[] = $rel . ':' . (@filemtime($p) ?: 0) . ':' . (@filesize($p) ?: 0);
        }
        return md5(implode('|', $parts));
    }
}

if (!function_exists('sky_i18n_payload_json')) {
    /**
     * Cached JSON payload. The dictionaries + literals are parsed and encoded
     * once per deployment/version and then served from a disk cache instead of
     * rebuilding a 550+ KB payload on every request.
     */
    function sky_i18n_payload_json(): string {
        $sig = sky_i18n_signature();
        $cacheDir = __DIR__ . '/cache';
        $cacheFile = $cacheDir . '/i18n-payload-' . $sig . '.json';
        $cached = @file_get_contents($cacheFile);
        if (is_string($cached) && $cached !== '') return $cached;
        if (!function_exists('sky_i18n_payload')) return '{"dicts":{},"reverse":{},"literals":{},"ab":{}}';

        $json = json_encode(
            sky_i18n_payload(),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );
        if ($json === false) return '{"dicts":{},"reverse":{},"literals":{},"ab":{}}';

        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
        $tmp = $cacheFile . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
            @rename($tmp, $cacheFile);
            // Remove payloads from older versions to keep disk usage bounded.
            foreach ((array) @glob($cacheDir . '/i18n-payload-*.json') as $old) {
                if ($old !== $cacheFile) @unlink($old);
            }
        }
        return $json;
    }
}

if (!function_exists('sky_i18n_assign_js')) {
    function sky_i18n_assign_js(): string {
        return 'window.__SKY_I18N__ = window.__SKY_I18N_DATA__.dicts;'
             . 'window.__SKY_REVERSE__ = window.__SKY_I18N_DATA__.reverse;'
             . 'window.__SKY_LITERALS__ = window.__SKY_I18N_DATA__.literals;'
             . 'window.__SKY_AB__ = window.__SKY_I18N_DATA__.ab;';
    }
}
