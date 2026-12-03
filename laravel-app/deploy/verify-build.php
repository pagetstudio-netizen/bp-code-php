<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $build = realpath(dirname(__DIR__) . '/public/build');
    if ($build === false) {
        throw new RuntimeException('The public/build directory is missing.');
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
    echo "Vite manifest and compiled CSS/JS verified.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Build check failed: " . $exception->getMessage() . "\n");
    exit(1);
}
