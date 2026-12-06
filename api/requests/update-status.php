<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST', 'PATCH');
$result = updateItemRequestStatus(requireUser(), requestData());
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(200, 'Request status updated successfully.', ['request' => $result['request']]);
