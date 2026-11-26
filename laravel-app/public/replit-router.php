<?php

declare(strict_types=1);

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';

if ($requestPath === '/favicon.ico') {
    http_response_code(204);
    return true;
}

$assetPath = ltrim($requestPath, '/');

// This imported site uses both /public/... and /... URLs for its existing
// assets. Resolve both forms inside the public directory only.
if (str_starts_with($assetPath, 'public/')) {
    $assetPath = substr($assetPath, strlen('public/'));
}

$assetAliases = [
    'static/layui.js' => 'public/site/layui/layui.js',
    'static/jquery-3.5.1.min.js' => 'admin/app-assets/js/core/libraries/jquery.min.js',
];
$assetPath = $assetAliases[$assetPath] ?? $assetPath;

$publicRoot = realpath(__DIR__);
$assetFile = realpath(__DIR__.'/'.$assetPath);

if (
    $publicRoot !== false
    && $assetFile !== false
    && str_starts_with($assetFile, $publicRoot.DIRECTORY_SEPARATOR)
    && is_file($assetFile)
) {
    $extension = strtolower(pathinfo($assetFile, PATHINFO_EXTENSION));
    $mimeTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'mp4' => 'video/mp4',
    ];

    header('Content-Type: '.($mimeTypes[$extension] ?? mime_content_type($assetFile) ?: 'application/octet-stream'));
    header('Content-Length: '.(string) filesize($assetFile));
    readfile($assetFile);
    return true;
}

require dirname(__DIR__).'/index.php';
