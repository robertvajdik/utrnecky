<?php
declare(strict_types=1);

/*
 * Minimal SMTP client (SSL on 465 or STARTTLS on 587, AUTH LOGIN), UTF-8 plain-text e-mails.
 * Settings: 'smtp' in config.php. The last error is kept in $GLOBALS['smtp_error'] for the admin test.
 */

function smtp_send(string $to, string $subject, string $body, string $from, string $fromName, ?string $replyTo = null): bool
{
    $c = cfg('smtp');
    $GLOBALS['smtp_error'] = '';
    $secure = $c['secure'] ?? 'ssl';
    $port = (int) ($c['port'] ?? ($secure === 'ssl' ? 465 : 587));
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $c['host'], 'SNI_server_name' => $c['host']]]);
    // IPv4 first: many web servers have no IPv6 route ("No route to host") although the SMTP host has an IPv6 address.
    // The certificate is still checked against the host name (peer_name).
    $targets = [];
    $ip4 = gethostbyname((string) $c['host']);
    if (filter_var($ip4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $targets[] = $ip4;
    }
    $targets[] = $c['host'];
    $fp = false;
    $errors = [];
    foreach (array_unique($targets) as $target) {
        $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $target . ':' . $port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if ($fp) {
            break;
        }
        $errors[] = "$target: $errstr";
    }
    if (!$fp) {
        return smtp_fail("připojení k {$c['host']}:$port selhalo (" . implode('; ', $errors) . ')');
    }
    stream_set_timeout($fp, 15);
    try {
        smtp_expect($fp, 220);
        $host = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
        smtp_cmd($fp, "EHLO $host", 250);
        if ($secure === 'tls') {
            smtp_cmd($fp, 'STARTTLS', 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS se nepodařilo');
            }
            smtp_cmd($fp, "EHLO $host", 250);
        }
        smtp_cmd($fp, 'AUTH LOGIN', 334);
        smtp_cmd($fp, base64_encode((string) $c['user']), 334);
        smtp_cmd($fp, base64_encode((string) $c['pass']), 235, 'přihlášení (jméno/heslo)');
        if ($to === '') {               // connection test only
            smtp_cmd($fp, 'QUIT', 221);
            return true;
        }
        smtp_cmd($fp, "MAIL FROM:<$from>", 250);
        smtp_cmd($fp, "RCPT TO:<$to>", [250, 251]);
        smtp_cmd($fp, 'DATA', 354);

        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date('r'),
            'From: ' . mb_encode_mimeheader($fromName, 'UTF-8', 'Q') . " <$from>",
            "To: <$to>",
            'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'Q'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . "@$domain>",
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = "Reply-To: $replyTo";
        }
        $data = implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body))), 76, "\r\n"));
        fwrite($fp, $data . "\r\n.\r\n");   // base64 body never starts a line with "."
        smtp_expect($fp, 250);
        smtp_cmd($fp, 'QUIT', 221);
        return true;
    } catch (Throwable $e) {
        return smtp_fail($e->getMessage());
    } finally {
        fclose($fp);
    }
}

function smtp_cmd($fp, string $cmd, $expect, string $what = ''): string
{
    fwrite($fp, $cmd . "\r\n");
    try {
        return smtp_expect($fp, $expect);
    } catch (RuntimeException $e) {
        throw new RuntimeException(($what ?: strtok($cmd, ' ')) . ': ' . $e->getMessage());
    }
}

/** Read a (possibly multi-line) reply and check its code. */
function smtp_expect($fp, $expect): string
{
    $reply = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $reply .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($reply, 0, 3);
    if (!in_array($code, (array) $expect, true)) {
        throw new RuntimeException(trim($reply) !== '' ? trim($reply) : 'server neodpověděl');
    }
    return $reply;
}

function smtp_fail(string $msg): bool
{
    $GLOBALS['smtp_error'] = $msg;
    mail_log('SMTP: ' . $msg);
    return false;
}
