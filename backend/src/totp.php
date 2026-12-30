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

/** The link an authenticator app reads from the QR code (always fits the 106 bytes totp_qr_grid allows). */
function totp_uri(string $secret, string $username): string
{
    return 'otpauth://totp/Victory%20Flag:' . substr($username, 0, 14) . "?secret=$secret&issuer=Victory%20Flag";
}

/** QR code version 5, error correction L, mask 0. Made here so the key is never sent to another website. */
function totp_qr_grid(string $text): array
{
    if (strlen($text) > 106) {
        throw new InvalidArgumentException('Text is too long for the QR code.');
    }
    // Data: byte mode, length, text, end mark, then padding up to 108 bytes.
    $bits = '0100' . sprintf('%08b', strlen($text));
    foreach (str_split($text) as $char) {
        $bits .= sprintf('%08b', ord($char));
    }
    $data = array_map('bindec', str_split($bits . '0000', 8));
    for ($pad = 0xEC; count($data) < 108; $pad ^= 0xEC ^ 0x11) {
        $data[] = $pad;
    }

    // 26 Reed-Solomon error correction bytes.
    $multiply = function (int $a, int $b): int {
        for ($result = 0; $b; $b >>= 1) {
            $result ^= $b & 1 ? $a : 0;
            $a = $a << 1 ^ ($a & 128 ? 0x11D : 0);
        }
        return $result;
    };
    $generator = [1];
    for ($i = 0, $root = 1; $i < 26; $i++, $root = $multiply($root, 2)) {
        $next = [...$generator, 0];
        foreach ($generator as $k => $value) {
            $next[$k + 1] ^= $multiply($value, $root);
        }
        $generator = $next;
    }
    $rest = [...$data, ...array_fill(0, 26, 0)];
    for ($i = 0; $i < 108; $i++) {
        $factor = $rest[$i];
        foreach ($generator as $k => $value) {
            $rest[$i + $k] ^= $multiply($value, $factor);
        }
    }
    $bits = '';
    foreach ([...$data, ...array_slice($rest, 108)] as $byte) {
        $bits .= sprintf('%08b', $byte);
    }

    // Fixed patterns: timing lines, three corner squares, one small square.
    $size = 37;
    $grid = array_fill(0, $size, array_fill(0, $size, null));
    for ($i = 0; $i < $size; $i++) {
        $grid[6][$i] = $grid[$i][6] = 1 - $i % 2;
    }
    foreach ([[3, 3, 4], [3, 33, 4], [33, 3, 4], [30, 30, 2]] as [$row, $col, $radius]) {
        for ($y = -$radius; $y <= $radius; $y++) {
            for ($x = -$radius; $x <= $radius; $x++) {
                if (isset($grid[$row + $y]) && $col + $x >= 0 && $col + $x < $size) {
                    $ring = max(abs($y), abs($x));
                    $grid[$row + $y][$col + $x] = (int) ($radius === 4 ? $ring !== 2 && $ring !== 4 : $ring !== 1);
                }
            }
        }
    }
    // Format information for level L with mask 0, written twice.
    foreach (str_split('111011111000100') as $i => $bit) {
        $grid[$i < 8 ? 8 : ($i === 8 ? 7 : 14 - $i)][$i < 6 ? $i : ($i === 6 ? 7 : 8)] = (int) $bit;
        $grid[$i < 7 ? 36 - $i : 8][$i < 7 ? 8 : 22 + $i] = (int) $bit;
    }
    $grid[29][8] = 1;

    // Data runs up and down in pairs of columns, from the right.
    $n = 0;
    $up = true;
    for ($right = 36; $right > 0; $right -= 2, $up = !$up) {
        $right -= $right === 6 ? 1 : 0;
        for ($i = 0; $i < $size; $i++) {
            $row = $up ? 36 - $i : $i;
            foreach ([$right, $right - 1] as $col) {
                if ($grid[$row][$col] === null) {
                    $grid[$row][$col] = (int) ($bits[$n++] ?? 0) ^ (int) (($row + $col) % 2 === 0);
                }
            }
        }
    }
    return $grid;
}

function totp_qr_svg(string $text): string
{
    $path = '';
    foreach (totp_qr_grid($text) as $y => $row) {
        foreach ($row as $x => $dark) {
            $path .= $dark ? 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z' : '';
        }
    }
    return '<svg class="setup-qr" viewBox="0 0 45 45" role="img" aria-label="QR code for your authenticator app" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h45v45H0z"/><path d="' . $path . '"/></svg>';
}
