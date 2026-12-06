<?php
declare(strict_types=1);

if (defined('REKINDLE_BOOTSTRAPPED')) {
    return;
}
define('REKINDLE_BOOTSTRAPPED', true);
define('REKINDLE_ROOT', dirname(__DIR__));

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/response.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/auth_service.php';
require_once __DIR__ . '/item_service.php';
require_once __DIR__ . '/request_service.php';

set_exception_handler(static function (Throwable $exception): void {
    error_log('[rekindle] ' . $exception);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $exception . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        jsonFail(500, 'An unexpected error occurred.');
    }
    exit(1);
});

sendCorsHeaders();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function sendCorsHeaders(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowed = [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ];
    $extra = getenv('REKINDLE_ALLOWED_ORIGIN');
    if (is_string($extra) && $extra !== '') {
        $allowed[] = $extra;
    }

    header('Vary: Origin');
    if (in_array($origin, $allowed, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
    }
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
    header('Access-Control-Max-Age: 600');
}

function requireMethod(string ...$methods): void
{
    $current = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $methods = array_map('strtoupper', $methods);
    if (!in_array($current, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        jsonFail(405, 'Method not allowed.');
    }
}

function requestData(): array
{
    static $data = null;
    if ($data !== null) {
        return $data;
    }

    $data = array_merge($_GET, $_POST);
    $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $data;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            jsonFail(400, 'Invalid JSON body.');
        }
        $data = array_merge($data, $decoded);
    }

    return $data;
}

function requestIsTooLarge(): bool
{
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length <= 0) {
        return false;
    }
    $postMax = iniSizeToBytes((string) ini_get('post_max_size'));
    return $postMax > 0 && $length > $postMax;
}

function iniSizeToBytes(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }
    $unit = strtolower(substr($value, -1));
    $number = (float) $value;
    return match ($unit) {
        'g' => (int) ($number * 1024 * 1024 * 1024),
        'm' => (int) ($number * 1024 * 1024),
        'k' => (int) ($number * 1024),
        default => (int) $number,
    };
}

function uploadedFile(string ...$keys): ?array
{
    foreach ($keys as $key) {
        if (!isset($_FILES[$key]) || !is_array($_FILES[$key])) {
            continue;
        }
        return $_FILES[$key];
    }

    return null;
}
