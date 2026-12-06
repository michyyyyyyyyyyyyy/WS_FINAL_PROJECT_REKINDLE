<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('GET');
$user = currentUser() ?? ['id' => 0, 'is_student' => false];
$result = getVisibleItem($user, requestData());
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(200, 'Item retrieved successfully.', ['item' => $result['item']]);
