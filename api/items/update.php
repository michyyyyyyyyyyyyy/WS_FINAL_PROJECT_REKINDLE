<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST', 'PUT', 'PATCH');
$user = requireUser();
$result = updateItem($user, requestData(), uploadedFile('photo', 'image'));
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(200, 'Item updated successfully.', ['item' => $result['item']]);
