<?php
declare(strict_types=1);

/**
 * Router for PHP's built-in server.
 *
 * Run from the project root:
 *   php -S 127.0.0.1:8000 scripts/dev-router.php
 *
 * Private directories are not served. Item photos are returned only by
 * api/items/photo.php after the visibility check.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = rawurldecode($uri);

$blocked = '#^/(storage|scripts|config|includes|database|node_modules)(/|$)#i';
$extension = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
if (preg_match($blocked, $uri) === 1 || in_array($extension, ['sql', 'md', 'env', 'ini'], true)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo '{"success":false,"message":"Forbidden."}';
    return true;
}

$root = dirname(__DIR__);
$relative = ltrim(str_replace('\\', '/', $uri), '/');
$full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

if ($relative !== '' && is_file($full)) {
    // Let the built-in server execute PHP files itself. Requiring them from
    // this router would make exit() in an endpoint stop the whole server.
    return false;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo '{"success":false,"message":"Not found."}';
return true;
