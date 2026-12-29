<?php
/**
 * Copies the website content from the local MySQL database to the Neon (PostgreSQL) test database.
 * Run from the project folder:  php -d extension=pdo_pgsql database/copy-to-neon.php
 *
 * Page content and settings in Neon are replaced. The Neon admin login and its contact messages are kept.
 * Visitors' messages, login attempts, two-step keys and the email password are never copied.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../backend/src/bootstrap.php';

$file = __DIR__ . '/../backend/.env.render';
$url = is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW)['DATABASE_URL'] ?? '') : '';
if ($url === '') {
    exit("Put DATABASE_URL=\"postgresql://...\" in backend/.env.render first.\n");
}
if (!in_array('pgsql', PDO::getAvailableDrivers(), true)) {
    exit("PostgreSQL support is off. Run: php -d extension=pdo_pgsql database/copy-to-neon.php\n");
}
// XAMPP has an older PostgreSQL client, which needs Neon's endpoint name and does not know channel_binding.
[$dsn, $user, $password] = postgres_dsn($url);
$dsn = preg_replace('/;channel_binding=\w+/', '', $dsn) . ';options=endpoint=' . explode('.', (string) parse_url($url, PHP_URL_HOST))[0];
$neon = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::PGSQL_ATTR_DISABLE_PREPARES => true]);

$neon->beginTransaction();
$neon->exec((string) file_get_contents(__DIR__ . '/postgres_tables.sql'));
$tables = ['settings', 'sections', 'nav_links', 'hero_features', 'highlights', 'mission_cards', 'services', 'process_steps', 'why_cards', 'faqs', 'social_links', 'floating_buttons'];
if (!$neon->query('SELECT COUNT(*) FROM admins')->fetchColumn()) {
    $tables[] = 'admins';
}
foreach ($tables as $table) {
    $rows = q("SELECT * FROM $table")->fetchAll();
    $neon->exec("DELETE FROM $table");
    if ($table === 'settings') {
        foreach ($rows as &$row) {
            $row['setting_value'] = match ($row['setting_key']) {
                'smtp_password' => '',
                'smtp_enabled', 'autoreply_enabled' => '0',
                default => $row['setting_value'],
            };
        }
        unset($row);
    }
    if ($rows) {
        // All rows of a table go in one statement, because every trip to Neon takes time.
        $one = '(' . implode(', ', array_fill(0, count($rows[0]), '?')) . ')';
        $neon->prepare("INSERT INTO $table (" . implode(', ', array_keys($rows[0])) . ') VALUES ' . implode(', ', array_fill(0, count($rows), $one)))
            ->execute(array_merge(...array_map('array_values', $rows)));
    }
    if ($table !== 'settings') {
        $neon->exec("SELECT setval(pg_get_serial_sequence('$table', 'id'), COALESCE((SELECT MAX(id) FROM $table), 0) + 1, false)");
    }
    echo str_pad($table, 18), count($rows), " rows\n";
}
$neon->commit();
echo "Done. The content is in Neon.\n";
