<?php
/**
 * Outgoing email for the dashboard only: password-reset links, email confirmations, test
 * messages and the owner's replies to visitor notes. InfinityFree blocks PHP mail() and every outgoing SMTP port except 587, so the
 * default is an external SMTP account on port 587 with STARTTLS (Gmail with an App Password,
 * Brevo, Outlook, Zoho …). Settings live in the dashboard; the password is stored encrypted.
 */
defined('YD') || exit;

final class Mailer
{
    public const PRESETS = [
        'gmail'   => ['label' => 'Gmail (App Password)', 'host' => 'smtp.gmail.com'],
        'brevo'   => ['label' => 'Brevo (free plan)', 'host' => 'smtp-relay.brevo.com'],
        'outlook' => ['label' => 'Outlook / Microsoft 365', 'host' => 'smtp.office365.com'],
        'zoho'    => ['label' => 'Zoho Mail', 'host' => 'smtp.zoho.com'],
    ];

    /** 'log' writes messages to storage/logs/mail.log instead of sending (local preview, tests). */
    public static function driver(): string
    {
        return config('mail.driver') === 'log' ? 'log' : 'smtp';
    }

    /** Saved settings with the password decrypted. */
    public static function settings(): array
    {
        $saved = (array) (Store::get('mail') ?? []);
        $secure = in_array($saved['secure'] ?? 'tls', ['tls', 'ssl'], true) ? (string) $saved['secure'] : 'tls';
        $password = '';
        if (!empty($saved['password'])) {
            $password = (string) (Vault::decrypt((string) $saved['password']) ?? '');
        }
        return [
            'host' => clean_text($saved['host'] ?? '', 190),
            'port' => max(1, min(65535, (int) ($saved['port'] ?? 587) ?: 587)),
            'secure' => $secure,
            'username' => (string) ($saved['username'] ?? ''),
            'password' => $password,
            'fromEmail' => (string) ($saved['fromEmail'] ?? ''),
            'fromName' => (string) ($saved['fromName'] ?? ''),
        ];
    }

    public static function configured(): bool
    {
        if (self::driver() === 'log') {
            return true;
        }
        $s = self::settings();
        return $s['host'] !== '' && self::fromAddress($s) !== '';
    }

    private static function fromAddress(array $s): string
    {
        return Auth::normalizeEmail($s['fromEmail'] !== '' ? $s['fromEmail'] : $s['username']);
    }

