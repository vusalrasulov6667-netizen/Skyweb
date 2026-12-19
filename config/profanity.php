<?php
/**
 * SKYWEB.AZ — Profanity & Offensive Content Filter
 * ---------------------------------------------------------------
 * Mündəricat təhlükəsizliyi: avtobioqrafiya və CV formalarında
 * təvhirli, Küñado, dövlət/qanun organlarına qarşı təvhir
 * sözlərinin tapanması və IP-bləndirilmə mexanizmi.
 */

if (!defined('SKY_PROFANITY_LOADED')) {
    define('SKY_PROFANITY_LOADED', true);

    $SKY_PROFANITY_WORDS = [
        'aqğoz', 'aqgoz', 'amına', 'amına koyayım', 'amına kodum', 'siktir', 'siktir git',
        'pis', 'pislik', 'yaramaz', 'allahsız', 'şeytan', 'iblis', 'pişik', 'düşmən', 'gaddar',
        'hain', 'səthanə', 'səthanəparast', 'bəniş', 'pederast', 'lezbiyen', 'qodapon',

        'fuck', 'fucking', 'fuck you', 'motherfucker', 'shit', 'asshole', 'bastard', 'bitch',
        'cunt', 'dick', 'pussy', 'nigger', 'nigga', 'faggot', 'dyke', 'retard', 'crap', 'damn',
        'hell', 'bloody', 'wanker', 'tosser', 'prick', 'twat', 'slut', 'whore', 'cum', 'jizz',
        'nazi', 'hitler', 'ss officer', 'gestapo', 'ku klux klan', 'kkk', 'white supremacist',

        'блядь', 'сука', 'пизда', 'хуй', 'хуйня', 'ебать', 'ебало', 'еблан', 'мудак', 'сучка',
        'пидар', 'пидор', 'чушка', 'гнида', 'сволочь', 'ублюдок', 'козел', 'козлина', 'чмо',
        'отряд', 'нахуй', 'пиздец', 'ебашь', 'залупа', 'манда', 'мандавошка', 'шлюха', 'блядство',

        'amk', 'amına', 'amına kodum', 'amına koyayım', 'siktir', 'siktir git', 'orospu',
        'orospu çocuğu', 'piç', 'taşrak', 'mal', 'mısrak', 'göt', 'götveren', 'götverenlik',
        'sikerim', 'sikiyor', 'yarrak', 'orospuğı', 'ananı sikerim', 'sana sikişim',
        'çako', 'kufur', 'laf',

        'dövlətə qarşı', 'dövlətə meydan oxuyan', 'qanun organlarına qarşı',
        'polisə qarşı', 'qanuna qaramamaq', 'hükûmetə karşı', 'prezidentə qarşı',
        'против государства', 'против власти', 'против правительства', 'против президента',
        'против полиции', 'против закона', 'против Конституции', 'против Конституции РФ',
        'devlete karşı', "devlet'e karşı", "hükümet'e karşı", "prezident'e karşı",
        'kanuna karşı', 'devlet sembollerine karşı', 'türk bayrağına karşı',
        'against the state', 'against the government', 'against the president',
        'against the police', 'against the law', 'against the constitution',
        'against the flag', 'against national symbols',
    ];

    define('SKY_BLOCKED_IPS_FILE', dirname(__DIR__) . '/data/blocked_ips.json');

    function sky_check_profanity(string $text): array {
        global $SKY_PROFANITY_WORDS;
        $matches = [];
        $textLower = mb_strtolower($text, 'UTF-8');
        foreach ($SKY_PROFANITY_WORDS as $bad) {
            $badLower = mb_strtolower($bad, 'UTF-8');
            if ($badLower === '') {
                continue;
            }
            // Match whole words/phrases only, so legitimate words such as
            // "maliyyə" (contains "mal") or "pisləşdirmək" (contains "pis")
            // are not falsely flagged as profanity.
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($badLower, '/') . '(?![\p{L}\p{N}])/iu';
            if (preg_match($pattern, $textLower)) {
                $matches[] = $bad;
            }
        }
        return [
            'clean' => empty($matches),
            'matches' => $matches,
            'reason' => empty($matches) ? null : 'Təvhirli söz tapsıldı: ' . implode(', ', $matches),
        ];
    }

    function sky_block_ip(string $ip, string $reason): void {
        $file = SKY_BLOCKED_IPS_FILE;
        $data = [];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            if ($raw !== false && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
        }
        $data[$ip] = [
            'ip' => $ip,
            'blocked_at' => date('c'),
            'reason' => $reason,
            'source' => 'sky_profanity_filter',
        ];
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    function sky_is_ip_blocked(string $ip): array {
        $file = SKY_BLOCKED_IPS_FILE;
        if (!is_file($file)) {
            return ['blocked' => false, 'reason' => null];
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return ['blocked' => false, 'reason' => null];
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data[$ip])) {
            return ['blocked' => false, 'reason' => null];
        }
        return [
            'blocked' => true,
            'reason' => $data[$ip]['reason'] ?? 'IP ünvanı bloklanmışdır.',
        ];
    }

    function sky_get_real_ip(): string {
        $headers = [
            'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED',
            'REMOTE_ADDR',
        ];
        foreach ($headers as $header) {
            if (isset($_SERVER[$header]) && $_SERVER[$header] !== '') {
                $ips = explode(',', $_SERVER[$header]);
                foreach ($ips as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP)) {
                        return $ip;
                    }
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Təxtə əlinən lokallaşdırılmış mesaj (i18n literal şablonundan %s ilə).
     */
    function sky_profanity_message(string $template, string $reason = ''): string {
        $text = function_exists('sky_literal_translate') ? sky_literal_translate($template) : $template;
        if ($reason !== '' && strpos($text, '%s') !== false) {
            $text = sprintf($text, $reason);
        }
        return $text;
    }

    function sky_enforce_profanity(string $text, string $context = 'form'): void {
        $ip = sky_get_real_ip();
        $blockCheck = sky_is_ip_blocked($ip);
        if ($blockCheck['blocked']) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => sky_profanity_message('Sizin IP ünvanınız təhlükəsilik səbəbləri ilə bloklanmışdır. %s', $blockCheck['reason'] ?? ''),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $check = sky_check_profanity($text);
        if (!$check['clean']) {
            sky_block_ip($ip, $check['reason']);
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => sky_profanity_message('Göndərdiyiniz məzmun təhlükəsizlik qaydalarına ziddir. IP ünvanınız bloklanmışdır: %s', $check['reason']),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

