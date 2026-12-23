<?php
/**
 * SKYWEB.AZ — IMAP poçt qutusu (info@skyweb.az) üçün yüngül müştəri
 * ---------------------------------------------------------------
 * Serverdə PHP `imap` genişlənməsi olmaya bilər — bu fayl sırf PHP
 * socket + OpenSSL (TLS) ilə IMAP4rev1 əməliyyatlarını yerinə yetirir:
 *   • qovluqlar (INBOX, INBOX.Archive, INBOX.Sent, INBOX.Trash ...)
 *   • məktub siyahısı (UID, FLAGS, From/To/Subject/Date)
 *   • məktub mətni (MIME: multipart, base64, quoted-printable, charset)
 *   • oxundu / oxunmadı işarəsi
 *   • qovluğa köçürmə (Arxiv / Zibil), həmişəlik silmə
 *   • APPEND (Göndərilənlərə surət)
 * Göndərmə config/mail.php (SMTP) vasitəsilə olunur.
 */

require_once __DIR__ . '/mail.php';

if (!function_exists('sky_imap_config')) {
    function sky_imap_config(): array
    {
        $host = defined('SKY_SECRET_IMAP_HOST') && trim((string) SKY_SECRET_IMAP_HOST) !== ''
            ? trim((string) SKY_SECRET_IMAP_HOST)
            : (defined('SKY_SECRET_SMTP_HOST') ? trim((string) SKY_SECRET_SMTP_HOST) : '');
        $port = defined('SKY_SECRET_IMAP_PORT') ? (int) SKY_SECRET_IMAP_PORT : 993;
        if ($port <= 0 || $port > 65535) {
            $port = 993;
        }
        $user = defined('SKY_SECRET_IMAP_USER') && trim((string) SKY_SECRET_IMAP_USER) !== ''
            ? trim((string) SKY_SECRET_IMAP_USER)
            : (defined('SKY_SECRET_SMTP_USER') ? trim((string) SKY_SECRET_SMTP_USER) : '');
        $pass = defined('SKY_SECRET_IMAP_PASS') && (string) SKY_SECRET_IMAP_PASS !== ''
            ? (string) SKY_SECRET_IMAP_PASS
            : (defined('SKY_SECRET_SMTP_PASS') ? (string) SKY_SECRET_SMTP_PASS : '');

        $timeout = 6;
        if (defined('SKY_SECRET_IMAP_TIMEOUT')) {
            $t = (int) SKY_SECRET_IMAP_TIMEOUT;
            if ($t >= 2 && $t <= 30) {
                $timeout = $t;
            }
        }
        $listTtl = 45;
        if (defined('SKY_SECRET_IMAP_CACHE_TTL')) {
            $t = (int) SKY_SECRET_IMAP_CACHE_TTL;
            if ($t >= 5 && $t <= 600) {
                $listTtl = $t;
            }
        }
        $msgTtl = 300;
        if (defined('SKY_SECRET_IMAP_MESSAGE_TTL')) {
            $t = (int) SKY_SECRET_IMAP_MESSAGE_TTL;
            if ($t >= 10 && $t <= 3600) {
                $msgTtl = $t;
            }
        }

        return [
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
            'enabled' => ($host !== '' && $user !== '' && $pass !== ''),
            'timeout' => $timeout,
            'cache_ttl' => $listTtl,
            'message_ttl' => $msgTtl,
            'folders' => [
                'inbox'   => 'INBOX',
                'archive' => 'INBOX.Archive',
                'sent'    => 'INBOX.Sent',
                'trash'   => 'INBOX.Trash',
                'drafts'  => 'INBOX.Drafts',
                'junk'    => 'INBOX.Junk',
            ],
        ];
    }
}

if (!function_exists('sky_imap_quote')) {
    function sky_imap_quote(string $value): string
    {
        return '"' . addcslashes($value, "\\\"") . '"';
    }
}

if (!function_exists('sky_imap_read_until')) {
    function sky_imap_read_until($fp, string $tag): string
    {
        $out = '';
        while (!feof($fp)) {
            $line = fgets($fp, 1048576);
            if ($line === false) {
                break;
            }
            $out .= $line;
            // Literal: {N}\r\n followed by N raw bytes, then response continues.
            if (preg_match('/\{(\d+)\}\r?\n$/', $line, $m)) {
                $need = (int) $m[1];
                $data = '';
                while (strlen($data) < $need) {
                    $chunk = fread($fp, min(16384, $need - strlen($data)));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $data .= $chunk;
                }
                $out .= $data;
                continue;
            }
            if (strpos($line, $tag . ' ') === 0) {
                break;
            }
        }
        return $out;
    }
}

if (!function_exists('sky_imap_cmd')) {
    function sky_imap_cmd(array &$st, string $cmd, ?string &$error = null): array
    {
        $tag = 'a' . (++$st['tag']);
        if (@fwrite($st['fp'], $tag . ' ' . $cmd . "\r\n") === false) {
            $error = 'IMAP yazma xətası';
            return ['ok' => false, 'resp' => ''];
        }
        $resp = sky_imap_read_until($st['fp'], $tag);
        if ($resp === '') {
            $error = 'IMAP bağlantısı kəsildi';
            return ['ok' => false, 'resp' => ''];
        }
        $ok = (bool) preg_match('/^' . preg_quote($tag, '/') . ' OK\b/im', $resp);
        if (!$ok) {
            if (preg_match('/^' . preg_quote($tag, '/') . ' (NO|BAD) (.+)$/im', $resp, $m)) {
                $error = trim($m[1] . ' ' . $m[2]);
            } elseif ($error === null) {
                $error = 'IMAP xətası';
            }
        }
        return ['ok' => $ok, 'resp' => $resp, 'tag' => $tag];
    }
}

