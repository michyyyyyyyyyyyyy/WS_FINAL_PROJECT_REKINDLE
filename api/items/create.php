<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST');
$user = requireUser();
$result = createItem($user, requestData(), uploadedFile('photo', 'image'));
if (!$result['ok']) {
    jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
}

jsonSuccess(201, 'Item created successfully.', ['item' => $result['item']]);
