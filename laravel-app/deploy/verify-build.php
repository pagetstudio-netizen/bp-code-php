<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    if (file_exists(dirname(__DIR__) . '/public/hot')) {
        throw new RuntimeException('public/hot must not point production at a development Vite server.');
    }
    $build = realpath(dirname(__DIR__) . '/public/build');
    if ($build === false) {
        throw new RuntimeException('The public/build directory is missing.');
    }
    if (!is_file($build . '/manifest.json')) {
        throw new RuntimeException('The Vite manifest is missing.');
    }
    $manifest = json_decode(
        file_get_contents($build . '/manifest.json') ?: '',
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    foreach (['resources/css/app.css', 'resources/js/app.js'] as $entry) {
        $file = $manifest[$entry]['file'] ?? null;
        $resolved = is_string($file) ? realpath($build . '/' . $file) : false;
        if (!$resolved || !str_starts_with($resolved, $build . DIRECTORY_SEPARATOR) || !is_file($resolved)) {
            throw new RuntimeException('Missing compiled entry: ' . $entry);
        }
    }
    foreach ($manifest as $entry) {
        if (!is_array($entry) || !isset($entry['file'])) {
            throw new RuntimeException('Invalid manifest entry.');
        }
        foreach (array_merge([$entry['file']], $entry['css'] ?? [], $entry['assets'] ?? []) as $file) {
            $resolved = is_string($file) ? realpath($build . '/' . $file) : false;
            if (!$resolved || !str_starts_with($resolved, $build . DIRECTORY_SEPARATOR)
                || !is_file($resolved) || filesize($resolved) === 0) {
                throw new RuntimeException('A compiled asset is missing, empty or outside the build directory.');
            }
        }
        foreach (array_merge($entry['imports'] ?? [], $entry['dynamicImports'] ?? []) as $import) {
            if (!isset($manifest[$import])) {
                throw new RuntimeException('An imported chunk is missing from the manifest.');
            }
        }
    }
    echo "Vite manifest and compiled CSS/JS verified.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Build check failed: " . $exception->getMessage() . "\n");
    exit(1);
}
