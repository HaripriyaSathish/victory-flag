<?php
declare(strict_types=1);

const APP_ROOT = __DIR__ . '/..';
const UPLOAD_DIR = APP_ROOT . '/public/uploads';

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Dubai');

function env(string $key, string $default = ''): string
{
    static $file = null;
    $fromSystem = getenv($key);
    if ($fromSystem !== false) {
        return $fromSystem;
    }
    if ($file === null) {
        $path = APP_ROOT . '/.env';
        $file = is_file($path) ? (parse_ini_file($path, false, INI_SCANNER_RAW) ?: []) : [];
    }
    return (string) ($file[$key] ?? $default);
}

/** MySQL by default. When DATABASE_URL is set (the Render test site), PostgreSQL is used instead. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (env('DATABASE_URL') !== '') {
            [$dsn, $user, $password] = postgres_dsn(env('DATABASE_URL'));
            // Neon's connection pooler does not keep prepared statements between queries.
            $pdo = new PDO($dsn, $user, $password, $options + [PDO::PGSQL_ATTR_DISABLE_PREPARES => true]);
        } else {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'), env('DB_NAME', 'victory_flag')),
                env('DB_USER', 'root'),
                env('DB_PASS'),
                $options
            );
        }
    }
    return $pdo;
}

/** Turns postgresql://user:password@host/name?options into what PDO needs. */
function postgres_dsn(string $url): array
{
    $parts = parse_url(trim($url));
    parse_str($parts['query'] ?? '', $query);
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $parts['host'] ?? '', $parts['port'] ?? 5432, trim($parts['path'] ?? '', '/'));
    foreach ($query as $name => $value) {
        $dsn .= ";$name=$value";
    }
    return [$dsn, rawurldecode($parts['user'] ?? ''), rawurldecode($parts['pass'] ?? '')];
}

/** Run a prepared statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = q('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    return (string) (settings()[$key] ?? $default);
}

function save_setting(string $key, string $value): void
{
    $update = env('DATABASE_URL') !== '' ? 'ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value' : 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)';
    q("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) $update", [$key, $value]);
}

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

/** $script adds one more allowed script source, such as the hash of an inline script. */
function security_headers(string $script = ''): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-site');
    header("Content-Security-Policy: default-src 'self'; script-src " . trim("'self' $script") . "; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'" . (is_https() ? '; upgrade-insecure-requests' : ''));
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Links may be anchors, site paths, web addresses, mailto: or tel: - never javascript: */
function is_safe_link(string $url): bool
{
    return $url === '' || (bool) preg_match('~^(#[\w-]*|/(?!/)\S*|https?://\S+|mailto:\S+|tel:[+\d\s(){}a-z-]+)$~i', $url);
}

/* ---- The SMTP password is stored encrypted, using a key kept outside the database ---- */
function app_key(): string
{
    // Render deletes saved files on every restart, so there the key is made from the secret database address.
    if (env('DATABASE_URL') !== '') {
        return hash('sha256', 'victory-flag|' . env('DATABASE_URL'), true);
    }
    $path = APP_ROOT . '/storage/app.key';
    if (!is_file($path)) {
        file_put_contents($path, base64_encode(random_bytes(32)), LOCK_EX);
    }
    return base64_decode((string) file_get_contents($path));
}

function encrypt_secret(string $plain): string
{
    $iv = random_bytes(12);
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_secret(string $stored): string
{
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) < 28) {
        return '';
    }
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? '' : $plain;
}
