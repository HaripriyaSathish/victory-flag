<?php
declare(strict_types=1);

/** Small SMTP client in core PHP: SSL, STARTTLS and AUTH LOGIN / PLAIN. */
final class Smtp
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private string $host,
        private int $port,
        private string $encryption, // 'tls' (STARTTLS), 'ssl' or 'none'
        private string $username = '',
        private string $password = '',
        private int $timeout = 12
    ) {
    }

    public function send(string $fromEmail, string $fromName, string $to, string $subject, string $text, string $html, string $replyTo = ''): void
    {
        foreach ([$fromEmail, $to, $replyTo] as $address) {
            if ($address !== '' && !filter_var($address, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email address: ' . $address);
            }
        }
        $this->connect();
        try {
            $this->command("MAIL FROM:<$fromEmail>", [250]);
            $this->command("RCPT TO:<$to>", [250, 251]);
            $this->command('DATA', [354]);
            $data = $this->message($fromEmail, $fromName, $to, $subject, $text, $html, $replyTo);
            $this->command(preg_replace('/^\./m', '..', $data) . "\r\n.", [250]);
            fwrite($this->socket, "QUIT\r\n");
        } finally {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    private function connect(): void
    {
        $scheme = $this->encryption === 'ssl' ? 'ssl' : 'tcp';
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $this->host]]);
        $socket = @stream_socket_client("$scheme://{$this->host}:{$this->port}", $code, $error, $this->timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new RuntimeException("Could not connect to {$this->host}:{$this->port}" . ($error ? " ($error)" : ''));
        }
        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;
        $this->expect([220]);
        $features = $this->command('EHLO victoryflag.local', [250]);

        if ($this->encryption === 'tls') {
            $this->command('STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('The secure TLS connection could not be started.');
            }
            $features = $this->command('EHLO victoryflag.local', [250]);
        }
        if ($this->username !== '') {
            if (preg_match('/^250[ -]AUTH.*\bLOGIN\b/mi', $features)) {
                $this->command('AUTH LOGIN', [334]);
                $this->command(base64_encode($this->username), [334]);
                $this->command(base64_encode($this->password), [235], 'Login was refused. Check the email address and password.');
            } else {
                $this->command('AUTH PLAIN ' . base64_encode("\0{$this->username}\0{$this->password}"), [235], 'Login was refused. Check the email address and password.');
            }
        }
    }

    private function command(string $line, array $codes, string $friendlyError = ''): string
    {
        fwrite($this->socket, $line . "\r\n");
        return $this->expect($codes, $friendlyError);
    }

    private function expect(array $codes, string $friendlyError = ''): string
    {
        $reply = '';
        while (($line = fgets($this->socket, 1024)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if (!in_array((int) substr($reply, 0, 3), $codes, true)) {
            throw new RuntimeException($friendlyError ?: 'Mail server replied: ' . (trim($reply) ?: 'no response'));
        }
        return $reply;
    }

    private static function header(string $value): string
    {
        $value = trim(preg_replace('/[\r\n\0]+/', ' ', $value));
        return preg_match('/^[\x20-\x7E]*$/', $value) ? $value : mb_encode_mimeheader($value, 'UTF-8', 'B', "\r\n");
    }

    private function message(string $from, string $name, string $to, string $subject, string $text, string $html, string $replyTo): string
    {
        $boundary = 'vf_' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($from, '@'), 1);
        $displayName = self::header($name);
        if (!str_starts_with($displayName, '=?')) {
            $displayName = '"' . addcslashes($displayName, '"\\') . '"';
        }
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            "From: $displayName <$from>",
            "To: <$to>",
            'Subject: ' . self::header($subject),
            'Message-ID: <' . bin2hex(random_bytes(16)) . "@$domain>",
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"$boundary\"",
        ];
        if ($replyTo !== '') {
            $headers[] = "Reply-To: <$replyTo>";
        }
        $part = fn(string $type, string $body) => "--$boundary\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body));
        return implode("\r\n", $headers) . "\r\n\r\n" . $part('text/plain', $text) . $part('text/html', $html) . "--$boundary--";
    }
}
