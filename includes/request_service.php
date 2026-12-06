<?php
declare(strict_types=1);

function requestError(int $status, string $message, array $errors = []): array
{
    $result = ['ok' => false, 'status' => $status, 'message' => $message];
    if ($errors !== []) {
        $result['errors'] = $errors;
    }

    return $result;
}

function requestedRequestId(array $input): ?int
{
    return positiveInt($input['request_id'] ?? $input['id'] ?? null);
}

function createItemRequest(array $user, array $input): array
{
    $itemId = positiveInt($input['item_id'] ?? null);
    if ($itemId === null) {
        return requestError(400, 'A valid item id is required.', ['item_id' => 'Select a valid item.']);
    }

    $type = $input['request_type'] ?? null;
    if (!is_string($type) || !in_array($type, ['Donation', 'Exchange'], true)) {
        return requestError(400, 'Choose whether this is a donation or exchange request.', [
            'request_type' => 'Request type must be Donation or Exchange.',
        ]);
    }

    $message = $input['message'] ?? '';
    if (!is_string($message)) {
        return requestError(400, 'Unable to send request.', ['message' => 'Message must be text.']);
    }
    $message = trim($message);
    if (mb_strlen($message) > 1000) {
        return requestError(400, 'Unable to send request.', ['message' => 'Message must be 1000 characters or fewer.']);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $itemStatement = $pdo->prepare(
            'SELECT id, user_id, availability, visibility
             FROM items
             WHERE id = :id
             FOR UPDATE'
        );
        $itemStatement->bindValue(':id', $itemId, PDO::PARAM_INT);
        $itemStatement->execute();
        $item = $itemStatement->fetch();
        if ($item === false || !itemIsVisibleToUser($item, $user)) {
            $pdo->rollBack();
            return requestError(404, 'Item not found.');
        }
        if ((int) $item['user_id'] === (int) $user['id']) {
            $pdo->rollBack();
            return requestError(403, 'You cannot request an item you posted.');
        }
        if ((string) $item['availability'] !== 'Available') {
            $pdo->rollBack();
            return requestError(409, 'This item is no longer available.');
        }

        $duplicate = $pdo->prepare(
            'SELECT id
             FROM item_requests
             WHERE item_id = :item_id
               AND requester_id = :requester_id
               AND status IN (\'Pending\', \'Accepted\')
             LIMIT 1'
        );
        $duplicate->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        $duplicate->bindValue(':requester_id', $user['id'], PDO::PARAM_INT);
        $duplicate->execute();
        if ($duplicate->fetchColumn() !== false) {
            $pdo->rollBack();
            return requestError(409, 'You already have an active request for this item.');
        }

        $statement = $pdo->prepare(
            'INSERT INTO item_requests (item_id, requester_id, request_type, message)
             VALUES (:item_id, :requester_id, :request_type, :message)'
        );
        $statement->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        $statement->bindValue(':requester_id', $user['id'], PDO::PARAM_INT);
        $statement->bindValue(':request_type', $type);
        if ($message === '') {
            $statement->bindValue(':message', null, PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':message', $message);
        }
        $statement->execute();
        $requestId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return [
        'ok' => true,
        'request' => [
            'id' => $requestId,
            'item_id' => $itemId,
            'request_type' => $type,
            'status' => 'Pending',
        ],
    ];
}

function listUserItemRequests(array $user): array
{
    $statement = db()->prepare(
        'SELECT r.id, r.item_id, r.requester_id, r.request_type, r.message, r.status, r.created_at, r.updated_at,
                i.title AS item_title, i.availability AS item_availability, i.user_id AS owner_id,
                requester.full_name AS requester_name, owner.full_name AS owner_name
         FROM item_requests r
         INNER JOIN items i ON i.id = r.item_id
         INNER JOIN users requester ON requester.id = r.requester_id
         INNER JOIN users owner ON owner.id = i.user_id
         WHERE r.requester_id = :requester_id OR i.user_id = :owner_id
         ORDER BY r.created_at DESC, r.id DESC'
    );
    $statement->bindValue(':requester_id', $user['id'], PDO::PARAM_INT);
    $statement->bindValue(':owner_id', $user['id'], PDO::PARAM_INT);
    $statement->execute();

    $sent = [];
    $received = [];
    foreach ($statement->fetchAll() as $row) {
        $request = [
            'id' => (int) $row['id'],
            'item_id' => (int) $row['item_id'],
            'item_title' => (string) $row['item_title'],
            'item_availability' => (string) $row['item_availability'],
            'requester_id' => (int) $row['requester_id'],
            'requester_name' => (string) $row['requester_name'],
            'owner_id' => (int) $row['owner_id'],
            'owner_name' => (string) $row['owner_name'],
            'request_type' => (string) $row['request_type'],
            'message' => $row['message'] === null ? '' : (string) $row['message'],
            'status' => (string) $row['status'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
        ];
        if ((int) $row['requester_id'] === (int) $user['id']) {
            $sent[] = $request;
        } else {
            $received[] = $request;
        }
    }

    return ['ok' => true, 'sent' => $sent, 'received' => $received];
}

function updateItemRequestStatus(array $user, array $input): array
{
    $requestId = requestedRequestId($input);
    if ($requestId === null) {
        return requestError(400, 'A valid request id is required.', ['request_id' => 'Select a valid request.']);
    }

    $newStatus = $input['status'] ?? null;
    if (!is_string($newStatus) || !in_array($newStatus, ['Accepted', 'Rejected', 'Completed'], true)) {
        return requestError(400, 'Invalid request status.', [
            'status' => 'Status must be Accepted, Rejected, or Completed.',
        ]);
    }

    $pdo = db();
    $lookup = $pdo->prepare('SELECT item_id FROM item_requests WHERE id = :id');
    $lookup->bindValue(':id', $requestId, PDO::PARAM_INT);
    $lookup->execute();
    $itemId = $lookup->fetchColumn();
    if ($itemId === false) {
        return requestError(404, 'Request not found.');
    }

    $pdo->beginTransaction();
    try {
        $itemStatement = $pdo->prepare(
            'SELECT id, user_id, availability
             FROM items
             WHERE id = :item_id
             FOR UPDATE'
        );
        $itemStatement->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        $itemStatement->execute();
        $item = $itemStatement->fetch();
        if ($item === false) {
            $pdo->rollBack();
            return requestError(404, 'Request not found.');
        }

        $requestStatement = $pdo->prepare(
            'SELECT requester_id, status
             FROM item_requests
             WHERE id = :id AND item_id = :item_id
             FOR UPDATE'
        );
        $requestStatement->bindValue(':id', $requestId, PDO::PARAM_INT);
        $requestStatement->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        $requestStatement->execute();
        $request = $requestStatement->fetch();
        if ($request === false) {
            $pdo->rollBack();
            return requestError(404, 'Request not found.');
        }

        $isOwner = (int) $item['user_id'] === (int) $user['id'];
        $isRequester = (int) $request['requester_id'] === (int) $user['id'];
        if (!$isOwner && !$isRequester) {
            $pdo->rollBack();
            return requestError(403, 'You are not a participant in this request.');
        }
        if ($newStatus !== 'Completed' && !$isOwner) {
            $pdo->rollBack();
            return requestError(403, 'Only the item owner can accept or reject a request.');
        }

        $currentStatus = (string) $request['status'];
        if (in_array($newStatus, ['Accepted', 'Rejected'], true) && $currentStatus !== 'Pending') {
            $pdo->rollBack();
            return requestError(409, 'Only pending requests can be accepted or rejected.');
        }
        if ($newStatus === 'Completed' && $currentStatus !== 'Accepted') {
            $pdo->rollBack();
            return requestError(409, 'Only accepted requests can be completed.');
        }
        if ($newStatus === 'Accepted' && (string) $item['availability'] !== 'Available') {
            $pdo->rollBack();
            return requestError(409, 'This item is no longer available to accept.');
        }

        $update = $pdo->prepare('UPDATE item_requests SET status = :status WHERE id = :id');
        $update->execute(['status' => $newStatus, 'id' => $requestId]);

        if ($newStatus === 'Accepted') {
            $reserve = $pdo->prepare('UPDATE items SET availability = \'Reserved\' WHERE id = :item_id');
            $reserve->execute(['item_id' => $itemId]);

            $rejectOthers = $pdo->prepare(
                'UPDATE item_requests
                 SET status = \'Rejected\'
                 WHERE item_id = :item_id
                   AND id <> :request_id
                   AND status = \'Pending\''
            );
            $rejectOthers->execute(['item_id' => $itemId, 'request_id' => $requestId]);
        } elseif ($newStatus === 'Completed') {
            $complete = $pdo->prepare('UPDATE items SET availability = \'Unavailable\' WHERE id = :item_id');
            $complete->execute(['item_id' => $itemId]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return [
        'ok' => true,
        'request' => [
            'id' => $requestId,
            'item_id' => (int) $itemId,
            'status' => $newStatus,
            'item_availability' => $newStatus === 'Accepted'
                ? 'Reserved'
                : ($newStatus === 'Completed' ? 'Unavailable' : (string) $item['availability']),
        ],
    ];
}

function itemIsVisibleToUser(array $item, array $user): bool
{
    return (int) $item['user_id'] === (int) $user['id']
        || (string) $item['visibility'] === 'community'
        || !empty($user['is_student']) && (string) $item['visibility'] === 'hcdc_students';
}
