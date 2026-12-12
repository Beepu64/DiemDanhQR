<?php

declare(strict_types=1);

$envPath = __DIR__ . '/.env';
if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = trim($value, "'\"");
        }
    }
}

return [
    'app_env' => strtolower(getenv('APP_ENV') ?: $_ENV['APP_ENV'] ?? 'development'),
    'db_host' => getenv('DB_HOST') ?: $_ENV['DB_HOST'] ?? '127.0.0.1',
    'db_port' => getenv('DB_PORT') ?: $_ENV['DB_PORT'] ?? '3306',
    'db_name' => getenv('DB_NAME') ?: $_ENV['DB_NAME'] ?? 'diemdanh_qr_v2',
    'db_user' => getenv('DB_USER') ?: $_ENV['DB_USER'] ?? 'root',
    'db_password' => getenv('DB_PASSWORD') ?: $_ENV['DB_PASSWORD'] ?? '',
    'timezone' => getenv('APP_TIMEZONE') ?: $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh',
];
