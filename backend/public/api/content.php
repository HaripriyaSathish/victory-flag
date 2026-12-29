<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';
require __DIR__ . '/../../src/content.php';
security_headers();

try {
    json_response(site_content());
} catch (Throwable $error) {
    error_log((string) $error);
    json_response(['error' => 'Content is not available. Check the database settings in backend/.env.'], 500);
}
