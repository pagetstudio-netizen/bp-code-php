<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$errors = [];
if (!app()->environment('production')) {
    $errors[] = 'Set APP_ENV=production on the server.';
}
if (config('app.debug')) {
    $errors[] = 'Set APP_DEBUG=false on the server.';
}
if (!filled(config('app.key'))) {
    $errors[] = 'Configure a stable APP_KEY or transfer the existing SESSION_SECRET privately.';
} else {
    try {
        app('encrypter');
    } catch (Throwable $exception) {
        $errors[] = 'The encryption key is invalid for the configured cipher.';
    }
}
$url = parse_url((string) config('app.url'));
if (!is_array($url) || ($url['scheme'] ?? '') !== 'https'
    || empty($url['host']) || in_array($url['host'], ['localhost', 'example.com', '127.0.0.1'], true)) {
    $errors[] = 'Set APP_URL to the real HTTPS domain, not the example URL.';
}
if (!config('session.secure')) {
    $errors[] = 'Set SESSION_SECURE_COOKIE=true and enable HTTPS.';
}
if (config('session.driver') !== 'file') {
    $errors[] = 'This deployment profile expects SESSION_DRIVER=file.';
}
$cookieDomain = config('session.domain');
if ($cookieDomain && isset($url['host'])) {
    $domain = ltrim((string) $cookieDomain, '.');
    if ($url['host'] !== $domain && !str_ends_with($url['host'], '.' . $domain)) {
        $errors[] = 'SESSION_DOMAIN does not match APP_URL; normally leave SESSION_DOMAIN=null.';
    }
}
foreach (['storage/framework/sessions', 'storage/framework/views', 'storage/framework/cache/data', 'storage/logs', 'bootstrap/cache'] as $directory) {
    if (!is_writable(base_path($directory))) {
        $errors[] = 'Directory must be writable by the subscription PHP user: ' . $directory;
    }
}
if (config('database.default') !== 'pgsql') {
    $errors[] = 'Keep DB_CONNECTION=pgsql for the existing PostgreSQL/Supabase application.';
}
if (!config('database.connections.pgsql.url')) {
    $errors[] = 'Keep the existing SUPABASE_DATABASE_URL configured privately.';
}
if (config('cache.default') !== 'file' || config('queue.default') !== 'sync') {
    $errors[] = 'This deployment profile expects CACHE_DRIVER=file and QUEUE_CONNECTION=sync.';
}
if (config('session.same_site') !== 'lax') {
    $errors[] = 'Set SESSION_SAME_SITE=lax on the Plesk domain.';
}
if (!config('admin.primary_login.enabled')) {
    $errors[] = 'Configure the four private ADMIN_LOGIN_* values for the existing administrator.';
}
foreach (config('ppaypros.countries', []) as $country => $credentials) {
    foreach (['mch_no', 'app_id', 'private_key'] as $field) {
        if (empty($credentials[$field])) {
            $errors[] = "Payment credentials are incomplete for {$country}.";
            break;
        }
    }
}
if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, "Configuration: $error\n");
    }
    exit(1);
}
if (in_array('--config-only', $argv, true)) {
    echo "Configuration verified without a database connection or payment call.\n";
    exit(0);
}
try {
    // Read-only connectivity check. No migration, seed or provider call here.
    \Illuminate\Support\Facades\DB::connection()->getPdo();
} catch (Throwable $exception) {
    fwrite(STDERR, "PostgreSQL connection failed. Check the server credentials, SSL and network access privately.\n");
    exit(1);
}
if (in_array('--schema', $argv, true)) {
    try {
        foreach (['users', 'admins', 'settings', 'packages', 'deposits', 'withdrawals'] as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
                fwrite(STDERR, "Application table missing: $table. Review migrations and the selected database before reopening.\n");
                exit(1);
            }
        }
    } catch (Throwable $exception) {
        fwrite(STDERR, "The application schema could not be checked. Review the database permissions privately.\n");
        exit(1);
    }
}
echo "Production configuration, writable directories and PostgreSQL connectivity verified.\n";
