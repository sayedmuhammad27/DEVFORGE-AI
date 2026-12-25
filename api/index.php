<?php

// Vercel serverless entrypoint for Laravel 12.
// Ensures writable temp directories exist because the deployment filesystem is read-only outside /tmp.
$tmp = '/tmp/devforge';
foreach ([
    $tmp,
    $tmp.'/bootstrap/cache',
    $tmp.'/storage/framework/cache/data',
    $tmp.'/storage/framework/sessions',
    $tmp.'/storage/framework/views',
    $tmp.'/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}

$_ENV['APP_CONFIG_CACHE'] = $tmp.'/bootstrap/cache/config.php';
$_ENV['APP_ROUTES_CACHE'] = $tmp.'/bootstrap/cache/routes-v7.php';
$_ENV['APP_EVENTS_CACHE'] = $tmp.'/bootstrap/cache/events.php';
$_ENV['APP_PACKAGES_CACHE'] = $tmp.'/bootstrap/cache/packages.php';
$_ENV['APP_SERVICES_CACHE'] = $tmp.'/bootstrap/cache/services.php';
$_ENV['VIEW_COMPILED_PATH'] = $tmp.'/storage/framework/views';
$_ENV['LARAVEL_STORAGE_PATH'] = $tmp.'/storage';

// Normalize SCRIPT_NAME so Symfony HttpFoundation does not strip '/api' as baseUrl on vercel-php.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__.'/../public/index.php';
