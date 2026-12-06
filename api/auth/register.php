<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST');
$result = registerUser(requestData());
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(201, 'Account created successfully.', ['user' => authUserPayload($result['user'])]);