if (!function_exists('sky_imap_open')) {
    function sky_imap_open(?string &$error = null): ?array
    {
        $cfg = sky_imap_config();
        if (!$cfg['enabled']) {
            $error = 'IMAP konfiqurasiya olunmayıb (config/secrets.php).';
            return null;
        }
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ]);
        $timeout = max(2, (int) ($cfg['timeout'] ?? 6));
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client('ssl://' . $cfg['host'] . ':' . $cfg['port'], $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            $error = 'IMAP qoşulma alınmadı: ' . $errstr . ($errno ? ' (' . $errno . ')' : '');
            return null;
        }
        stream_set_timeout($fp, $timeout);

        // IMAP greeting is a single untagged line (e.g. "* OK [CAPABILITY ...]").
        // Read only the first complete line; waiting for a second line used to
        // stall every connection until the socket read timeout expired.
        $greet = '';
        $line = fgets($fp, 4096);
        if ($line !== false) {
            $greet = $line;
        }
        if (!preg_match('/^\*\s+(OK|PREAUTH)\b/i', $greet)) {
            @fclose($fp);
            $error = 'IMAP server cavabı: ' . trim($greet !== '' ? $greet : 'bağlantı cavabsız qaldı');
            return null;
        }

        $st = ['fp' => $fp, 'tag' => 0, 'caps' => [], 'selected' => null, 'selected_info' => null];
        $res = sky_imap_cmd($st, 'LOGIN ' . sky_imap_quote($cfg['user']) . ' ' . sky_imap_quote($cfg['pass']), $error);
        if (!$res['ok']) {
            @fclose($fp);
            $error = 'IMAP giriş alınmadı: ' . (string) $error;
            return null;
        }

        $capRes = sky_imap_cmd($st, 'CAPABILITY');
        if ($capRes['ok'] && preg_match('/\* CAPABILITY ([^\r\n]+)/i', $capRes['resp'], $m)) {
            $st['caps'] = array_map('strtoupper', preg_split('/\s+/', trim($m[1])));
        }
        return $st;
    }
}

if (!function_exists('sky_imap_close')) {
    function sky_imap_close(?array $st): void
    {
        if (is_array($st) && isset($st['fp']) && is_resource($st['fp'])) {
            try {
                @fwrite($st['fp'], 'z LOGOUT' . "\r\n");
            } catch (Throwable $e) {
                // ignore
            }
            @fclose($st['fp']);
        }
    }
}

if (!function_exists('sky_imap_cache_dir')) {
    /**
     * Writable, web-inaccessible cache directory for mailbox lists/messages.
     * The directory is gitignored (/cache/); nothing here holds credentials.
     */
    function sky_imap_cache_dir(): string
    {
        static $dir = null;
        if ($dir !== null) {
            return $dir;
        }
        $root = dirname(__DIR__) . '/cache';
        $dir  = $root . '/mailbox';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir($root)) {
            @mkdir($root, 0775, true);
        }
        $ht = $root . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
        }
        return $dir;
    }
}

if (!function_exists('sky_imap_cache_read')) {
    function sky_imap_cache_read(string $name, int $ttl = 0, bool $allowStale = false): ?array
    {
        $file = sky_imap_cache_dir() . '/' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $name) . '.json';
        if (!is_file($file)) {
            return null;
        }
        if ($ttl > 0) {
            $mtime = @filemtime($file);
            if ($mtime === false || (time() - $mtime) > $ttl) {
                if (!$allowStale) {
                    return null;
                }
            }
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('sky_imap_cache_write')) {
    function sky_imap_cache_write(string $name, array $data): bool
    {
        $dir  = sky_imap_cache_dir();
        $file = $dir . '/' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $name) . '.json';
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return false;
        }
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            return false;
        }
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }
        // Occasional cleanup of old cache files (max 200 files, older than 1 day).
        if (random_int(1, 50) === 1) {
            $files = @glob($dir . '/*.json') ?: [];
            if (count($files) > 200) {
                $cutoff = time() - 86400;
                foreach ($files as $f) {
                    $m = @filemtime($f);
                    if ($m !== false && $m < $cutoff) {
                        @unlink($f);
                    }
                }
            }
        }
        return true;
    }
}

if (!function_exists('sky_imap_cache_delete')) {
    function sky_imap_cache_delete(string $name): void
    {
        $file = sky_imap_cache_dir() . '/' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $name) . '.json';
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

if (!function_exists('sky_imap_cache_scope')) {
    /** Cache namespace tied to the configured IMAP account (never stores the password). */
    function sky_imap_cache_scope(): string
    {
        $cfg = sky_imap_config();
        return substr(hash('sha256', $cfg['host'] . '|' . $cfg['port'] . '|' . $cfg['user']), 0, 12);
    }
}

if (!function_exists('sky_imap_list_cache_name')) {
    function sky_imap_list_cache_name(string $folderKey, int $page, int $perPage): string
    {
        return 'list_' . preg_replace('/[^a-z0-9_]/i', '', $folderKey) . '_' . sky_imap_cache_scope() . '_p' . max(1, $page) . '_' . max(1, $perPage);
    }
}

if (!function_exists('sky_imap_message_cache_name')) {
    function sky_imap_message_cache_name(string $folderKey, int $uid): string
    {
        return 'msg_' . preg_replace('/[^a-z0-9_]/i', '', $folderKey) . '_' . sky_imap_cache_scope() . '_' . max(0, $uid);
    }
}

if (!function_exists('sky_imap_clear_list_cache')) {
    function sky_imap_clear_list_cache(?string $folderKey = null): void
    {
        $dir = sky_imap_cache_dir();
        $prefix = $folderKey === null || $folderKey === ''
            ? 'list_'
            : 'list_' . preg_replace('/[^a-z0-9_]/i', '', $folderKey) . '_';
        $files = @glob($dir . '/' . $prefix . '*.json') ?: [];
        foreach ($files as $f) {
            @unlink($f);
        }
    }
}

if (!function_exists('sky_imap_update_list_cache_seen')) {
    /** Updates cached list items' read state in place (keeps back-navigation instant). */
    function sky_imap_update_list_cache_seen(string $folderKey, int $uid, bool $seen = true): void
    {
        $dir = sky_imap_cache_dir();
        $prefix = 'list_' . preg_replace('/[^a-z0-9_]/i', '', $folderKey) . '_' . sky_imap_cache_scope() . '_';
        foreach (@glob($dir . '/' . $prefix . '*.json') ?: [] as $file) {
            $raw = @file_get_contents($file);
            $data = $raw !== false ? json_decode($raw, true) : null;
            if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
                continue;
            }
            $changed = false;
            foreach ($data['items'] as $k => $item) {
                if ((int) ($item['uid'] ?? 0) !== $uid) {
                    continue;
                }
                $flags = is_array($item['flags'] ?? null) ? $item['flags'] : [];
                if ($seen) {
                    if (!in_array('\\Seen', $flags, true)) {
                        $flags[] = '\\Seen';
                    }
                } else {
                    $flags = array_values(array_filter($flags, static function ($f) {
                        return strcasecmp((string) $f, '\\Seen') !== 0;
                    }));
                }
                $data['items'][$k]['flags'] = $flags;
                $data['items'][$k]['seen'] = $seen;
                $changed = true;
            }
            if ($changed) {
                sky_imap_cache_write(basename($file, '.json'), $data);
            }
        }
    }
}

