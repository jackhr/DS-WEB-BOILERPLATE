<?php

declare(strict_types=1);

use Core\Env;

/*
 * Site settings. Values that differ per server (or are secret) come from .env; see .env.example.
 * This file is committed: never put a password or key here.
 */

$env = Env::get('APP_ENV', 'production');
if (!in_array($env, ['production', 'staging', 'local'], true)) {
    throw new RuntimeException('APP_ENV must be production, staging or local');
}

return [
    'app' => [
        'name' => 'Site Name',                       // shown in the admin and page titles
        'env' => $env,
        'url' => rtrim((string) Env::get('APP_URL', ''), '/'),
        'timezone' => 'America/Antigua',
    ],

    'db' => [
        'host' => Env::get('DB_HOST', 'localhost'),
        'port' => (int) Env::get('DB_PORT', '3306'),
        'name' => Env::get('DB_NAME', ''),
        'user' => Env::get('DB_USER', ''),
        'password' => Env::get('DB_PASSWORD', ''),
    ],

    'session' => [
        'name' => 'site_admin',                      // e.g. <repo>_admin
        'idle_seconds' => 8 * 3600,
    ],

    // Site-specific settings go below, e.g. image widths for Core\Uploads::saveImage():
    // 'photos' => ['widths' => [1500, 2000, 3000], 'max_bytes' => 25 * 1024 * 1024],
];
