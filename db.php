<?php

declare(strict_types=1);

function appConfig(): array
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/config.php';
        if (!date_default_timezone_set($config['timezone'])) {
            throw new RuntimeException('APP_TIMEZONE không hợp lệ.');
        }
    }

    return $config;
}

function db(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = appConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        $config['db_port'],
        $config['db_name']
    );

    try {
        $connection = new PDO(
            $dsn,
            $config['db_user'],
            $config['db_password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (Throwable $exception) {
        throw new RuntimeException(
            'Không thể kết nối MySQL. Hãy chạy database/schema.sql và cấu hình biến môi trường.',
            0,
            $exception
        );
    }

    return $connection;
}
