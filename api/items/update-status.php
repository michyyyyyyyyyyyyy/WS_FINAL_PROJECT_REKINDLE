<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST', 'PATCH');
$user = requireUser();
$result = updateItemAvailability($user, requestData());
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(200, 'Item availability updated successfully.', ['item' => $result['item']]);
