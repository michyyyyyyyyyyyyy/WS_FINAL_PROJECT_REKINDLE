<?php
declare(strict_types=1);

function rekindleConfig(): array
{
    static $config = null;
    if ($config === null) {
        require_once REKINDLE_ROOT . '/config/database.php';
        $config = rekindleDatabaseConfig();
    }

    return $config;
}

function rekindlePdo(?string $databaseName = null): PDO
{
    $config = rekindleConfig();
    $name = $databaseName ?? (string) $config['name'];
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $name
    );

    return new PDO($dsn, (string) $config['user'], (string) $config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function rekindleServerPdo(): PDO
{
    $config = rekindleConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;charset=utf8mb4',
        $config['host'],
        $config['port']
    );

    return new PDO($dsn, (string) $config['user'], (string) $config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function db(): PDO
{
    static $pdo = null;
    if (!$pdo instanceof PDO) {
        $pdo = rekindlePdo();
    }

    return $pdo;
}
