<?php
declare(strict_types=1);

/**
 * End-to-end checks for the item management API.
 * Run with the XAMPP PHP binary:
 *   C:\xampp\php\php.exe scripts\verify_items.php
 *
 * Creates temporary users, calls the HTTP API, then deletes those rows and files.
 */

$root = dirname(__DIR__);
require_once $root . '/includes/bootstrap.php';
require_once $root . '/database/migrate.php';

$failures = 0;
$server = null;
$serverPipes = [];
$userIds = [];
$base = 'http://127.0.0.1:8099';
$token = bin2hex(random_bytes(4));
$studentEmail = "itemtest.student.{$token}@hcdc.edu.ph";
$communityEmail = "itemtest.community.{$token}@example.com";
$outsiderEmail = "itemtest.outsider.{$token}@example.com";

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) {
        echo "PASS  {$name}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

function apiRequest(string $base, string $method, string $path, ?string $cookie = null, array $fields = [], array $files = [], ?string $json = null): array
{
    $ch = curl_init($base . $path);
    $headers = [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 60,
    ]);
    if ($cookie !== null) {
        curl_setopt($ch, CURLOPT_COOKIE, $cookie);
    }
    if ($json !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        $headers[] = 'Content-Type: application/json';
    } elseif ($fields !== [] || $files !== []) {
        foreach ($files as $key => $file) {
            $fields[$key] = new CURLFile($file['path'], $file['type'], $file['name']);
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    }
    if ($headers !== []) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['status' => 0, 'headers' => '', 'body' => '', 'json' => null, 'error' => $error];
    }

    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $body = substr($raw, $headerSize);
    $decoded = json_decode($body, true);

    return [
        'status' => $status,
        'headers' => substr($raw, 0, $headerSize),
        'body' => $body,
        'json' => is_array($decoded) ? $decoded : null,
        'error' => null,
    ];
}

function responseCookie(array $response): ?string
{
    if (preg_match('/Set-Cookie:\s*([^;\r\n]+)/i', $response['headers'], $matches) !== 1) {
        return null;
    }

    return trim($matches[1]);
}

function writePng(string $path): void
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    if ($png === false || file_put_contents($path, $png) === false) {
        throw new RuntimeException('Could not write the test image.');
    }
}

