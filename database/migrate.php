<?php
declare(strict_types=1);

if (!defined('REKINDLE_ROOT')) {
    define('REKINDLE_ROOT', dirname(__DIR__));
}

require_once REKINDLE_ROOT . '/config/database.php';
require_once REKINDLE_ROOT . '/includes/database.php';

/**
 * Apply every numbered schema migration in filename order.
 * This runner never drops tables or deletes existing rows.
 */
function rekindleMigrate(): void
{
    $paths = glob(REKINDLE_ROOT . '/database/migrations/*.sql');
    if ($paths === false || $paths === []) {
        throw new RuntimeException('No migration files were found.');
    }
    sort($paths, SORT_STRING);

    $pdo = rekindleServerPdo();

    foreach ($paths as $path) {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('Migration file could not be read: ' . basename($path));
        }

        $withoutComments = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (explode(';', $withoutComments ?? $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                $pdo->exec($statement);
            }
        }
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
