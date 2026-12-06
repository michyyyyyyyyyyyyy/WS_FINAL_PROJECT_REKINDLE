<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST', 'DELETE');
$user = requireUser();
$result = deleteItem($user, requestData());
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(200, 'Item deleted successfully.', ['id' => $result['id']]);