function itemRow(int $id): ?array
{
    $statement = db()->prepare(
        'SELECT i.*, c.name AS category_name
         FROM items i
         INNER JOIN categories c ON c.id = i.category_id
         WHERE i.id = :id'
    );
    $statement->bindValue(':id', $id, PDO::PARAM_INT);
    $statement->execute();
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

try {
    rekindleMigrate();
    rekindleMigrate();

    $insert = db()->prepare(
        'INSERT INTO users (full_name, email, password_hash, user_type)
         VALUES (:full_name, :email, :password_hash, :user_type)'
    );
    $accounts = [
        ['Item Test Student', $studentEmail, 'Student'],
        ['Item Test Community', $communityEmail, 'Community'],
        ['Item Test Outsider', $outsiderEmail, 'Community'],
    ];
    foreach ($accounts as [$name, $email, $type]) {
        $insert->execute([
            'full_name' => $name,
            'email' => $email,
            'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
            'user_type' => $type,
        ]);
        $userIds[] = (int) db()->lastInsertId();
    }
    [$studentId, $communityId, $outsiderId] = $userIds;

    $_SESSION['user'] = ['id' => $studentId, 'type' => 'Community'];
    session_write_close();
    $studentCookie = session_name() . '=' . session_id();

    session_id(bin2hex(random_bytes(16)));
    session_start();
    $_SESSION['user'] = ['id' => $communityId, 'type' => 'Student'];
    session_write_close();
    $communityCookie = session_name() . '=' . session_id();

    session_id(bin2hex(random_bytes(16)));
    session_start();
    $_SESSION['user'] = ['id' => $outsiderId, 'type' => 'Student'];
    session_write_close();
    $outsiderCookie = session_name() . '=' . session_id();

    check('migration can run twice', true);

    $log = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item-api-verify.log';
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:8099', $root . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'dev-router.php'],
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
        $socket = @fsockopen('127.0.0.1', 8099, $errno, $errstr, 0.2);
        if ($socket !== false) {
            fclose($socket);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    check('API server accepts connections', $ready, is_file($log) ? (string) file_get_contents($log) : '');
    if (!$ready) {
        throw new RuntimeException('API server was not reachable.');
    }

    $authEmail = "itemtest.auth.{$token}@hcdc.edu.ph";
    $authPassword = 'Test-Password-' . $token;
    $registered = apiRequest($base, 'POST', '/api/auth/register.php', null, [], [], json_encode([
        'fullName' => 'Item Test Auth',
        'email' => $authEmail,
        'password' => $authPassword,
    ], JSON_THROW_ON_ERROR));
    $authUserId = (int) ($registered['json']['data']['user']['id'] ?? 0);
    if ($authUserId > 0) {
        $userIds[] = $authUserId;
    }
    $registeredCookie = responseCookie($registered);
    check(
        'registration creates and signs in a database user',
        $registered['status'] === 201
            && $authUserId > 0
            && ($registered['json']['data']['user']['type'] ?? '') === 'Student'
            && $registeredCookie !== null,
        (string) $registered['body']
    );
    $invalidRegistration = apiRequest($base, 'POST', '/api/auth/register.php', null, [], [], json_encode([
        'fullName' => ['invalid'],
        'email' => 'not-an-email',
        'password' => 'short',
    ], JSON_THROW_ON_ERROR));
    check(
        'registration rejects malformed field types and values',
        $invalidRegistration['status'] === 400
            && isset($invalidRegistration['json']['errors']['fullName'])
            && isset($invalidRegistration['json']['errors']['email'])
            && isset($invalidRegistration['json']['errors']['password']),
        (string) $invalidRegistration['body']
    );
    $spoofedTypeRegistration = apiRequest($base, 'POST', '/api/auth/register.php', null, [], [], json_encode([
        'fullName' => 'Community Type Test',
        'email' => "itemtest.community-type.{$token}@example.com",
        'password' => $authPassword,
        'type' => 'Student',
    ], JSON_THROW_ON_ERROR));
    $spoofedTypeUser = $spoofedTypeRegistration['json']['data']['user'] ?? [];
    if (isset($spoofedTypeUser['id'])) {
        $userIds[] = (int) $spoofedTypeUser['id'];
    }
    check(
        'registration assigns account type from validated email',
        $spoofedTypeRegistration['status'] === 201
            && ($spoofedTypeUser['type'] ?? '') === 'Community',
        (string) $spoofedTypeRegistration['body']
    );
    $unauthenticatedProfile = apiRequest($base, 'GET', '/api/auth/profile.php');
    check('profile endpoint rejects unauthenticated access', $unauthenticatedProfile['status'] === 401, (string) $unauthenticatedProfile['body']);
    $authSession = apiRequest($base, 'GET', '/api/auth/session.php', $registeredCookie);
    check(
        'session endpoint restores the authenticated user',
        $authSession['status'] === 200
            && ($authSession['json']['data']['user']['email'] ?? '') === $authEmail,
        (string) $authSession['body']
    );
    $duplicate = apiRequest($base, 'POST', '/api/auth/register.php', null, [], [], json_encode([
        'fullName' => 'Duplicate Test',
        'email' => $authEmail,
        'password' => $authPassword,
    ], JSON_THROW_ON_ERROR));
    check('registration rejects duplicate email addresses', $duplicate['status'] === 409, (string) $duplicate['body']);
    $badLogin = apiRequest($base, 'POST', '/api/auth/login.php', null, [], [], json_encode([
        'email' => $authEmail,
        'password' => 'incorrect password',
    ], JSON_THROW_ON_ERROR));
    check('login rejects an incorrect password', $badLogin['status'] === 401, (string) $badLogin['body']);
    $login = apiRequest($base, 'POST', '/api/auth/login.php', null, [], [], json_encode([
        'email' => $authEmail,
        'password' => $authPassword,
    ], JSON_THROW_ON_ERROR));
    $loginCookie = responseCookie($login);
    check('login verifies the stored password hash', $login['status'] === 200 && $loginCookie !== null, (string) $login['body']);
    $profile = apiRequest($base, 'GET', '/api/auth/profile.php', $loginCookie);
    check(
        'profile returns account details without password data',
        $profile['status'] === 200
            && ($profile['json']['data']['user']['type'] ?? '') === 'Student'
            && !array_key_exists('password_hash', $profile['json']['data']['user'] ?? []),
        (string) $profile['body']
    );
    $typeChange = apiRequest($base, 'PUT', '/api/auth/profile.php', $loginCookie, [], [], json_encode([
        'fullName' => 'Item Test Auth',
        'email' => "itemtest.profile.{$token}@example.com",
        'currentPassword' => $authPassword,
    ], JSON_THROW_ON_ERROR));
    check('profile updates cannot change account type', $typeChange['status'] === 400, (string) $typeChange['body']);
    $missingCurrentPassword = apiRequest($base, 'PUT', '/api/auth/profile.php', $loginCookie, [], [], json_encode([
        'fullName' => 'Item Test Auth',
        'email' => "itemtest.profile.{$token}@hcdc.edu.ph",
    ], JSON_THROW_ON_ERROR));
    check('email changes require the current password', $missingCurrentPassword['status'] === 400, (string) $missingCurrentPassword['body']);
    $duplicateProfileEmail = apiRequest($base, 'PUT', '/api/auth/profile.php', $loginCookie, [], [], json_encode([
        'fullName' => 'Item Test Auth',
        'email' => $studentEmail,
        'currentPassword' => $authPassword,
    ], JSON_THROW_ON_ERROR));
    check('profile rejects an email already used by another account', $duplicateProfileEmail['status'] === 409, (string) $duplicateProfileEmail['body']);
    $previousLoginCookie = $loginCookie;
    $nameUpdate = apiRequest($base, 'PUT', '/api/auth/profile.php', $loginCookie, [], [], json_encode([
        'fullName' => "Updated Auth {$token}",
        'email' => $authEmail,
    ], JSON_THROW_ON_ERROR));
    $loginCookie = responseCookie($nameUpdate) ?? $loginCookie;
    check(
        'profile updates rotate the PHP session',
        $nameUpdate['status'] === 200 && $loginCookie !== $previousLoginCookie,
        (string) $nameUpdate['body']
    );
    check(
        'profile allows a validated name update',
        $nameUpdate['status'] === 200
            && ($nameUpdate['json']['data']['user']['fullName'] ?? '') === "Updated Auth {$token}",
        (string) $nameUpdate['body']
    );
    $emailUpdate = apiRequest($base, 'PUT', '/api/auth/profile.php', $loginCookie, [], [], json_encode([
        'fullName' => "Updated Auth {$token}",
        'email' => "itemtest.profile.{$token}@hcdc.edu.ph",
        'currentPassword' => $authPassword,
    ], JSON_THROW_ON_ERROR));
    $loginCookie = responseCookie($emailUpdate) ?? $loginCookie;
    $updatedEmail = "itemtest.profile.{$token}@hcdc.edu.ph";
    check(
        'profile changes email within the existing account type',
        $emailUpdate['status'] === 200
            && ($emailUpdate['json']['data']['user']['email'] ?? '') === $updatedEmail,
        (string) $emailUpdate['body']
    );
    $mismatchedPassword = apiRequest($base, 'PUT', '/api/auth/profile.php', $loginCookie, [], [], json_encode([
        'fullName' => "Updated Auth {$token}",
        'email' => $updatedEmail,
        'currentPassword' => $authPassword,
        'newPassword' => 'New-Test-Password-' . $token,
        'confirmPassword' => 'different-password',
    ], JSON_THROW_ON_ERROR));
    check('profile rejects mismatched password confirmation', $mismatchedPassword['status'] === 400, (string) $mismatchedPassword['body']);
    $newPassword = 'New-Test-Password-' . $token;
    $passwordUpdate = apiRequest($base, 'PUT', '/api/auth/profile.php', $loginCookie, [], [], json_encode([
        'fullName' => "Updated Auth {$token}",
        'email' => $updatedEmail,
        'currentPassword' => $authPassword,
        'newPassword' => $newPassword,
        'confirmPassword' => $newPassword,
    ], JSON_THROW_ON_ERROR));
    $loginCookie = responseCookie($passwordUpdate) ?? $loginCookie;
    check('profile securely changes the password', $passwordUpdate['status'] === 200, (string) $passwordUpdate['body']);
    $oldPasswordLogin = apiRequest($base, 'POST', '/api/auth/login.php', null, [], [], json_encode([
        'email' => $updatedEmail,
        'password' => $authPassword,
    ], JSON_THROW_ON_ERROR));
    $newPasswordLogin = apiRequest($base, 'POST', '/api/auth/login.php', null, [], [], json_encode([
        'email' => $updatedEmail,
        'password' => $newPassword,
    ], JSON_THROW_ON_ERROR));
    check('updated password replaces the previous password', $oldPasswordLogin['status'] === 401 && $newPasswordLogin['status'] === 200, (string) $oldPasswordLogin['body']);
    $loginCookie = responseCookie($newPasswordLogin) ?? $loginCookie;
    $logout = apiRequest($base, 'POST', '/api/auth/logout.php', $loginCookie);
    $loggedOutSession = apiRequest($base, 'GET', '/api/auth/session.php', $loginCookie);
    check(
        'logout destroys the PHP session',
        $logout['status'] === 200
            && $loggedOutSession['status'] === 200
            && array_key_exists('user', $loggedOutSession['json']['data'] ?? [])
            && $loggedOutSession['json']['data']['user'] === null,
        (string) ($logout['body'] . $loggedOutSession['body'])
    );

    $png = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item.png';
    $pngTwo = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item-2.png';
    $badFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item.txt';
    $bigFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item-big.bin';
    writePng($png);
    writePng($pngTwo);
    file_put_contents($badFile, '<?php echo "not an image";');
    $big = fopen($bigFile, 'wb');
    if ($big === false) {
        throw new RuntimeException('Could not create the oversized test file.');
    }
    fwrite($big, str_repeat('A', ITEM_MAX_PHOTO_BYTES + 128));
    fclose($big);

    $image = ['path' => $png, 'type' => 'image/png', 'name' => 'photo.png'];
    $description = 'A complete description of this shared item.';
    $injectedTitle = "O'Brien Book'); DROP TABLE items; --";
    $meetingPlace = 'HCDC Main Lobby';
    $contactNumber = '+63 917 123 4567';
    $facebookUrl = 'https://www.facebook.com/rekindle.test.owner';

    $anonymous = apiRequest($base, 'GET', '/api/items/list.php');
    check('anonymous list is available', $anonymous['status'] === 200 && ($anonymous['json']['success'] ?? null) === true, (string) $anonymous['body']);
    check('anonymous list returns JSON', str_contains(strtolower($anonymous['headers']), 'application/json'));

    $wrongMethod = apiRequest($base, 'GET', '/api/items/create.php', $studentCookie);
    check('create rejects GET', $wrongMethod['status'] === 405 && ($wrongMethod['json']['success'] ?? null) === false);

    $missing = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'description' => $description,
        'category' => 'Books',
        'condition' => 'New',
        'visibility' => 'Open to the Community',
    ], ['photo' => $image]);
    check('missing title is rejected', $missing['status'] === 400 && isset($missing['json']['errors']['title']));

    $missingContact = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => 'Missing contact item',
        'description' => $description,
        'category' => 'Books',
        'condition' => 'New',
        'visibility' => 'community',
        'meeting_place' => $meetingPlace,
    ]);
    check(
        'item creation requires a contact number',
        $missingContact['status'] === 400 && isset($missingContact['json']['errors']['contact_number']),
        (string) $missingContact['body']
    );

    $missingFacebook = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => 'Missing Facebook item',
        'description' => $description,
        'category' => 'Books',
        'condition' => 'New',
        'visibility' => 'community',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
    ]);
    check(
        'item creation requires a Facebook profile link',
        $missingFacebook['status'] === 400 && isset($missingFacebook['json']['errors']['facebook_url']),
        (string) $missingFacebook['body']
    );

    $invalidFacebook = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => 'Invalid Facebook link item',
        'description' => $description,
        'category' => 'Books',
        'condition' => 'New',
        'visibility' => 'community',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => 'https://example.com/impersonator',
    ]);
    check(
        'item creation rejects non-Facebook contact links',
        $invalidFacebook['status'] === 400 && isset($invalidFacebook['json']['errors']['facebook_url']),
        (string) $invalidFacebook['body']
    );

    $badCategory = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => 'Bad category item',
        'description' => $description,
        'category' => 'Vehicles',
        'condition' => 'New',
        'visibility' => 'community',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => $facebookUrl,
    ], ['photo' => $image]);
    check('invalid category is rejected', $badCategory['status'] === 400 && isset($badCategory['json']['errors']['category']));

    $badImage = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => 'Bad image item',
        'description' => $description,
        'category' => 'Books',
        'condition' => 'New',
        'visibility' => 'community',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => $facebookUrl,
    ], ['photo' => ['path' => $badFile, 'type' => 'image/png', 'name' => 'script.php.png']]);
    check('invalid image is rejected', $badImage['status'] === 400 && isset($badImage['json']['errors']['photo']), (string) $badImage['body']);

    $tooBig = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => 'Oversized image item',
        'description' => $description,
        'category' => 'Books',
        'condition' => 'New',
        'visibility' => 'community',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => $facebookUrl,
    ], ['image' => ['path' => $bigFile, 'type' => 'image/png', 'name' => 'big.png']]);
    check('oversized image is rejected', $tooBig['status'] === 400 && isset($tooBig['json']['errors']['photo']), (string) $tooBig['body']);

    $created = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => $injectedTitle,
        'description' => $description,
        'category' => 'Clothes',
        'condition' => 'Used - Good',
        'availability' => 'hcdc',
        'user_id' => (string) $communityId,
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => $facebookUrl,
    ], ['photo' => $image]);
    $hcdcItem = $created['json']['data']['item'] ?? null;
    check(
        'student can create an HCDC item',
        $created['status'] === 201
            && ($created['json']['success'] ?? false) === true
            && is_array($hcdcItem)
            && ($hcdcItem['category'] ?? '') === 'Clothing'
            && ($hcdcItem['condition'] ?? '') === 'Good'
            && ($hcdcItem['visibility'] ?? '') === 'HCDC Students Only'
            && ($hcdcItem['availability'] ?? '') === 'Available'
            && ($hcdcItem['owner_id'] ?? 0) === $studentId
            && ($hcdcItem['meeting_place'] ?? '') === $meetingPlace
            && ($hcdcItem['contact_number'] ?? '') === $contactNumber
            && ($hcdcItem['facebook_url'] ?? '') === $facebookUrl,
        (string) $created['body']
    );

    $hcdcId = (int) ($hcdcItem['id'] ?? 0);
    $stored = $hcdcId > 0 ? itemRow($hcdcId) : null;
    $photoFull = null;
    if ($stored !== null) {
        $photoFull = REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $stored['photo_path']);
    }
    check('created item is stored in MySQL', $stored !== null && (int) $stored['user_id'] === $studentId && $stored['title'] === $injectedTitle);
    check('uploaded photo is stored on disk', $photoFull !== null && is_file($photoFull));
    $tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    check('item title cannot inject SQL', is_array($tables) && in_array('items', $tables, true));

    $open = apiRequest($base, 'POST', '/api/items/create.php', $studentCookie, [
        'title' => 'Open textbook ' . $token,
        'description' => $description,
        'category' => 'Books',
        'condition' => 'Like New',
        'visibility' => 'Open to the Community',
        'status' => 'Available',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => $facebookUrl,
    ], ['image' => $image]);
    $openItem = $open['json']['data']['item'] ?? null;
    $openId = (int) ($openItem['id'] ?? 0);
    check('student can create a community item', $open['status'] === 201 && ($openItem['visibility_code'] ?? '') === 'community', (string) $open['body']);

    $communityOpen = apiRequest($base, 'POST', '/api/items/create.php', $communityCookie, [
        'title' => 'Community bag ' . $token,
        'description' => $description,
        'category' => 'Bags',
        'condition' => 'Fair',
        'visibility' => 'community',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => $facebookUrl,
    ], ['photo' => $image]);
    $communityOpenId = (int) ($communityOpen['json']['data']['item']['id'] ?? 0);
    check('community member can create an open item', $communityOpen['status'] === 201, (string) $communityOpen['body']);

    $communityPrivate = apiRequest($base, 'POST', '/api/items/create.php', $communityCookie, [
        'title' => 'Community private item ' . $token,
        'description' => $description,
        'category' => 'Household Items',
        'condition' => 'New',
        'visibility' => 'HCDC Students Only',
        'meeting_place' => $meetingPlace,
        'contact_number' => $contactNumber,
        'facebook_url' => $facebookUrl,
    ], ['photo' => $image]);
    $communityPrivateId = (int) ($communityPrivate['json']['data']['item']['id'] ?? 0);
    check('visibility can be set to HCDC Students Only', $communityPrivate['status'] === 201, (string) $communityPrivate['body']);

    $studentList = apiRequest($base, 'GET', '/api/items/list.php', $studentCookie);
    $studentIds = array_map('intval', array_column($studentList['json']['data']['items'] ?? [], 'id'));
    check(
        'student list includes HCDC and community items',
        $studentList['status'] === 200
            && in_array($hcdcId, $studentIds, true)
            && in_array($openId, $studentIds, true)
            && in_array($communityOpenId, $studentIds, true)
            && in_array($communityPrivateId, $studentIds, true),
        (string) $studentList['body']
    );

    $anonymousList = apiRequest($base, 'GET', '/api/items/list.php');
    $anonymousIds = array_map('intval', array_column($anonymousList['json']['data']['items'] ?? [], 'id'));
    check(
        'anonymous list shows community items but hides HCDC-only items',
        $anonymousList['status'] === 200
            && in_array($openId, $anonymousIds, true)
            && in_array($communityOpenId, $anonymousIds, true)
            && !in_array($hcdcId, $anonymousIds, true)
            && !in_array($communityPrivateId, $anonymousIds, true),
        (string) $anonymousList['body']
    );

    $outsiderList = apiRequest($base, 'GET', '/api/items/list.php', $outsiderCookie);
    $outsiderIds = array_map('intval', array_column($outsiderList['json']['data']['items'] ?? [], 'id'));
    check(
        'community member cannot list HCDC-only items',
        $outsiderList['status'] === 200
            && in_array($openId, $outsiderIds, true)
            && in_array($communityOpenId, $outsiderIds, true)
            && !in_array($hcdcId, $outsiderIds, true)
            && !in_array($communityPrivateId, $outsiderIds, true),
        (string) $outsiderList['body']
    );

    $ownerList = apiRequest($base, 'GET', '/api/items/my-items.php', $communityCookie);
    $ownerIds = array_map('intval', array_column($ownerList['json']['data']['items'] ?? [], 'id'));
    check(
        'my items returns only the caller\'s listings',
        $ownerList['status'] === 200
            && $ownerIds === array_values(array_filter([$communityPrivateId, $communityOpenId]))
            || ($ownerList['status'] === 200 && in_array($communityPrivateId, $ownerIds, true) && in_array($communityOpenId, $ownerIds, true) && !in_array($hcdcId, $ownerIds, true) && !in_array($openId, $ownerIds, true)),
        (string) $ownerList['body']
    );

    $hiddenDetails = apiRequest($base, 'GET', '/api/items/details.php?id=' . $hcdcId, $outsiderCookie);
    check('community member cannot open an HCDC listing', $hiddenDetails['status'] === 404 && ($hiddenDetails['json']['success'] ?? null) === false, (string) $hiddenDetails['body']);
    $anonymousDetails = apiRequest($base, 'GET', '/api/items/details.php?id=' . $hcdcId);
    check('anonymous visitor cannot open an HCDC listing', $anonymousDetails['status'] === 404, (string) $anonymousDetails['body']);

    $visibleDetails = apiRequest($base, 'GET', '/api/items/details.php?id=' . $hcdcId, $studentCookie);
    check(
        'student can open an HCDC listing',
        $visibleDetails['status'] === 200
            && ($visibleDetails['json']['data']['item']['owner'] ?? '') === 'Item Test Student'
            && ($visibleDetails['json']['data']['item']['is_owner'] ?? false) === true
            && ($visibleDetails['json']['data']['item']['meeting_place'] ?? '') === $meetingPlace
            && ($visibleDetails['json']['data']['item']['contact_number'] ?? '') === $contactNumber
            && ($visibleDetails['json']['data']['item']['facebook_url'] ?? '') === $facebookUrl,
        (string) $visibleDetails['body']
    );

    $hiddenPhoto = apiRequest($base, 'GET', '/api/items/photo.php?id=' . $hcdcId, $outsiderCookie);
    check('community member cannot download an HCDC photo', $hiddenPhoto['status'] === 404, (string) $hiddenPhoto['body']);
    $anonymousPhoto = apiRequest($base, 'GET', '/api/items/photo.php?id=' . $hcdcId);
    check('anonymous visitor cannot download an HCDC photo', $anonymousPhoto['status'] === 404, (string) $anonymousPhoto['body']);

    $visiblePhoto = apiRequest($base, 'GET', '/api/items/photo.php?id=' . $hcdcId, $studentCookie);
    check(
        'student can download an allowed photo',
        $visiblePhoto['status'] === 200
            && str_contains(strtolower($visiblePhoto['headers']), 'image/png')
            && str_starts_with($visiblePhoto['body'], "\x89PNG")
    );

    $directPhoto = '';
    if ($stored !== null) {
        $directPhoto = '/storage/item-photos/' . basename((string) $stored['photo_path']);
    }
    $blockedPhoto = apiRequest($base, 'GET', $directPhoto === '' ? '/storage/item-photos/missing.png' : $directPhoto, $studentCookie);
    check('photo files are not served directly', $blockedPhoto['status'] === 403, (string) $blockedPhoto['body']);

    $forbiddenEdit = apiRequest($base, 'POST', '/api/items/update.php', $outsiderCookie, [], [], json_encode([
        'id' => $hcdcId,
        'title' => 'Taken over',
        'user_id' => $outsiderId,
    ], JSON_THROW_ON_ERROR));
    check('another user cannot edit the item', $forbiddenEdit['status'] === 403, (string) $forbiddenEdit['body']);
    check('failed edit does not change the title', itemRow($hcdcId)['title'] === $injectedTitle);

    $forbiddenStatus = apiRequest($base, 'POST', '/api/items/update-status.php', $communityCookie, [], [], json_encode([
        'id' => $hcdcId,
        'availability' => 'Unavailable',
    ], JSON_THROW_ON_ERROR));
    check('another user cannot change availability', $forbiddenStatus['status'] === 403, (string) $forbiddenStatus['body']);

    $forbiddenDelete = apiRequest($base, 'POST', '/api/items/delete.php', $outsiderCookie, [], [], json_encode([
        'id' => $hcdcId,
    ], JSON_THROW_ON_ERROR));
    check('another user cannot delete the item', $forbiddenDelete['status'] === 403 && itemRow($hcdcId) !== null, (string) $forbiddenDelete['body']);

    $originalPath = (string) (itemRow($hcdcId)['photo_path'] ?? '');
    $blankFacebookUpdate = apiRequest($base, 'PUT', '/api/items/update.php', $studentCookie, [], [], json_encode([
        'id' => $hcdcId,
        'facebook_url' => '',
    ], JSON_THROW_ON_ERROR));
    check(
        'item updates reject a blank Facebook profile link',
        $blankFacebookUpdate['status'] === 400
            && isset($blankFacebookUpdate['json']['errors']['facebook_url']),
        (string) $blankFacebookUpdate['body']
    );

    $edited = apiRequest($base, 'PUT', '/api/items/update.php', $studentCookie, [], [], json_encode([
        'id' => $hcdcId,
        'title' => 'Updated HCDC textbook ' . $token,
        'description' => 'Updated description for the same listing.',
        'user_id' => $outsiderId,
        'meeting_place' => 'HCDC Library Entrance',
        'contact_number' => '+63 918 555 0101',
        'facebook_url' => 'https://www.facebook.com/updated.test.owner',
    ], JSON_THROW_ON_ERROR));
    $editedRow = itemRow($hcdcId);
    check(
        'owner can edit and the original photo is kept',
        $edited['status'] === 200
            && ($edited['json']['data']['item']['title'] ?? '') === 'Updated HCDC textbook ' . $token
            && ($edited['json']['data']['item']['meeting_place'] ?? '') === 'HCDC Library Entrance'
            && ($edited['json']['data']['item']['contact_number'] ?? '') === '+63 918 555 0101'
            && ($edited['json']['data']['item']['facebook_url'] ?? '') === 'https://www.facebook.com/updated.test.owner'
            && $editedRow !== null
            && (int) $editedRow['user_id'] === $studentId
            && (string) $editedRow['photo_path'] === $originalPath
            && is_file(REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $originalPath)),
        (string) $edited['body']
    );

    $replaced = apiRequest($base, 'POST', '/api/items/update.php', $studentCookie, [
        'id' => (string) $hcdcId,
        'condition' => 'New',
    ], ['photo' => ['path' => $pngTwo, 'type' => 'image/png', 'name' => 'replacement.png']]);
    $replacedRow = itemRow($hcdcId);
    $newPath = (string) ($replacedRow['photo_path'] ?? '');
    $originalFullPath = REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $originalPath);
    $newFullPath = REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $newPath);
    clearstatcache(true, $originalFullPath);
    clearstatcache(true, $newFullPath);
    check(
        'owner can replace the photo and the old file is removed',
        $replaced['status'] === 200
            && $newPath !== ''
            && $newPath !== $originalPath
        && !is_file($originalFullPath)
        && is_file($newFullPath)
            && ($replacedRow['item_condition'] ?? '') === 'New',
        json_encode([
            'response' => $replaced['body'],
            'original_photo' => $originalPath,
            'new_photo' => $newPath,
        'old_file_exists' => is_file($originalFullPath),
        'new_file_exists' => is_file($newFullPath),
            'condition' => $replacedRow['item_condition'] ?? null,
        ], JSON_UNESCAPED_SLASHES)
    );

    $status = apiRequest($base, 'PATCH', '/api/items/update-status.php', $studentCookie, [], [], json_encode([
        'id' => $hcdcId,
        'availability' => 'Reserved',
    ], JSON_THROW_ON_ERROR));
    $afterStatus = apiRequest($base, 'GET', '/api/items/details.php?id=' . $hcdcId, $studentCookie);
    check(
        'owner can mark an item reserved',
        $status['status'] === 200
            && ($afterStatus['json']['data']['item']['availability'] ?? '') === 'Reserved',
        (string) ($status['body'] . $afterStatus['body'])
    );

    $badStatus = apiRequest($base, 'POST', '/api/items/update-status.php', $studentCookie, [], [], json_encode([
        'id' => $hcdcId,
        'availability' => 'hcdc',
    ], JSON_THROW_ON_ERROR));
    check('availability endpoint rejects visibility values', $badStatus['status'] === 400, (string) $badStatus['body']);

    $opened = apiRequest($base, 'POST', '/api/items/update.php', $communityCookie, [], [], json_encode([
        'id' => $communityPrivateId,
        'visibility' => 'Open to the Community',
    ], JSON_THROW_ON_ERROR));
    $outsiderAfter = apiRequest($base, 'GET', '/api/items/details.php?id=' . $communityPrivateId, $outsiderCookie);
    check(
        'changing visibility to the community makes the listing visible',
        $opened['status'] === 200 && $outsiderAfter['status'] === 200,
        (string) ($opened['body'] . $outsiderAfter['body'])
    );

    $closed = apiRequest($base, 'POST', '/api/items/update.php', $communityCookie, [], [], json_encode([
        'id' => $communityPrivateId,
        'visibility' => 'HCDC Students Only',
    ], JSON_THROW_ON_ERROR));
    $outsiderClosed = apiRequest($base, 'GET', '/api/items/details.php?id=' . $communityPrivateId, $outsiderCookie);
    check(
        'changing visibility back hides the listing again',
        $closed['status'] === 200 && $outsiderClosed['status'] === 404,
        (string) ($closed['body'] . $outsiderClosed['body'])
    );

    $deletePath = (string) (itemRow($openId)['photo_path'] ?? '');
    $deleted = apiRequest($base, 'DELETE', '/api/items/delete.php?id=' . $openId, $studentCookie);
    check(
        'owner can delete an item and its photo',
        $deleted['status'] === 200
            && ($deleted['json']['success'] ?? false) === true
            && itemRow($openId) === null
            && ($deletePath === '' || !is_file(REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $deletePath))),
        (string) $deleted['body']
    );

    echo PHP_EOL . 'Sample create response:' . PHP_EOL . $created['body'] . PHP_EOL;
} catch (Throwable $exception) {
    check('verification completed without a crash', false, $exception->getMessage());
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

    if ($userIds !== []) {
        try {
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $paths = db()->prepare("SELECT photo_path FROM items WHERE user_id IN ($placeholders)");
            $paths->execute($userIds);
            foreach ($paths->fetchAll(PDO::FETCH_COLUMN) as $relative) {
                if (is_string($relative) && $relative !== '') {
                    removeStoredPhoto($relative);
                }
            }
            $deleteItems = db()->prepare("DELETE FROM items WHERE user_id IN ($placeholders)");
            $deleteItems->execute($userIds);
            $deleteUsers = db()->prepare("DELETE FROM users WHERE id IN ($placeholders)");
            $deleteUsers->execute($userIds);
        } catch (Throwable $cleanupError) {
            fwrite(STDERR, 'Cleanup failed: ' . $cleanupError->getMessage() . PHP_EOL);
            $failures++;
        }
    }

    foreach ([
        sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item.png',
        sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item-2.png',
        sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item.txt',
        sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekindle-item-big.bin',
    ] as $tempFile) {
        if (is_file($tempFile)) {
            unlink($tempFile);
        }
    }
}

echo PHP_EOL . ($failures === 0 ? 'All item API checks passed.' : "{$failures} check(s) failed.") . PHP_EOL;
exit($failures === 0 ? 0 : 1);
