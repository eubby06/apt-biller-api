<?php

$dirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH);

// Vercel's api/index.php runtime strips the leading /api prefix from incoming requests.
// Restore it for every path except root (/) and health check (/up).
if ($path !== '/' && $path !== '/up' && !str_starts_with($path, '/api/')) {
    $_SERVER['REQUEST_URI'] = '/api' . ($uri === '' ? '/' : $uri);
}

require __DIR__ . '/../public/index.php';
