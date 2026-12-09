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

if ($path !== '/' && $path !== '/up' && !str_starts_with($path, '/api/')) {
    $newUri = '/api' . ($uri === '' ? '/' : $uri);
    $_SERVER['REQUEST_URI'] = $newUri;
    $_SERVER['PATH_INFO'] = '/api' . $path;
    $_SERVER['ORIG_PATH_INFO'] = '/api' . $path;
}

require __DIR__ . '/../public/index.php';
