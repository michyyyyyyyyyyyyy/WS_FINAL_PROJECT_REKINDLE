<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('GET');
$result = listUserItemRequests(requireUser());
jsonSuccess(200, 'Request history retrieved successfully.', [
    'sent' => $result['sent'],
    'received' => $result['received'],
]);
