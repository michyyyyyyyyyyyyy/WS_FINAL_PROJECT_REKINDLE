<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST');
$result = createItemRequest(requireUser(), requestData());
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(201, 'Request sent successfully.', ['request' => $result['request']]);
