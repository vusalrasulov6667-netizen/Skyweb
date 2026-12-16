<?php
/**
 * SKYWEB.AZ — Mail göndərmə qatı
 *
 * sky_mail_send($to, $subject, $body) ardıcıllıqla cəhd edir:
 *   1) SMTP — config/secrets.php-də SKY_SECRET_SMTP_HOST doldurulubsa
 *      (SSL 465 və ya STARTTLS 587, AUTH LOGIN).
 *   2) PHP mail() — SMTP yoxdursa və ya uğursuz olubsa.
 *   3) Log faylı — heç biri işləməzsə məktub logs/mail.log-a yazılır ki,
 *      kod itməsin (qeydiyyat/şifrə bərpası axını dayanmasın).
 *
 * Nəticə: ['ok' => bool, 'via' => 'smtp'|'mail'|'log', 'error' => string]
 */

if (!function_exists('sky_mail_config')) {
    function sky_mail_config(): array
    {
        $host = defined('SKY_SECRET_SMTP_HOST') ? trim((string) SKY_SECRET_SMTP_HOST) : '';
        $port = defined('SKY_SECRET_SMTP_PORT') ? (int) SKY_SECRET_SMTP_PORT : 0;
        $user = defined('SKY_SECRET_SMTP_USER') ? trim((string) SKY_SECRET_SMTP_USER) : '';
        $pass = defined('SKY_SECRET_SMTP_PASS') ? (string) SKY_SECRET_SMTP_PASS : '';
        $from = defined('SKY_SECRET_SMTP_FROM') ? trim((string) SKY_SECRET_SMTP_FROM) : '';
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $from = defined('SITE_EMAIL') ? SITE_EMAIL : 'noreply@localhost';
        }
        if ($port <= 0 || $port > 65535) {
            $port = 465;
        }
        return [
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
            'from' => $from,
            'from_name' => defined('SITE_NAME') ? SITE_NAME : 'Skyweb.az',
            'enabled' => ($host !== '' && $user !== '' && $pass !== ''),
        ];
    }
}

