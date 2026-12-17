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

if (!function_exists('sky_i18n_assign_js')) {
    function sky_i18n_assign_js(): string {
        return 'window.__SKY_I18N__ = window.__SKY_I18N_DATA__.dicts;'
             . 'window.__SKY_REVERSE__ = window.__SKY_I18N_DATA__.reverse;'
             . 'window.__SKY_LITERALS__ = window.__SKY_I18N_DATA__.literals;'
             . 'window.__SKY_AB__ = window.__SKY_I18N_DATA__.ab;';
    }
}
