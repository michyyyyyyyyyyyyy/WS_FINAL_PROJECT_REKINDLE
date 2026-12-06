<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('GET', 'PUT');
$user = requireUser();

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    jsonSuccess(200, 'Profile retrieved successfully.', ['user' => authUserPayload($user)]);
}

$result = updateUserProfile($user, requestData());
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(200, 'Profile updated successfully.', ['user' => authUserPayload($result['user'])]);
