<?php
declare(strict_types=1);

/** Two-step login codes for authenticator apps (RFC 6238: SHA-1, 6 digits, 30 seconds). */
const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function totp_new_secret(): string
{
    $secret = '';
    foreach (str_split(random_bytes(32)) as $byte) {
        $secret .= BASE32[ord($byte) & 31];
    }
    return $secret;
}

function totp_code(string $secret, int $step): string
{
    $bits = '';
    foreach (str_split($secret) as $char) {
        $bits .= str_pad(decbin((int) strpos(BASE32, $char)), 5, '0', STR_PAD_LEFT);
    }
    $key = '';
    foreach (str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8) as $byte) {
        $key .= chr((int) bindec($byte));
    }
    $hash = hash_hmac('sha1', pack('J', $step), $key, true);
    $offset = ord($hash[19]) & 15;
    $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
    return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Returns the matching time step, or 0. A code cannot be used twice. */
function totp_check(string $secret, string $code, int $lastStep = 0): int
{
    $code = (string) preg_replace('/\s/', '', $code);
    $now = intdiv(time(), 30);
    for ($step = $now - 1; $step <= $now + 1; $step++) {
        if ($step > $lastStep && hash_equals(totp_code($secret, $step), $code)) {
            return $step;
        }
    }
    return 0;
}
