<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/bootstrap.php';
require_once $root . '/database/migrate.php';

$failures = 0;
$server = null;
$serverPipes = [];
$userIds = [];
$itemIds = [];
$base = 'http://127.0.0.1:8101';
$token = bin2hex(random_bytes(5));

function requestCheck(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) {
        echo "PASS  {$name}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

function requestApi(string $base, string $method, string $path, ?string $cookie = null, ?array $json = null): array
{
    $handle = curl_init($base . $path);
    curl_setopt_array($handle, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($cookie !== null) {
        curl_setopt($handle, CURLOPT_COOKIE, $cookie);
    }
    if ($json !== null) {
        curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($json, JSON_THROW_ON_ERROR));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }

    $raw = curl_exec($handle);
    if ($raw === false) {
        $error = curl_error($handle);
        return ['status' => 0, 'body' => '', 'json' => null, 'error' => $error];
    }

    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $body = substr($raw, $headerSize);
    $jsonBody = json_decode($body, true);

    return [
        'status' => $status,
        'body' => $body,
        'json' => is_array($jsonBody) ? $jsonBody : null,
        'error' => null,
    ];
}

try {
    rekindleMigrate();
    rekindleMigrate();

    $insertUser = db()->prepare(
        'INSERT INTO users (full_name, email, password_hash, user_type)
         VALUES (:name, :email, :password, :type)'
    );
    $accounts = [
        ['Request Test Owner', "owner.{$token}@requests.invalid", 'Community'],
        ['Request Test Community', "community.{$token}@requests.invalid", 'Community'],
        ['Request Test Student', "student.{$token}@hcdc.edu.ph", 'Student'],
    ];
    foreach ($accounts as [$name, $email, $type]) {
        $insertUser->execute([
            'name' => $name,
            'email' => $email,
            'password' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
            'type' => $type,
        ]);
        $userIds[] = (int) db()->lastInsertId();
    }
    [$ownerId, $communityId, $studentId] = $userIds;

    $categoryId = (int) db()->query("SELECT id FROM categories WHERE name = 'Books'")->fetchColumn();
    $insertItem = db()->prepare(
        'INSERT INTO items (user_id, category_id, title, description, item_condition, visibility)
         VALUES (:user_id, :category_id, :title, :description, \'Good\', :visibility)'
    );
    $testItems = [
        ['Request donation ' . $token, 'community'],
        ['Request rejection ' . $token, 'community'],
        ['Request student-only ' . $token, 'hcdc_students'],
    ];
    foreach ($testItems as [$title, $visibility]) {
        $insertItem->execute([
            'user_id' => $ownerId,
            'category_id' => $categoryId,
            'title' => $title,
            'description' => 'An item created for request API integration testing.',
            'visibility' => $visibility,
        ]);
        $itemIds[] = (int) db()->lastInsertId();
    }
    [$donationItemId, $rejectionItemId, $studentItemId] = $itemIds;

    $sessionCookies = [];
    foreach ($userIds as $index => $userId) {
        $_SESSION['user'] = ['id' => $userId];
        session_write_close();
        $sessionCookies[$index] = session_name() . '=' . session_id();
        if ($index < count($userIds) - 1) {
            session_id(bin2hex(random_bytes(16)));
            session_start();
        }
    }
    [$ownerCookie, $communityCookie, $studentCookie] = $sessionCookies;

    $log = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-request-api-verify.log';
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:8101', $root . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'dev-router.php'],
        [
            0 => ['pipe', 'r'],
            1 => ['file', $log, 'w'],
            2 => ['file', $log, 'a'],
        ],
        $serverPipes,
        $root
    );
    if (!is_resource($server)) {
        throw new RuntimeException('PHP development server did not start.');
    }

    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $socket = @fsockopen('127.0.0.1', 8101, $errno, $errstr, 0.2);
        if ($socket !== false) {
            fclose($socket);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    requestCheck('request API server accepts connections', $ready);
    if (!$ready) {
        throw new RuntimeException('Request API server was not reachable.');
    }

    $migration = db()->query("SHOW TABLES LIKE 'item_requests'")->fetchColumn();
    requestCheck('request migration creates the related table', $migration === 'item_requests');

    $badItemRelation = false;
    try {
        $invalid = db()->prepare(
            'INSERT INTO item_requests (item_id, requester_id, request_type)
             VALUES (4294967295, :requester_id, \'Donation\')'
        );
        $invalid->execute(['requester_id' => $communityId]);
    } catch (PDOException $exception) {
        $badItemRelation = (string) $exception->getCode() === '23000';
    }
    requestCheck('item request enforces its item foreign key', $badItemRelation);

    $badRequesterRelation = false;
    try {
        $invalidRequester = db()->prepare(
            'INSERT INTO item_requests (item_id, requester_id, request_type)
             VALUES (:item_id, 4294967295, \'Donation\')'
        );
        $invalidRequester->execute(['item_id' => $donationItemId]);
    } catch (PDOException $exception) {
        $badRequesterRelation = (string) $exception->getCode() === '23000';
    }
    requestCheck('item request enforces its requester foreign key', $badRequesterRelation);

    $anonymous = requestApi($base, 'POST', '/api/requests/create.php', null, [
        'item_id' => $donationItemId,
        'request_type' => 'Donation',
    ]);
    requestCheck('anonymous user cannot create a request', $anonymous['status'] === 401, $anonymous['body']);

    $selfRequest = requestApi($base, 'POST', '/api/requests/create.php', $ownerCookie, [
        'item_id' => $donationItemId,
        'request_type' => 'Donation',
    ]);
    requestCheck('item owner cannot request their own item', $selfRequest['status'] === 403, $selfRequest['body']);

    $donation = requestApi($base, 'POST', '/api/requests/create.php', $communityCookie, [
        'item_id' => $donationItemId,
        'request_type' => 'Donation',
        'message' => 'I would be grateful to receive this book.',
    ]);
    $donationId = (int) ($donation['json']['data']['request']['id'] ?? 0);
    requestCheck(
        'user can create a pending donation request',
        $donation['status'] === 201
            && $donationId > 0
            && ($donation['json']['data']['request']['status'] ?? '') === 'Pending',
        $donation['body']
    );

    $duplicate = requestApi($base, 'POST', '/api/requests/create.php', $communityCookie, [
        'item_id' => $donationItemId,
        'request_type' => 'Exchange',
    ]);
    requestCheck('duplicate active request is rejected', $duplicate['status'] === 409, $duplicate['body']);

    $exchange = requestApi($base, 'POST', '/api/requests/create.php', $studentCookie, [
        'item_id' => $donationItemId,
        'request_type' => 'Exchange',
    ]);
    $exchangeId = (int) ($exchange['json']['data']['request']['id'] ?? 0);
    requestCheck('user can create a pending exchange request', $exchange['status'] === 201 && $exchangeId > 0, $exchange['body']);

    $hiddenRequest = requestApi($base, 'POST', '/api/requests/create.php', $communityCookie, [
        'item_id' => $studentItemId,
        'request_type' => 'Donation',
    ]);
    requestCheck('community user cannot request an HCDC-only item', $hiddenRequest['status'] === 404, $hiddenRequest['body']);
    $visibleRequest = requestApi($base, 'POST', '/api/requests/create.php', $studentCookie, [
        'item_id' => $studentItemId,
        'request_type' => 'Exchange',
    ]);
    $studentRequestId = (int) ($visibleRequest['json']['data']['request']['id'] ?? 0);
    requestCheck('student can request an HCDC-only item', $visibleRequest['status'] === 201 && $studentRequestId > 0, $visibleRequest['body']);

    $communityHistory = requestApi($base, 'GET', '/api/requests/history.php', $communityCookie);
    $ownerHistory = requestApi($base, 'GET', '/api/requests/history.php', $ownerCookie);
    $studentHistory = requestApi($base, 'GET', '/api/requests/history.php', $studentCookie);
    requestCheck(
        'history separates sent and received requests by participant',
        $communityHistory['status'] === 200
            && count($communityHistory['json']['data']['sent'] ?? []) === 1
            && count($communityHistory['json']['data']['received'] ?? []) === 0
            && count($ownerHistory['json']['data']['received'] ?? []) === 3
            && count($studentHistory['json']['data']['sent'] ?? []) === 2,
        (string) ($ownerHistory['body'] ?? '')
    );

    $requesterAccept = requestApi($base, 'POST', '/api/requests/update-status.php', $communityCookie, [
        'request_id' => $donationId,
        'status' => 'Accepted',
    ]);
    requestCheck('requester cannot accept their own request', $requesterAccept['status'] === 403, $requesterAccept['body']);
    $nonParticipantAccept = requestApi($base, 'POST', '/api/requests/update-status.php', $studentCookie, [
        'request_id' => $donationId,
        'status' => 'Accepted',
    ]);
    requestCheck('non-participant cannot update a request', $nonParticipantAccept['status'] === 403, $nonParticipantAccept['body']);

    $accepted = requestApi($base, 'POST', '/api/requests/update-status.php', $ownerCookie, [
        'request_id' => $donationId,
        'status' => 'Accepted',
    ]);
    $reserved = db()->prepare('SELECT availability FROM items WHERE id = :id');
    $reserved->execute(['id' => $donationItemId]);
    requestCheck(
        'owner acceptance reserves the item',
        $accepted['status'] === 200
            && ($accepted['json']['data']['request']['status'] ?? '') === 'Accepted'
            && $reserved->fetchColumn() === 'Reserved',
        $accepted['body']
    );

    $autoRejected = db()->prepare('SELECT status FROM item_requests WHERE id = :id');
    $autoRejected->execute(['id' => $exchangeId]);
    $rejectedStatus = $autoRejected->fetchColumn();
    $secondAccept = requestApi($base, 'POST', '/api/requests/update-status.php', $ownerCookie, [
        'request_id' => $exchangeId,
        'status' => 'Accepted',
    ]);
    requestCheck(
        'accepting one request rejects other pending requests',
        $rejectedStatus === 'Rejected' && $secondAccept['status'] === 409,
        $secondAccept['body']
    );

    $reservedRequest = requestApi($base, 'POST', '/api/requests/create.php', $communityCookie, [
        'item_id' => $donationItemId,
        'request_type' => 'Donation',
    ]);
    requestCheck('reserved item cannot receive new requests', $reservedRequest['status'] === 409, $reservedRequest['body']);

    $manualAvailability = requestApi($base, 'POST', '/api/items/update-status.php', $ownerCookie, [
        'id' => $donationItemId,
        'availability' => 'Available',
    ]);
    requestCheck('accepted request prevents manual availability changes', $manualAvailability['status'] === 409, $manualAvailability['body']);
    $manualEditAvailability = requestApi($base, 'POST', '/api/items/update.php', $ownerCookie, [
        'id' => $donationItemId,
        'availability' => 'Available',
    ]);
    requestCheck('accepted request prevents edit API availability changes', $manualEditAvailability['status'] === 409, $manualEditAvailability['body']);

    $completed = requestApi($base, 'POST', '/api/requests/update-status.php', $communityCookie, [
        'request_id' => $donationId,
        'status' => 'Completed',
    ]);
    $unavailable = db()->prepare('SELECT availability FROM items WHERE id = :id');
    $unavailable->execute(['id' => $donationItemId]);
    requestCheck(
        'a request participant can complete an accepted request',
        $completed['status'] === 200
            && ($completed['json']['data']['request']['status'] ?? '') === 'Completed'
            && $unavailable->fetchColumn() === 'Unavailable',
        $completed['body']
    );

    $rejection = requestApi($base, 'POST', '/api/requests/create.php', $communityCookie, [
        'item_id' => $rejectionItemId,
        'request_type' => 'Donation',
    ]);
    $rejectionId = (int) ($rejection['json']['data']['request']['id'] ?? 0);
    $rejected = requestApi($base, 'POST', '/api/requests/update-status.php', $ownerCookie, [
        'request_id' => $rejectionId,
        'status' => 'Rejected',
    ]);
    $stillAvailable = db()->prepare('SELECT availability FROM items WHERE id = :id');
    $stillAvailable->execute(['id' => $rejectionItemId]);
    requestCheck(
        'owner rejection leaves the item available',
        $rejected['status'] === 200
            && ($rejected['json']['data']['request']['status'] ?? '') === 'Rejected'
            && $stillAvailable->fetchColumn() === 'Available',
        $rejected['body']
    );

    $blockedDelete = requestApi($base, 'POST', '/api/items/delete.php', $ownerCookie, ['id' => $studentItemId]);
    requestCheck('item with request history cannot be deleted', $blockedDelete['status'] === 409, $blockedDelete['body']);

    $ownerSeesOnlyOwnIncoming = requestApi($base, 'GET', '/api/requests/history.php', $studentCookie);
    $studentSentCount = count($ownerSeesOnlyOwnIncoming['json']['data']['sent'] ?? []);
    $studentReceivedCount = count($ownerSeesOnlyOwnIncoming['json']['data']['received'] ?? []);
    requestCheck(
        'request history only returns the current user’s requests',
        $studentReceivedCount === 0 && $studentSentCount === 2,
        'HTTP ' . $ownerSeesOnlyOwnIncoming['status'] . '; sent=' . $studentSentCount . '; received=' . $studentReceivedCount
    );
} catch (Throwable $exception) {
    requestCheck('request verification completed without a crash', false, $exception->getMessage());
} finally {
    if (is_resource($server)) {
        foreach ($serverPipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        proc_terminate($server);
        proc_close($server);
    }

    try {
        if ($itemIds !== [] || $userIds !== []) {
            $pdo = db();
            if ($itemIds !== []) {
                $itemPlaceholders = implode(',', array_fill(0, count($itemIds), '?'));
                $deleteRequests = $pdo->prepare(
                    "DELETE FROM item_requests WHERE item_id IN ($itemPlaceholders)"
                );
                $deleteRequests->execute($itemIds);
            }
            if ($userIds !== []) {
                $userPlaceholders = implode(',', array_fill(0, count($userIds), '?'));
                $deleteRequestsByUser = $pdo->prepare(
                    "DELETE FROM item_requests WHERE requester_id IN ($userPlaceholders)"
                );
                $deleteRequestsByUser->execute($userIds);
                $deleteItems = $pdo->prepare("DELETE FROM items WHERE user_id IN ($userPlaceholders)");
                $deleteItems->execute($userIds);
                $deleteUsers = $pdo->prepare("DELETE FROM users WHERE id IN ($userPlaceholders)");
                $deleteUsers->execute($userIds);
            }
        }
    } catch (Throwable $cleanupError) {
        fwrite(STDERR, 'Request test cleanup failed: ' . $cleanupError->getMessage() . PHP_EOL);
        $failures++;
    }
}

echo PHP_EOL . ($failures === 0 ? 'All request API checks passed.' : "{$failures} request check(s) failed.") . PHP_EOL;
exit($failures === 0 ? 0 : 1);