if (!function_exists('sky_imap_clear_message_cache')) {
    function sky_imap_clear_message_cache(string $folderKey, ?int $uid = null): void
    {
        $dir = sky_imap_cache_dir();
        $f = preg_replace('/[^a-z0-9_]/i', '', $folderKey);
        $prefix = 'msg_' . $f . '_' . sky_imap_cache_scope() . '_';
        if ($uid !== null) {
            @unlink($dir . '/' . $prefix . max(0, $uid) . '.json');
            return;
        }
        foreach (@glob($dir . '/' . $prefix . '*.json') ?: [] as $file) {
            @unlink($file);
        }
    }
}

if (!function_exists('sky_imap_unseen_cache_get')) {
    function sky_imap_unseen_cache_get(): ?int
    {
        $data = sky_imap_cache_read('unseen_' . sky_imap_cache_scope(), 0, true);
        if (is_array($data) && isset($data['n'])) {
            return max(0, (int) $data['n']);
        }
        return null;
    }
}

if (!function_exists('sky_imap_unseen_cache_set')) {
    function sky_imap_unseen_cache_set(int $count): void
    {
        $count = max(0, $count);
        sky_imap_cache_write('unseen_' . sky_imap_cache_scope(), ['n' => $count, 't' => time()]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['sky_admin_mail_unseen'] = ['t' => time(), 'n' => $count];
        }
    }
}

if (!function_exists('sky_imap_unseen_cache_invalidate')) {
    function sky_imap_unseen_cache_invalidate(): void
    {
        sky_imap_cache_delete('unseen_' . sky_imap_cache_scope());
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['sky_admin_mail_unseen']);
        }
    }
}

if (!function_exists('sky_imap_unseen_cached')) {
    /**
     * Cached unseen count for INBOX.
     * With $allowNetwork=false this never touches the network (used by
     * non-mailbox admin pages so an unavailable IMAP server cannot freeze them).
     */
    function sky_imap_unseen_cached(bool $allowNetwork = false, bool $force = false, ?string &$error = null): ?int
    {
        $cfg = sky_imap_config();
        if (!$cfg['enabled']) {
            return null;
        }
        $file = sky_imap_cache_dir() . '/unseen_' . sky_imap_cache_scope() . '.json';
        $fresh = false;
        $cached = sky_imap_unseen_cache_get();
        if ($cached !== null && is_file($file)) {
            $m = @filemtime($file);
            $fresh = $m !== false && (time() - $m) <= (int) $cfg['cache_ttl'];
        }
        if (!$force && $fresh) {
            return $cached;
        }
        if (!$allowNetwork) {
            return $cached;
        }
        $st = sky_imap_open($error);
        if (!$st) {
            return $cached;
        }
        try {
            $n = sky_imap_unseen($st, $cfg['folders']['inbox']);
            if ($n !== null) {
                sky_imap_unseen_cache_set($n);
                return $n;
            }
            return $cached;
        } finally {
            sky_imap_close($st);
        }
    }
}

if (!function_exists('sky_imap_select')) {
    function sky_imap_select(array &$st, string $folder, ?array &$info = null, ?string &$error = null): bool
    {
        if (($st['selected'] ?? null) === $folder && is_array($st['selected_info'] ?? null)) {
            $info = $st['selected_info'];
            return true;
        }
        $res = sky_imap_cmd($st, 'SELECT ' . sky_imap_quote($folder), $error);
        if (!$res['ok']) {
            $st['selected'] = null;
            $st['selected_info'] = null;
            return false;
        }
        $info = ['exists' => 0, 'unseen' => null, 'uidvalidity' => 0];
        if (preg_match('/\*\s+(\d+)\s+EXISTS/i', $res['resp'], $m)) {
            $info['exists'] = (int) $m[1];
        }
        if (preg_match('/\*\s+OK\s+\[UNSEEN\s+(\d+)\]/i', $res['resp'], $m)) {
            $info['unseen'] = (int) $m[1];
        }
        if (preg_match('/\*\s+OK\s+\[UIDVALIDITY\s+(\d+)\]/i', $res['resp'], $m)) {
            $info['uidvalidity'] = (int) $m[1];
        }
        $st['selected'] = $folder;
        $st['selected_info'] = $info;
        return true;
    }
}

