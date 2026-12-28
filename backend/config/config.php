<?php
declare(strict_types=1);

// Copy local.example.php to local.php to override without changing source files.
$config = [
    'db_host' => getenv('GB_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('GB_DB_PORT') ?: '3306',
    'db_name' => getenv('GB_DB_NAME') ?: 'gearbyte_store',
    'db_user' => getenv('GB_DB_USER') ?: 'root',
    'db_password' => getenv('GB_DB_PASSWORD') !== false ? getenv('GB_DB_PASSWORD') : '',
    'base_path' => getenv('GB_BASE_PATH') !== false ? getenv('GB_BASE_PATH') : null,
    'storage_path' => getenv('GB_STORAGE_PATH') ?: dirname(__DIR__) . '/storage',
    'session_name' => 'GEARBYTE_STORE',
    'idle_timeout' => 1800,
];
if (is_file(__DIR__ . '/local.php')) {
    $config = array_replace($config, require __DIR__ . '/local.php');
}
return $config;
