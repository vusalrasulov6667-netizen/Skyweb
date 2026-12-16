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

        return [
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
            'enabled' => ($host !== '' && $user !== '' && $pass !== ''),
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
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client('ssl://' . $cfg['host'] . ':' . $cfg['port'], $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            $error = 'IMAP qoşulma alınmadı: ' . $errstr . ($errno ? ' (' . $errno . ')' : '');
            return null;
        }
        stream_set_timeout($fp, 10);

        $greet = '';
        while (($line = fgets($fp, 4096)) !== false) {
            $greet .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        if (stripos($greet, '* OK') !== 0) {
            @fclose($fp);
            $error = 'IMAP server cavabı: ' . trim($greet);
            return null;
        }

        $st = ['fp' => $fp, 'tag' => 0, 'caps' => []];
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

if (!function_exists('sky_imap_select')) {
    function sky_imap_select(array &$st, string $folder, ?array &$info = null, ?string &$error = null): bool
    {
        $res = sky_imap_cmd($st, 'SELECT ' . sky_imap_quote($folder), $error);
        if (!$res['ok']) {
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
            sky_imap_append($st, $cfg['folders']['sent'], $raw, $appErr);
            sky_imap_close($st);
        }
        return true;
    }
}
