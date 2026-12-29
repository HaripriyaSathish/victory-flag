<?php
declare(strict_types=1);
/**
 * Serves the built website (created by "npm run build"), plus the pages for search engines and AI crawlers.
 * All text comes from the database and is written into the HTML, so it can be read without JavaScript.
 */
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/content.php';
require __DIR__ . '/../src/seo.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$send = function (string $type, string $body): never {
    header("Content-Type: $type; charset=utf-8");
    exit($body);
};

try {
    $files = [
        '/robots.txt' => fn() => $send('text/plain', robots_text()),
        '/sitemap.xml' => fn() => $send('application/xml', sitemap_xml()),
        '/llms.txt' => fn() => $send('text/plain', llms_text(site_content())),
        '/.well-known/security.txt' => fn() => $send('text/plain', security_text()),
    ];
    if (isset($files[$path])) {
        security_headers();
        $files[$path]();
    }
    if (!in_array($path, ['/', '/index.php', '/index.html'], true)) {
        security_headers();
        http_response_code(404);
        $send('text/html', '<!doctype html><html lang="en"><meta name="viewport" content="width=device-width"><title>Page not found</title><p>Page not found. <a href="/">Go to the home page</a></p></html>');
    }

    $template = __DIR__ . '/index.html';
    if (!is_file($template)) {
        header('Location: /admin/');
        exit;
    }
    $content = site_content();
    $s = $content['settings'];
    $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
    $script = "document.documentElement.className='js'";
    security_headers("'sha256-" . base64_encode(hash('sha256', $script, true)) . "'");

    $html = (string) file_get_contents($template);
    $values = ['title' => $s['meta_title'], 'description' => $s['meta_description'], 'keywords' => $s['meta_keywords'] ?? ''];
    $html = preg_replace_callback('~<title>.*?</title>~s', fn() => '<title>' . e($values['title']) . '</title>', $html);
    foreach (['description' => 'description', 'keywords' => 'keywords', 'og:title' => 'title', 'og:description' => 'description'] as $name => $key) {
        $html = preg_replace_callback('~(<meta (?:name|property)="' . $name . '" content=")[^"]*~', fn($m) => $m[1] . e($values[$key]), $html);
    }
    $html = preg_replace_callback('~(<link rel="icon" href=")[^"]*~', fn($m) => $m[1] . '/' . e($s['favicon']), $html);
    $html = strtr($html, [
        '</head>' => "<script>$script</script>"
            . '<link rel="canonical" href="' . e(base_url()) . '/"><meta property="og:url" content="' . e(base_url()) . '/"><meta property="og:image" content="' . e(base_url() . '/' . $s['logo']) . '">'
            . '<script type="application/ld+json">' . json_encode(structured_data($content), $flags | JSON_UNESCAPED_SLASHES) . '</script></head>',
        '<div id="root"></div>' => '<div id="root">' . prerender($content) . '</div>',
        '<!--content-->' => '<script id="site-content" type="application/json">' . json_encode($content, $flags) . '</script>',
    ]);
    $send('text/html', $html);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(503);
    header('Retry-After: 300');
    $send('text/html', '<!doctype html><html lang="en"><meta name="viewport" content="width=device-width"><title>Back soon</title><p>The website is not available right now. Please try again in a few minutes.</p></html>');
}