    /**
     * @param array{replyTo?:string,personal?:bool} $opts replyTo: where answers go; personal: a
     *        message written by the owner (no "auto-generated" header).
     * @return array{0:bool,1:string} [sent?, error message for the dashboard]
     */
    public static function send(string $to, string $subject, string $text, string $html = '', array $opts = []): array
    {
        $to = Auth::normalizeEmail($to);
        if ($to === '') {
            return [false, 'That email address does not look right.'];
        }
        $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject));
        $s = self::settings();
        $from = self::fromAddress($s);
        $fromName = self::fromName($s);
        $replyTo = Auth::normalizeEmail($opts['replyTo'] ?? '');
        if ($replyTo === $from) {
            $replyTo = '';
        }
        $personal = !empty($opts['personal']);
        try {
            if (self::driver() === 'log') {
                self::log($to, $subject, $text, $replyTo);
                return [true, ''];
            }
            if (!self::configured()) {
                return [false, 'Email sending is not set up yet (Dashboard → Email).'];
            }
            self::smtp($s, $from, $to, self::compose($from, $fromName, $to, $subject, $text, $html, $replyTo, $personal));
            return [true, ''];
        } catch (Throwable $e) {
            yd_log('error', 'mail to ' . substr(hash('sha256', $to), 0, 8) . ': ' . $e->getMessage());
            return [false, $e->getMessage()];
        }
    }

    /** "Name <address>" that visitors see as the sender, or '' when email isn't set up. */
    public static function senderLine(): string
    {
        if (self::driver() === 'log') {
            return 'test mode — messages are written to storage/logs/mail.log';
        }
        $s = self::settings();
        $from = self::fromAddress($s);
        return $from === '' ? '' : self::fromName($s) . ' <' . $from . '>';
    }

    private static function fromName(array $s): string
    {
        return $s['fromName'] !== '' ? $s['fromName'] : plain(Store::get('identity')['displayName'] ?? 'Website');
    }

    /**
     * The owner's reply to a visitor note: the reply, a signature and the original note quoted
     * below, plus one line saying why the visitor gets this email.
     * @return array{0:string,1:string} [plain text, html]
     */
    public static function replyMail(string $reply, array $note, bool $quote = true): array
    {
        $site = plain(Store::get('identity')['displayName'] ?? 'Website');
        $url = site_url();
        $host = (string) (parse_url($url, PHP_URL_HOST) ?: $url);
        $when = date('j M Y', (int) ($note['created_at'] ?? time()));
        $why = 'You are getting this because you left a note with your email on ' . $host . '.';
        $text = $reply . "\n\n— " . $site . "\n" . $url;
        if ($quote) {
            $text .= "\n\n----------\nYou wrote on " . $when . ":\n> " . str_replace("\n", "\n> ", (string) ($note['message'] ?? ''));
        }
        $text .= "\n\n" . $why;
        $html = '<!doctype html><html><body style="margin:0;background:#fff5f8;font-family:Arial,Helvetica,sans-serif;color:#4a2b38">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff5f8;padding:32px 12px"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:18px;padding:30px 28px;text-align:left">'
            . '<tr><td style="font-size:16px;line-height:1.65;color:#4a2b38">' . nl2br(e($reply)) . '</td></tr>'
            . '<tr><td style="padding-top:18px;font-size:15px;line-height:1.5;color:#6b4a58">— ' . e($site) . '<br><a href="' . e($url) . '" style="color:#d9467a">' . e($host) . '</a></td></tr>';
        if ($quote) {
            $html .= '<tr><td style="padding-top:22px"><div style="border-left:3px solid #f3b6cb;background:#fff7fa;border-radius:10px;padding:12px 14px;font-size:14px;line-height:1.6;color:#7a5868">'
                . '<div style="font-size:12px;color:#9a6f81;padding-bottom:6px">You wrote on ' . e($when) . ':</div>' . nl2br(e((string) ($note['message'] ?? ''))) . '</div></td></tr>';
        }
        $html .= '</table><p style="font-size:12px;color:#b08a99;max-width:520px">' . e($why) . '</p></td></tr></table></body></html>';
        return [$text, $html];
    }

    /**
     * A short message with one button — used for every dashboard email.
     * @return array{0:string,1:string} [plain text, html]
     */
    public static function linkMail(string $title, string $intro, string $button, string $url, string $outro): array
    {
        $site = plain(Store::get('identity')['displayName'] ?? 'Website');
        $text = $title . "\n\n" . $intro . "\n\n" . $url . "\n\n" . $outro . "\n\n— " . $site;
        $html = '<!doctype html><html><body style="margin:0;background:#fff5f8;font-family:Arial,Helvetica,sans-serif;color:#4a2b38">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff5f8;padding:32px 12px"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:18px;padding:32px 28px;text-align:left">'
            . '<tr><td style="font-size:30px;line-height:1">🌸</td></tr>'
            . '<tr><td style="padding-top:14px;font-size:22px;font-weight:bold">' . e($title) . '</td></tr>'
            . '<tr><td style="padding-top:12px;font-size:15px;line-height:1.6;color:#6b4a58">' . e($intro) . '</td></tr>'
            . '<tr><td style="padding:24px 0"><a href="' . e($url) . '" style="display:inline-block;background:#ec5f92;color:#ffffff;text-decoration:none;font-weight:bold;padding:13px 24px;border-radius:999px">' . e($button) . '</a></td></tr>'
            . '<tr><td style="font-size:13px;line-height:1.6;color:#9a6f81">' . e($outro) . '<br><br>If the button does not work, copy this link:<br><span style="word-break:break-all">' . e($url) . '</span></td></tr>'
            . '</table><p style="font-size:12px;color:#b08a99">— ' . e($site) . '</p></td></tr></table></body></html>';
        return [$text, $html];
    }

    /* ------------------------------------------------------------------ internals */

    private static function log(string $to, string $subject, string $text, string $replyTo = ''): void
    {
        $file = YD_STORAGE . '/logs/mail.log';
        ensure_dir(dirname($file));
        file_put_contents($file, '----- ' . date('c') . "\nTo: " . $to . ($replyTo !== '' ? "\nReply-To: " . $replyTo : '') . "\nSubject: " . $subject . "\n\n" . $text . "\n", FILE_APPEND | LOCK_EX);
    }

    private static function header(string $value): string
    {
        if (!preg_match('/[^\x20-\x7E]/', $value)) {
            return $value;
        }
        return function_exists('mb_encode_mimeheader')
            ? mb_encode_mimeheader($value, 'UTF-8', 'B', "\r\n", 9)
            : '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private static function address(string $name, string $email): string
    {
        $name = trim(str_replace(["\r", "\n"], ' ', $name));
        if ($name === '') {
            return '<' . $email . '>';
        }
        $name = preg_match('/[^\x20-\x7E]/', $name) ? self::header($name) : '"' . addcslashes($name, '"\\') . '"';
        return $name . ' <' . $email . '>';
    }

    private static function compose(string $from, string $fromName, string $to, string $subject, string $text, string $html, string $replyTo = '', bool $personal = false): string
    {
        $host = (string) (parse_url(site_url(), PHP_URL_HOST) ?: 'localhost');
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::address($fromName, $from),
            'To: <' . $to . '>',
            'Subject: ' . self::header($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $host . '>',
            'MIME-Version: 1.0',
        ];
        if ($replyTo !== '') {
            $headers[] = 'Reply-To: <' . $replyTo . '>';
        }
        if (!$personal) {
            $headers[] = 'Auto-Submitted: auto-generated';
        }
        $part = static fn (string $type, string $body): string => 'Content-Type: ' . $type . '; charset=UTF-8' . "\r\n"
            . 'Content-Transfer-Encoding: base64' . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
        if ($html === '') {
            return implode("\r\n", $headers) . "\r\n" . $part('text/plain', $text);
        }
        $boundary = 'yd-' . bin2hex(random_bytes(10));
        $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        return implode("\r\n", $headers) . "\r\n\r\n"
            . '--' . $boundary . "\r\n" . $part('text/plain', $text)
            . '--' . $boundary . "\r\n" . $part('text/html', $html)
            . '--' . $boundary . "--\r\n";
    }

    private static function smtp(array $s, string $from, string $to, string $message): void
    {
        $host = $s['host'];
        $port = (int) $s['port'];
        $ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host, 'SNI_enabled' => true];
        $cafile = (string) config('mail.cafile', '');
        if ($cafile !== '' && is_file($cafile)) {
            $ssl['cafile'] = $cafile;
        }
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client(
            ($s['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port,
            $errno,
            $errstr,
            15,
            STREAM_CLIENT_CONNECT,
            stream_context_create(['ssl' => $ssl])
        );
        if (!$fp) {
            throw new RuntimeException('Could not connect to ' . $host . ':' . $port . ($errstr !== '' ? ' (' . $errstr . ')' : '') . '.');
        }
        stream_set_timeout($fp, 20);
        try {
            self::expect($fp, [220], 'the connection');
            $ehlo = 'EHLO ' . (string) (parse_url(site_url(), PHP_URL_HOST) ?: 'localhost');
            $caps = self::command($fp, $ehlo, [250]);
            if ($s['secure'] === 'tls') {
                if (stripos($caps, 'STARTTLS') === false) {
                    throw new RuntimeException('The mail server does not offer STARTTLS on port ' . $port . '.');
                }
                self::command($fp, 'STARTTLS', [220]);
                $method = defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')
                    ? STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0)
                    : STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (@stream_socket_enable_crypto($fp, true, $method) !== true) {
                    throw new RuntimeException('Could not start a secure (TLS) connection with ' . $host . '.');
                }
                $caps = self::command($fp, $ehlo, [250]);
            }
            if ($s['username'] !== '') {
                if (preg_match('/^250[ -]AUTH[ =][^\r\n]*\bPLAIN\b/mi', $caps)) {
                    self::command($fp, 'AUTH PLAIN ' . base64_encode("\0" . $s['username'] . "\0" . $s['password']), [235], 'the sign-in');
                } else {
                    self::command($fp, 'AUTH LOGIN', [334], 'the sign-in');
                    self::command($fp, base64_encode($s['username']), [334], 'the sign-in');
                    self::command($fp, base64_encode($s['password']), [235], 'the sign-in');
                }
            }
            self::command($fp, 'MAIL FROM:<' . $from . '>', [250], 'the sender address');
            self::command($fp, 'RCPT TO:<' . $to . '>', [250, 251], 'the recipient');
            self::command($fp, 'DATA', [354]);
            $data = str_replace("\n", "\r\n", preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", rtrim($message))));
            self::command($fp, $data . "\r\n.", [250], 'the message');
            @fwrite($fp, "QUIT\r\n");
        } finally {
            @fclose($fp);
        }
    }

    /** Sends one command; secrets never appear in error messages (only $what does). */
    private static function command($fp, string $line, array $ok, string $what = ''): string
    {
        if (@fwrite($fp, $line . "\r\n") === false) {
            throw new RuntimeException('The mail server closed the connection.');
        }
        return self::expect($fp, $ok, $what !== '' ? $what : strtok($line, ' '));
    }

    private static function expect($fp, array $ok, string $what): string
    {
        $reply = '';
        while (($line = fgets($fp, 2048)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        if (!in_array((int) substr($reply, 0, 3), $ok, true)) {
            $meta = stream_get_meta_data($fp);
            $why = $reply === '' ? (!empty($meta['timed_out']) ? 'no answer (timed out)' : 'connection closed') : trim((string) preg_replace('/\s+/', ' ', $reply));
            throw new RuntimeException('The mail server refused ' . $what . ': ' . mb_substr($why, 0, 220));
        }
        return $reply;
    }
}
