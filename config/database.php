<?php
declare(strict_types=1);

/**
 * Database settings for REKINDLE.
 *
 * Defaults match a local XAMPP MariaDB/MySQL install (root, empty password).
 * Override with environment variables. Do not hard-code production passwords here.
 *
 *   REKINDLE_DB_HOST
 *   REKINDLE_DB_PORT
 *   REKINDLE_DB_NAME
 *   REKINDLE_DB_USER
 *   REKINDLE_DB_PASS
 */
if (!function_exists('rekindleDatabaseConfig')) {
    function rekindleDatabaseConfig(): array
    {
        $password = getenv('REKINDLE_DB_PASS');

        return [
            'host' => getenv('REKINDLE_DB_HOST') ?: '127.0.0.1',
            'port' => getenv('REKINDLE_DB_PORT') ?: '3306',
            'name' => getenv('REKINDLE_DB_NAME') ?: 'rekindle',
            'user' => getenv('REKINDLE_DB_USER') ?: 'root',
            'pass' => $password === false ? '' : (string) $password,
        ];
    }
}
