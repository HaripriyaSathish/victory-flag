<?php
/**
 * For PHP's built-in server only: php -S localhost:8000 -t backend/public backend/router.php
 * On a live server .htaccess does the same job.
 */
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = $_SERVER['DOCUMENT_ROOT'] . $path;
$hidden = preg_match('~/\.|\.\.~', $path) || in_array($path, ['/', '/index.html'], true);
if (!$hidden && (is_file($file) || is_file(rtrim($file, '/') . '/index.php'))) {
    return false;
}
require __DIR__ . '/public/index.php';
