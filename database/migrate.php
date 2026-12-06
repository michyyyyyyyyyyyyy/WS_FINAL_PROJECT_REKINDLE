<?php
declare(strict_types=1);

if (!defined('REKINDLE_ROOT')) {
    define('REKINDLE_ROOT', dirname(__DIR__));
}

require_once REKINDLE_ROOT . '/config/database.php';
require_once REKINDLE_ROOT . '/includes/database.php';

/**
 * Apply the item-management schema.
 * This runner never drops tables or deletes existing rows.
 */
function rekindleMigrate(): void
{
    $path = REKINDLE_ROOT . '/database/migrations/001_item_management.sql';
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Migration file is missing.');
    }

    $withoutComments = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = explode(';', $withoutComments ?? $sql);
    $pdo = rekindleServerPdo();

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    try {
        rekindleMigrate();
        $config = rekindleDatabaseConfig();
        fwrite(STDOUT, 'Migration applied to database "' . $config['name'] . '".' . PHP_EOL);
    } catch (Throwable $exception) {
        fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }
}
