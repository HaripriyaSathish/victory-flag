<?php
declare(strict_types=1);

/** Sends email through Brevo's website address (HTTPS), because Render's free plan blocks normal email ports. */
final class Brevo
{
    public function __construct(
        private string $apiKey,
        private string $url = 'https://api.brevo.com/v3/smtp/email',
        private int $timeout = 12
    ) {
    }

    public function send(string $fromEmail, string $fromName, string $to, string $subject, string $html, string $replyTo = ''): void
    {
        foreach ([$fromEmail, $to, $replyTo] as $address) {
            if ($address !== '' && !filter_var($address, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email address: ' . $address);
            }
        }
        $sender = ['email' => $fromEmail];
        if ($fromName !== '') {
            $sender['name'] = mb_substr($fromName, 0, 70); // Brevo's limit.
        }
        $email = ['sender' => $sender, 'to' => [['email' => $to]], 'subject' => $subject, 'htmlContent' => $html];
        if ($replyTo !== '') {
            $email['replyTo'] = ['email' => $replyTo];
        }
        $request = curl_init($this->url);
        curl_setopt_array($request, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($email, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            CURLOPT_HTTPHEADER => ['api-key: ' . $this->apiKey, 'Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT => $this->timeout,
        ]);
        $body = curl_exec($request);
        if ($body === false) {
            throw new RuntimeException('Could not connect to Brevo (' . curl_error($request) . ')');
        }
        $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
        if ($status < 200 || $status > 299) {
            $reply = json_decode($body, true);
            $reason = is_string($reply['message'] ?? null) ? $reply['message'] : 'no reason given';
            throw new RuntimeException("Brevo replied: $reason ($status)");
        }
    }
}
