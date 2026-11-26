<?php

declare(strict_types=1);

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$assetPath = ltrim($requestPath, '/');

// This imported site uses both /public/... and /... URLs for its existing
// assets. Resolve both forms inside the public directory only.
if (str_starts_with($assetPath, 'public/')) {
    $assetPath = substr($assetPath, strlen('public/'));
}

$publicRoot = realpath(__DIR__);
$assetFile = realpath(__DIR__.'/'.$assetPath);

if (
    $publicRoot !== false
    && $assetFile !== false
    && str_starts_with($assetFile, $publicRoot.DIRECTORY_SEPARATOR)
    && is_file($assetFile)
) {
    header('Content-Type: '.(mime_content_type($assetFile) ?: 'application/octet-stream'));
    header('Content-Length: '.(string) filesize($assetFile));
    readfile($assetFile);
    return true;
}

require dirname(__DIR__).'/index.php';