if (!function_exists('sky_mail_log')) {
    function sky_mail_log(string $to, string $subject, string $body, string $status): void
    {
        $dir = dirname(__DIR__) . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/mail.log';
        $entry = "====================================================\n"
            . 'Date: ' . date('Y-m-d H:i:s') . "\n"
            . 'Status: ' . $status . "\n"
            . 'To: ' . $to . "\n"
            . 'Subject: ' . $subject . "\n"
            . "Body:\n" . $body . "\n"
            . "====================================================\n\n";
        @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('sky_mail_smtp_read')) {
    function sky_mail_smtp_read($fp): string
    {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    }
}

if (!function_exists('sky_mail_smtp_cmd')) {
    function sky_mail_smtp_cmd($fp, string $cmd, array $expect, ?string &$resp = null): bool
    {
        $resp = '';
        if ($cmd !== '') {
            @fwrite($fp, $cmd . "\r\n");
        }
        $resp = sky_mail_smtp_read($fp);
        $code = (int) substr($resp, 0, 3);
        return in_array($code, $expect, true);
    }
}

if (!function_exists('sky_mail_send_smtp')) {
    function sky_mail_send_smtp(array $cfg, string $to, string $subject, string $body): array
    {
        $host = $cfg['host'];
        $port = (int) $cfg['port'];
        $useSsl = ($port === 465);
        $remote = ($useSsl ? 'ssl://' : 'tcp://') . $host . ':' . $port;

        $context = stream_context_create([
            'ssl' => [
                // Hostinq daxili poçt serverləri çox vaxt öz-imzalı sertifikat işlədir.
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!$fp) {
            return ['ok' => false, 'error' => 'connect: ' . $errstr];
        }
        @stream_set_timeout($fp, 15);

        $eol = "\r\n";
        $from = $cfg['from'];
        $fromName = $cfg['from_name'];

        try {
            if (!sky_mail_smtp_cmd($fp, '', [220], $resp)) {
                return ['ok' => false, 'error' => 'greeting: ' . trim($resp)];
            }

            $heloHost = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
            if (!sky_mail_smtp_cmd($fp, 'EHLO ' . $heloHost, [250], $resp)) {
                return ['ok' => false, 'error' => 'ehlo: ' . trim($resp)];
            }

            if (!$useSsl) {
                // STARTTLS varsa şifrəli kanala keçirik.
                if (stripos($resp, 'STARTTLS') !== false) {
                    if (!sky_mail_smtp_cmd($fp, 'STARTTLS', [220], $resp)) {
                        return ['ok' => false, 'error' => 'starttls: ' . trim($resp)];
                    }
                    $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                    if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                        $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                    }
                    if (!@stream_socket_enable_crypto($fp, true, $crypto)) {
                        return ['ok' => false, 'error' => 'tls handshake failed'];
                    }
                    if (!sky_mail_smtp_cmd($fp, 'EHLO ' . $heloHost, [250], $resp)) {
                        return ['ok' => false, 'error' => 'ehlo(tls): ' . trim($resp)];
                    }
                }
            }

            if (!sky_mail_smtp_cmd($fp, 'AUTH LOGIN', [334], $resp)) {
                return ['ok' => false, 'error' => 'auth: ' . trim($resp)];
            }
            if (!sky_mail_smtp_cmd($fp, base64_encode($cfg['user']), [334], $resp)) {
                return ['ok' => false, 'error' => 'auth-user: ' . trim($resp)];
            }
            if (!sky_mail_smtp_cmd($fp, base64_encode($cfg['pass']), [235], $resp)) {
                return ['ok' => false, 'error' => 'auth-pass: ' . trim($resp)];
            }

            if (!sky_mail_smtp_cmd($fp, 'MAIL FROM:<' . $from . '>', [250], $resp)) {
                return ['ok' => false, 'error' => 'mail-from: ' . trim($resp)];
            }
            if (!sky_mail_smtp_cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251], $resp)) {
                return ['ok' => false, 'error' => 'rcpt-to: ' . trim($resp)];
            }
            if (!sky_mail_smtp_cmd($fp, 'DATA', [354], $resp)) {
                return ['ok' => false, 'error' => 'data: ' . trim($resp)];
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $domain = substr(strrchr($from, '@'), 1) ?: 'localhost';
            $headers = 'From: ' . $encodedFromName . ' <' . $from . '>' . $eol
                . 'To: <' . $to . '>' . $eol
                . 'Subject: ' . $encodedSubject . $eol
                . 'Date: ' . date('r') . $eol
                . 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>' . $eol
                . 'MIME-Version: 1.0' . $eol
                . 'Content-Type: text/plain; charset=UTF-8' . $eol
                . 'Content-Transfer-Encoding: base64' . $eol
                . 'X-Mailer: Skyweb' . $eol;
            $encodedBody = chunk_split(base64_encode($body), 76, $eol);
            $data = $headers . $eol . $encodedBody;

            @fwrite($fp, $data . $eol . '.' . $eol);
            $resp = sky_mail_smtp_read($fp);
            $code = (int) substr($resp, 0, 3);
            @fwrite($fp, 'QUIT' . $eol);
            if ($code !== 250) {
                return ['ok' => false, 'error' => 'send: ' . trim($resp)];
            }
            return ['ok' => true, 'error' => ''];
        } finally {
            @fclose($fp);
        }
    }
}

if (!function_exists('sky_mail_send')) {
    function sky_mail_send(string $to, string $subject, string $body): array
    {
        $to = trim($to);
        $cfg = sky_mail_config();
        $smtpError = '';

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'via' => '', 'error' => 'invalid recipient'];
        }

        // 1) SMTP
        if ($cfg['enabled']) {
            try {
                $res = sky_mail_send_smtp($cfg, $to, $subject, $body);
                if (!empty($res['ok'])) {
                    sky_mail_log($to, $subject, $body, 'sent via SMTP');
                    return ['ok' => true, 'via' => 'smtp', 'error' => ''];
                }
                $smtpError = (string) ($res['error'] ?? 'unknown smtp error');
                error_log('[mail] SMTP failed: ' . $smtpError);
            } catch (Throwable $e) {
                $smtpError = $e->getMessage();
                error_log('[mail] SMTP exception: ' . $smtpError);
            }
        }

        // 2) PHP mail() — hostinqin öz poçt sistemi (real mövcud ünvandan göndərir)
        $eol = "\r\n";
        $from = (defined('SITE_EMAIL') && filter_var(SITE_EMAIL, FILTER_VALIDATE_EMAIL)) ? SITE_EMAIL : $cfg['from'];
        $headers = 'From: ' . $cfg['from_name'] . ' <' . $from . '>' . $eol
            . 'Reply-To: ' . $from . $eol
            . 'MIME-Version: 1.0' . $eol
            . 'Content-Type: text/plain; charset=UTF-8' . $eol
            . 'Content-Transfer-Encoding: 8bit' . $eol
            . 'X-Mailer: PHP/' . PHP_VERSION;
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $mailError = '';
        $sent = false;
        try {
            $sent = @mail($to, $encodedSubject, $body, $headers);
        } catch (Throwable $e) {
            $mailError = $e->getMessage();
        }
        if ($sent) {
            sky_mail_log($to, $subject, $body, 'sent via mail()');
            return ['ok' => true, 'via' => 'mail', 'error' => ''];
        }

        // 3) Log fallback — kod itməsin, axın dayanmasın.
        $reason = 'smtp: ' . ($smtpError !== '' ? $smtpError : 'not configured') . ' | mail(): failed' . ($mailError !== '' ? ' (' . $mailError . ')' : '');
        sky_mail_log($to, $subject, $body, 'NOT SENT (' . $reason . ')');
        error_log('[mail] delivery failed for ' . $to . ' — ' . $reason);
        return ['ok' => true, 'via' => 'log', 'error' => $reason];
    }
}