if (!function_exists('sky_imap_unseen')) {
    function sky_imap_unseen(array &$st, string $folder): ?int
    {
        $res = sky_imap_cmd($st, 'STATUS ' . sky_imap_quote($folder) . ' (UNSEEN)');
        if ($res['ok'] && preg_match('/UNSEEN\s+(\d+)/i', $res['resp'], $m)) {
            return (int) $m[1];
        }
        return null;
    }
}

if (!function_exists('sky_imap_uids')) {
    function sky_imap_uids(array &$st, string $folder, ?string &$error = null): array
    {
        if (!sky_imap_select($st, $folder, $info, $error)) {
            return [];
        }
        $res = sky_imap_cmd($st, 'UID SEARCH ALL', $error);
        if (!$res['ok']) {
            return [];
        }
        $uids = [];
        if (preg_match('/\*\s+SEARCH\b([^\r\n]*)/i', $res['resp'], $m)) {
            foreach (preg_split('/\s+/', trim($m[1])) as $tok) {
                if ($tok !== '' && ctype_digit($tok)) {
                    $uids[] = (int) $tok;
                }
            }
        }
        sort($uids, SORT_NUMERIC);
        return $uids;
    }
}

if (!function_exists('sky_imap_extract_literal')) {
    function sky_imap_extract_literal(string $resp, string $marker): ?string
    {
        $pos = strpos($resp, $marker);
        if ($pos === false) {
            return null;
        }
        $sub = substr($resp, $pos);
        if (!preg_match('/\{(\d+)\}\r?\n/', $sub, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $len = (int) $m[1][0];
        $start = $m[0][1] + strlen($m[0][0]);
        if ($len <= 0) {
            return '';
        }
        return substr($sub, $start, $len);
    }
}

if (!function_exists('sky_imap_parse_headers')) {
    function sky_imap_parse_headers(string $raw): array
    {
        $raw = str_replace("\r\n", "\n", $raw);
        $headers = [];
        $last = null;
        foreach (explode("\n", $raw) as $line) {
            if ($line === '') {
                continue;
            }
            if (($line[0] === ' ' || $line[0] === "\t") && $last !== null) {
                $headers[$last] .= ' ' . trim($line);
                continue;
            }
            $p = strpos($line, ':');
            if ($p === false) {
                continue;
            }
            $name = strtolower(trim(substr($line, 0, $p)));
            $headers[$name] = trim(substr($line, $p + 1));
            $last = $name;
        }
        return $headers;
    }
}

if (!function_exists('sky_imap_parse_params')) {
    function sky_imap_parse_params(string $value): array
    {
        $params = [];
        $parts = explode(';', $value);
        array_shift($parts);
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            $eq = strpos($p, '=');
            if ($eq === false) {
                continue;
            }
            $k = strtolower(trim(substr($p, 0, $eq)));
            $v = trim(substr($p, $eq + 1));
            if (strlen($v) >= 2 && $v[0] === '"' && substr($v, -1) === '"') {
                $v = substr($v, 1, -1);
            }
            $params[$k] = $v;
        }
        return $params;
    }
}

if (!function_exists('sky_imap_decode_header')) {
    function sky_imap_decode_header(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (function_exists('iconv_mime_decode')) {
            $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if ($decoded !== false) {
                return $decoded;
            }
        }
        if (function_exists('mb_decode_mimeheader')) {
            return mb_decode_mimeheader($value);
        }
        return $value;
    }
}

if (!function_exists('sky_imap_parse_address')) {
    function sky_imap_parse_address(string $value): array
    {
        $value = trim($value);
        $name = '';
        $email = '';
        if (preg_match('/^(.*)<([^>]+)>/s', $value, $m)) {
            $name = trim($m[1], " \t\"'");
            $email = trim($m[2]);
        } else {
            $email = $value;
        }
        return [sky_imap_decode_header($name), trim($email)];
    }
}

if (!function_exists('sky_imap_to_utf8')) {
    function sky_imap_to_utf8(string $text, string $charset): string
    {
        $charset = strtoupper(trim($charset));
        if ($charset === '' || $charset === 'UTF-8' || $charset === 'UTF8' || $charset === 'US-ASCII' || $charset === 'ASCII') {
            return $text;
        }
        try {
            if (function_exists('mb_convert_encoding')) {
                $converted = @mb_convert_encoding($text, 'UTF-8', $charset);
                if (is_string($converted)) {
                    return $converted;
                }
            }
            if (function_exists('iconv')) {
                $converted = @iconv($charset, 'UTF-8//IGNORE', $text);
                if ($converted !== false) {
                    return $converted;
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        return $text;
    }
}

if (!function_exists('sky_imap_html_to_text')) {
    function sky_imap_html_to_text(string $html): string
    {
        $s = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', '', $html);
        $s = preg_replace('#<br\s*/?>#i', "\n", (string) $s);
        $s = preg_replace('#</(p|div|li|tr|h[1-6]|blockquote)>#i', "\n", (string) $s);
        $s = strip_tags((string) $s);
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $s;
    }
}

if (!function_exists('sky_imap_clean_text')) {
    function sky_imap_clean_text(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim((string) $text);
    }
}

if (!function_exists('sky_imap_split_message')) {
    function sky_imap_split_message(string $raw): array
    {
        $raw = str_replace("\r\n", "\n", $raw);
        $pos = strpos($raw, "\n\n");
        if ($pos === false) {
            return [[], trim($raw)];
        }
        return [sky_imap_parse_headers(substr($raw, 0, $pos)), substr($raw, $pos + 2)];
    }
}

if (!function_exists('sky_imap_parse_mime')) {
    function sky_imap_parse_mime(string $raw): array
    {
        [$headers, $body] = sky_imap_split_message($raw);
        $ctRaw = (string) ($headers['content-type'] ?? 'text/plain; charset=UTF-8');
        $type = strtolower(trim(explode(';', $ctRaw)[0]));
        $params = sky_imap_parse_params($ctRaw);
        $encoding = strtolower(trim((string) ($headers['content-transfer-encoding'] ?? '')));
        $charset = (string) ($params['charset'] ?? 'UTF-8');

        if (strpos($type, 'multipart/') === 0 && !empty($params['boundary'])) {
            $parts = explode('--' . $params['boundary'], $body);
            $plain = null;
            $html = null;
            $other = null;
            foreach ($parts as $i => $part) {
                if ($i === 0) {
                    continue;
                }
                if (strpos($part, '--') === 0) {
                    break;
                }
                $part = ltrim($part, "\n");
                $sub = sky_imap_parse_mime($part);
                $subType = strtolower((string) ($sub['content_type'] ?? ''));
                $subText = trim((string) ($sub['text'] ?? ''));
                if ($subText === '') {
                    continue;
                }
                if ($plain === null && strpos($subType, 'text/plain') === 0) {
                    $plain = $subText;
                } elseif ($html === null && strpos($subType, 'text/html') === 0) {
                    $html = $subText;
                } elseif ($other === null) {
                    $other = $subText;
                }
            }
            $text = $plain ?? $html ?? $other ?? '';
            return [
                'headers' => $headers,
                'content_type' => $type,
                'text' => sky_imap_clean_text($text),
            ];
        }

        $decoded = $body;
        if ($encoding === 'base64') {
            $d = base64_decode(preg_replace('/\s+/', '', $body), false);
            if ($d !== false) {
                $decoded = $d;
            }
        } elseif ($encoding === 'quoted-printable') {
            $decoded = quoted_printable_decode($body);
        }
        $decoded = sky_imap_to_utf8($decoded, $charset);

        if ($type === 'text/html') {
            $text = sky_imap_html_to_text($decoded);
        } elseif (strpos($type, 'text/') === 0) {
            $text = $decoded;
        } else {
            $text = '';
        }
        return [
            'headers' => $headers,
            'content_type' => $type,
            'text' => sky_imap_clean_text($text),
        ];
    }
}

if (!function_exists('sky_imap_fetch_summary')) {
    function sky_imap_fetch_summary(array &$st, int $uid, ?string &$error = null): ?array
    {
        $res = sky_imap_cmd($st, 'UID FETCH ' . $uid . ' (FLAGS BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE)])', $error);
        if (!$res['ok']) {
            return null;
        }
        $flags = [];
        if (preg_match('/FLAGS \(([^)]*)\)/i', $res['resp'], $m)) {
            $flags = array_values(array_filter(preg_split('/\s+/', trim($m[1]))));
        }
        $headerRaw = sky_imap_extract_literal($res['resp'], 'BODY[HEADER.FIELDS');
        $h = $headerRaw !== null ? sky_imap_parse_headers($headerRaw) : [];
        [$fromName, $fromEmail] = sky_imap_parse_address((string) ($h['from'] ?? ''));
        return [
            'uid' => $uid,
            'flags' => $flags,
            'seen' => in_array('\\Seen', $flags, true),
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'from' => sky_imap_decode_header((string) ($h['from'] ?? '')),
            'to' => sky_imap_decode_header((string) ($h['to'] ?? '')),
            'subject' => sky_imap_decode_header((string) ($h['subject'] ?? '')),
            'date' => sky_imap_decode_header((string) ($h['date'] ?? '')),
        ];
    }
}

if (!function_exists('sky_imap_parse_fetch_blocks')) {
    /**
     * Splits a multi-response UID FETCH reply into individual
     * "* N FETCH (...)" blocks. Literal payloads ({size}\r\n + bytes) are
     * skipped byte-exact so parentheses/braces inside headers cannot break
     * block boundaries.
     */
    function sky_imap_parse_fetch_blocks(string $resp): array
    {
        $blocks = [];
        $len = strlen($resp);
        $pos = 0;
        while ($pos < $len) {
            if (!preg_match('/\*\s+\d+\s+FETCH\s+/i', $resp, $m, PREG_OFFSET_CAPTURE, $pos)) {
                break;
            }
            $start = (int) $m[0][1];
            $i = $start + strlen((string) $m[0][0]);
            $depth = 0;
            $end = $len;
            while ($i < $len) {
                $ch = $resp[$i];
                if ($ch === '{') {
                    if (preg_match('/\G\{(\d+)\}\r?\n/', $resp, $lm, 0, $i)) {
                        $n = (int) $lm[1];
                        $litStart = $i + strlen($lm[0]);
                        $i = $litStart + $n;
                        continue;
                    }
                }
                if ($ch === '(') {
                    $depth++;
                } elseif ($ch === ')') {
                    $depth--;
                    if ($depth <= 0) {
                        $end = $i + 1;
                        break;
                    }
                } elseif ($ch === "\n" && $depth <= 0) {
                    $end = $i;
                    break;
                }
                $i++;
            }
            $blocks[] = substr($resp, $start, max(0, $end - $start));
            $pos = max($end, $start + 1);
        }
        return $blocks;
    }
}

if (!function_exists('sky_imap_parse_summary_block')) {
    function sky_imap_parse_summary_block(string $block): ?array
    {
        if (!preg_match('/\bUID\s+(\d+)/i', $block, $um)) {
            return null;
        }
        $uid = (int) $um[1];
        if ($uid <= 0) {
            return null;
        }
        $flags = [];
        if (preg_match('/\bFLAGS\s+\(([^)]*)\)/i', $block, $fm)) {
            $flags = array_values(array_filter(preg_split('/\s+/', trim($fm[1])), static function ($v) {
                return $v !== '';
            }));
        }
        $headerRaw = null;
        if (preg_match('/BODY\[HEADER\.FIELDS[^\]]*\]\s*\{(\d+)\}\r?\n/i', $block, $bm, PREG_OFFSET_CAPTURE)) {
            $need = (int) $bm[1][0];
            $start = (int) $bm[0][1] + strlen((string) $bm[0][0]);
            $headerRaw = substr($block, $start, $need);
        }
        $h = $headerRaw !== null ? sky_imap_parse_headers($headerRaw) : [];
        [$fromName, $fromEmail] = sky_imap_parse_address((string) ($h['from'] ?? ''));
        return [
            'uid' => $uid,
            'flags' => $flags,
            'seen' => in_array('\\Seen', $flags, true),
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'from' => sky_imap_decode_header((string) ($h['from'] ?? '')),
            'to' => sky_imap_decode_header((string) ($h['to'] ?? '')),
            'subject' => sky_imap_decode_header((string) ($h['subject'] ?? '')),
            'date' => sky_imap_decode_header((string) ($h['date'] ?? '')),
        ];
    }
}

if (!function_exists('sky_imap_fetch_summaries')) {
    /**
     * Fetches headers+flags for multiple UIDs in a single IMAP command
     * (instead of one round-trip per message). Returns [uid => summary].
     */
    function sky_imap_fetch_summaries(array &$st, string $folder, array $uids, ?string &$error = null): array
    {
        $clean = [];
        foreach ($uids as $u) {
            $u = (int) $u;
            if ($u > 0) {
                $clean[$u] = $u;
            }
        }
        $clean = array_values($clean);
        if (!$clean) {
            return [];
        }
        if (!sky_imap_select($st, $folder, $info, $error)) {
            return [];
        }
        $set = implode(',', $clean);
        $res = sky_imap_cmd($st, 'UID FETCH ' . $set . ' (UID FLAGS BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE)])', $error);
        $out = [];
        if ($res['ok']) {
            $error = null;
            foreach (sky_imap_parse_fetch_blocks($res['resp']) as $block) {
                $sum = sky_imap_parse_summary_block($block);
                if ($sum !== null) {
                    $out[$sum['uid']] = $sum;
                }
            }
        }
        // Compatibility fallback if server rejected the batched syntax or a
        // message item could not be parsed.
        if (count($out) < count($clean)) {
            foreach ($clean as $uid) {
                if (isset($out[$uid])) {
                    continue;
                }
                $oneErr = null;
                $sum = sky_imap_fetch_summary($st, $uid, $oneErr);
                if ($sum !== null) {
                    $out[$uid] = $sum;
                }
            }
        }
        if (count($out) >= count($clean)) {
            $error = null;
        }
        return $out;
    }
}

if (!function_exists('sky_imap_list_folder_cached')) {
    /**
     * Cached folder listing (UID list + one batched summary fetch for the
     * requested page). A fresh cache hit performs no IMAP connection at all.
     *
     * @return array{ok:bool,items:array,total:int,cached:bool,unseen:?int,error:string}
     */
    function sky_imap_list_folder_cached(string $folderKey, int $page, int $perPage, ?string &$error = null, bool $force = false): array
    {
        $cfg = sky_imap_config();
        if (!$cfg['enabled']) {
            $error = 'IMAP konfiqurasiya olunmayıb (config/secrets.php).';
            return ['ok' => false, 'items' => [], 'total' => 0, 'cached' => false, 'unseen' => null, 'error' => (string) $error];
        }
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        if (!isset($cfg['folders'][$folderKey])) {
            $folderKey = 'inbox';
        }
        $folder = $cfg['folders'][$folderKey];
        $cacheName = sky_imap_list_cache_name($folderKey, $page, $perPage);

        if (!$force) {
            $cached = sky_imap_cache_read($cacheName, (int) $cfg['cache_ttl']);
            if (is_array($cached) && isset($cached['items']) && is_array($cached['items'])) {
                return [
                    'ok' => true,
                    'items' => $cached['items'],
                    'total' => (int) ($cached['total'] ?? count($cached['items'])),
                    'cached' => true,
                    'unseen' => sky_imap_unseen_cache_get(),
                    'error' => '',
                ];
            }
        }

        $openErr = null;
        $st = sky_imap_open($openErr);
        if (!$st) {
            $error = (string) $openErr;
            return ['ok' => false, 'items' => [], 'total' => 0, 'cached' => false, 'unseen' => sky_imap_unseen_cache_get(), 'error' => (string) $openErr];
        }

        $err = null;
        try {
            $uids = sky_imap_uids($st, $folder, $err);
            if ($err !== null && $err !== '') {
                $error = $err;
                return ['ok' => false, 'items' => [], 'total' => count($uids), 'cached' => false, 'unseen' => sky_imap_unseen_cache_get(), 'error' => $err];
            }
            $total = count($uids);
            $desc = array_reverse($uids);
            $slice = array_slice($desc, ($page - 1) * $perPage, $perPage);
            $items = [];
            if ($slice) {
                $fetchErr = null;
                $sums = sky_imap_fetch_summaries($st, $folder, $slice, $fetchErr);
                if ($fetchErr !== null && $fetchErr !== '' && !$sums) {
                    $error = $fetchErr;
                    return ['ok' => false, 'items' => [], 'total' => $total, 'cached' => false, 'unseen' => sky_imap_unseen_cache_get(), 'error' => $fetchErr];
                }
                foreach ($slice as $u) {
                    if (isset($sums[$u])) {
                        $items[] = $sums[$u];
                    }
                }
            }
            // Refresh INBOX unseen count on the same connection (cheap, no extra login).
            $unseen = null;
            $uErr = null;
            $unseen = sky_imap_unseen($st, $cfg['folders']['inbox']);
            if ($unseen !== null) {
                sky_imap_unseen_cache_set($unseen);
            } else {
                $unseen = sky_imap_unseen_cache_get();
            }
            sky_imap_cache_write($cacheName, [
                'items' => $items,
                'total' => $total,
                'folder' => $folder,
                'folderKey' => $folderKey,
                'page' => $page,
                'perPage' => $perPage,
                'uidvalidity' => (int) ($st['selected_info']['uidvalidity'] ?? 0),
            ]);
            $error = '';
            return ['ok' => true, 'items' => $items, 'total' => $total, 'cached' => false, 'unseen' => $unseen, 'error' => ''];
        } catch (Throwable $e) {
            $error = $e->getMessage();
            return ['ok' => false, 'items' => [], 'total' => 0, 'cached' => false, 'unseen' => sky_imap_unseen_cache_get(), 'error' => (string) $error];
        } finally {
            sky_imap_close($st);
        }
    }
}

if (!function_exists('sky_imap_fetch_message')) {
    function sky_imap_fetch_message(array &$st, string $folder, int $uid, bool $markSeen = true, ?string &$error = null): ?array
    {
        if (!sky_imap_select($st, $folder, $info, $error)) {
            return null;
        }
        $res = sky_imap_cmd($st, 'UID FETCH ' . $uid . ' (FLAGS BODY.PEEK[])', $error);
        if (!$res['ok']) {
            return null;
        }
        $raw = sky_imap_extract_literal($res['resp'], 'BODY[]');
        if ($raw === null) {
            $error = 'Mesaj tapılmadı.';
            return null;
        }
        $flags = [];
        if (preg_match('/FLAGS \(([^)]*)\)/i', $res['resp'], $m)) {
            $flags = array_values(array_filter(preg_split('/\s+/', trim($m[1]))));
        }
        $seen = in_array('\\Seen', $flags, true);
        $wasSeen = $seen;
        if ($markSeen && !$seen) {
            $storeErr = null;
            sky_imap_cmd($st, 'UID STORE ' . $uid . ' +FLAGS.SILENT (\\Seen)', $storeErr);
            $seen = true;
        }
        $parsed = sky_imap_parse_mime($raw);
        $h = $parsed['headers'];
        [$fromName, $fromEmail] = sky_imap_parse_address((string) ($h['from'] ?? ''));
        return [
            'uid' => $uid,
            'flags' => $flags,
            'seen' => $seen,
            'was_seen' => $wasSeen,
            'headers' => $h,
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'from' => sky_imap_decode_header((string) ($h['from'] ?? '')),
            'to' => sky_imap_decode_header((string) ($h['to'] ?? '')),
            'subject' => sky_imap_decode_header((string) ($h['subject'] ?? '')),
            'date' => sky_imap_decode_header((string) ($h['date'] ?? '')),
            'text' => (string) $parsed['text'],
            'raw' => $raw,
        ];
    }
}

if (!function_exists('sky_imap_fetch_message_cached')) {
    /**
     * Cached full-message fetch. Only an actual email open triggers a full
     * BODY.PEEK[] download; repeat opens within message_ttl are served from
     * the local cache. Marking an unseen cached message as read still uses a
     * short IMAP connection, and gracefully falls back to cache on failure.
     */
    function sky_imap_fetch_message_cached(string $folderKey, int $uid, bool $markSeen = true, ?string &$error = null, bool $force = false): ?array
    {
        $cfg = sky_imap_config();
        if (!$cfg['enabled']) {
            $error = 'IMAP konfiqurasiya olunmayıb (config/secrets.php).';
            return null;
        }
        if (!isset($cfg['folders'][$folderKey])) {
            $folderKey = 'inbox';
        }
        $folder = $cfg['folders'][$folderKey];
        if ($uid <= 0) {
            $error = 'Mesaj seçilmədi.';
            return null;
        }
        $cacheName = sky_imap_message_cache_name($folderKey, $uid);

        if (!$force) {
            $cached = sky_imap_cache_read($cacheName, (int) $cfg['message_ttl']);
            if (is_array($cached) && isset($cached['text'])) {
                $cached['raw'] = (string) ($cached['raw'] ?? '');
                $cached['uid'] = $uid;
                $seen = !empty($cached['seen']);
                if (!$markSeen || $seen) {
                    $cached['was_seen'] = $seen;
                    $cached['seen'] = $seen;
                    $error = '';
                    return $cached;
                }
                // Cached message is still unseen and caller wants it marked read.
                $markErr = null;
                $st = sky_imap_open($markErr);
                if ($st) {
                    try {
                        if (sky_imap_flag($st, $folder, $uid, true, $markErr)) {
                            $cached['seen'] = true;
                            $cached['was_seen'] = false;
                            $toStore = $cached;
                            $toStore['seen'] = true;
                            $toStore['was_seen'] = true;
                            $toStore['raw'] = '';
                            sky_imap_cache_write($cacheName, $toStore);
                            sky_imap_update_list_cache_seen($folderKey, $uid, true);
                            $error = '';
                            return $cached;
                        }
                    } finally {
                        sky_imap_close($st);
                    }
                }
                // Graceful fallback: return cached content even if marking failed.
                error_log('[imap] mark seen failed for ' . $folderKey . ' uid ' . $uid . ': ' . (string) $markErr);
                $cached['seen'] = false;
                $cached['was_seen'] = false;
                $error = '';
                return $cached;
            }
        }

        $openErr = null;
        $st = sky_imap_open($openErr);
        if (!$st) {
            $error = (string) $openErr;
            return null;
        }
        try {
            $fetchErr = null;
            $msg = sky_imap_fetch_message($st, $folder, $uid, $markSeen, $fetchErr);
            if ($msg === null) {
                $error = $fetchErr ?: 'Mesaj tapılmadı.';
                return null;
            }
            $toStore = $msg;
            // Future opens see the post-open state; was_seen only matters for
            // the current request (to decrement the unseen counter once).
            $toStore['was_seen'] = !empty($msg['seen']);
            $toStore['raw'] = '';
            sky_imap_cache_write($cacheName, $toStore);
            if ($markSeen && empty($msg['was_seen'])) {
                sky_imap_update_list_cache_seen($folderKey, $uid, true);
            }
            $error = '';
            return $msg;
        } catch (Throwable $e) {
            $error = $e->getMessage();
            return null;
        } finally {
            sky_imap_close($st);
        }
    }
}

if (!function_exists('sky_imap_flag')) {
    function sky_imap_flag(array &$st, string $folder, int $uid, bool $seen, ?string &$error = null): bool
    {
        if (!sky_imap_select($st, $folder, $info, $error)) {
            return false;
        }
        $res = sky_imap_cmd($st, 'UID STORE ' . $uid . ($seen ? ' +FLAGS.SILENT' : ' -FLAGS.SILENT') . ' (\\Seen)', $error);
        return $res['ok'];
    }
}

if (!function_exists('sky_imap_move')) {
    function sky_imap_move(array &$st, string $folder, int $uid, string $dest, ?string &$error = null): bool
    {
        if (!sky_imap_select($st, $folder, $info, $error)) {
            return false;
        }
        $caps = $st['caps'] ?? [];
        if (in_array('MOVE', $caps, true)) {
            $res = sky_imap_cmd($st, 'UID MOVE ' . $uid . ' ' . sky_imap_quote($dest), $error);
            return $res['ok'];
        }
        $res = sky_imap_cmd($st, 'UID COPY ' . $uid . ' ' . sky_imap_quote($dest), $error);
        if (!$res['ok']) {
            return false;
        }
        $res = sky_imap_cmd($st, 'UID STORE ' . $uid . ' +FLAGS.SILENT (\\Deleted)', $error);
        if (!$res['ok']) {
            return false;
        }
        $res = sky_imap_cmd($st, 'UID EXPUNGE ' . $uid);
        if (!$res['ok']) {
            $res = sky_imap_cmd($st, 'EXPUNGE', $error);
        }
        return $res['ok'];
    }
}

if (!function_exists('sky_imap_delete')) {
    function sky_imap_delete(array &$st, string $folder, int $uid, ?string &$error = null): bool
    {
        if (!sky_imap_select($st, $folder, $info, $error)) {
            return false;
        }
        $res = sky_imap_cmd($st, 'UID STORE ' . $uid . ' +FLAGS.SILENT (\\Deleted)', $error);
        if (!$res['ok']) {
            return false;
        }
        $res = sky_imap_cmd($st, 'UID EXPUNGE ' . $uid);
        if (!$res['ok']) {
            $res = sky_imap_cmd($st, 'EXPUNGE', $error);
        }
        return $res['ok'];
    }
}

if (!function_exists('sky_imap_append')) {
    function sky_imap_append(array &$st, string $folder, string $raw, ?string &$error = null): bool
    {
        $tag = 'a' . (++$st['tag']);
        $cmd = $tag . ' APPEND ' . sky_imap_quote($folder) . ' (\\Seen) {' . strlen($raw) . "}\r\n";
        if (@fwrite($st['fp'], $cmd) === false) {
            $error = 'APPEND yazma xətası';
            return false;
        }
        $line = fgets($st['fp'], 4096);
        if ($line === false || $line === '' || $line[0] !== '+') {
            $error = 'APPEND rədd edildi: ' . trim((string) $line);
            return false;
        }
        @fwrite($st['fp'], $raw . "\r\n");
        $resp = sky_imap_read_until($st['fp'], $tag);
        $ok = (bool) preg_match('/^' . preg_quote($tag, '/') . ' OK\b/im', $resp);
        if (!$ok) {
            $error = 'APPEND alınmadı: ' . trim($resp);
        }
        return $ok;
    }
}

if (!function_exists('sky_imap_build_raw_mail')) {
    function sky_imap_build_raw_mail(string $from, string $fromName, string $to, string $subject, string $body): string
    {
        $eol = "\r\n";
        $domain = substr(strrchr($from, '@'), 1) ?: 'localhost';
        $headers = 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>' . $eol
            . 'To: <' . $to . '>' . $eol
            . 'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=' . $eol
            . 'Date: ' . date('r') . $eol
            . 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>' . $eol
            . 'MIME-Version: 1.0' . $eol
            . 'Content-Type: text/plain; charset=UTF-8' . $eol
            . 'Content-Transfer-Encoding: base64' . $eol
            . 'X-Mailer: Skyweb' . $eol;
        return $headers . $eol . chunk_split(base64_encode($body), 76, $eol);
    }
}

if (!function_exists('sky_imap_send_mail')) {
    /**
     * Məktubu SMTP (config/mail.php) ilə göndərir və Göndərilənlər
     * qovluğuna surətini yazır (APPEND).
     */
    function sky_imap_send_mail(string $to, string $subject, string $body, ?string &$error = null): bool
    {
        $to = trim($to);
        $subject = trim($subject);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error = 'Alıcının e-poçt ünvanı düzgün deyil.';
            return false;
        }
        if ($subject === '') {
            $error = 'Mövzu boş ola bilməz.';
            return false;
        }
        $res = sky_mail_send($to, $subject, $body);
        if (empty($res['ok'])) {
            $error = 'Məktub göndərilmədi: ' . (string) ($res['error'] ?? 'naməlum xəta');
            return false;
        }
        if (($res['via'] ?? '') === 'log') {
            $error = 'Məktub göndərilmədi (SMTP konfiqurasiyası yoxdur): ' . (string) ($res['error'] ?? '');
            return false;
        }

        // Surəti Göndərilənlər qovluğuna yaz (uğursuzluq göndərişi poza bilməz).
        $cfg = sky_imap_config();
        $mailCfg = sky_mail_config();
        $st = sky_imap_open($imapErr);
        if ($st) {
            $raw = sky_imap_build_raw_mail($mailCfg['from'], $mailCfg['from_name'], $to, $subject, $body);
            $appErr = null;
            if (sky_imap_append($st, $cfg['folders']['sent'], $raw, $appErr)) {
                sky_imap_clear_list_cache('sent');
            }
            sky_imap_close($st);
        }
        return true;
    }
}
