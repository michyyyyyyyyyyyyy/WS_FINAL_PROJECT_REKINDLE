<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('GET');
$user = currentUser();
jsonSuccess(200, 'Session retrieved successfully.', [
    'user' => $user === null ? null : authUserPayload($user),
]);
