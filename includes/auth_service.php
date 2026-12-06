<?php
declare(strict_types=1);

function authUserPayload(array $user): array
{
    return [
        'id' => (int) $user['id'],
        'fullName' => (string) $user['full_name'],
        'email' => (string) $user['email'],
        'type' => (string) $user['type'],
    ];
}

function normalizedUserName(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $cleaned = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($value));
    if (!is_string($cleaned)) {
        return null;
    }

    return trim($cleaned);
}

function normalizedUserEmail(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $email = strtolower(trim($value));
    if (strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return null;
    }

    return $email;
}

function userTypeForEmail(string $email): string
{
    return str_ends_with(strtolower($email), '@hcdc.edu.ph') ? 'Student' : 'Community';
}

function registerUser(array $input): array
{
    $name = normalizedUserName($input['fullName'] ?? $input['full_name'] ?? null);
    $email = normalizedUserEmail($input['email'] ?? null);
    $password = $input['password'] ?? null;
    $errors = [];

    if ($name === null || $name === '' || mb_strlen($name) > 150) {
        $errors['fullName'] = 'Enter a name between 1 and 150 characters.';
    }
    if ($email === null) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        $errors['password'] = 'Password must be between 8 and 72 characters.';
    }
    if ($errors !== []) {
        return ['ok' => false, 'status' => 400, 'message' => 'Unable to create account.', 'errors' => $errors];
    }

    $type = userTypeForEmail($email);

    try {
        $statement = db()->prepare(
            'INSERT INTO users (full_name, email, password_hash, user_type)
             VALUES (:full_name, :email, :password_hash, :user_type)'
        );
        $statement->execute([
            'full_name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'user_type' => $type,
        ]);
        $id = (int) db()->lastInsertId();
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'Unable to create account.',
                'errors' => ['email' => 'An account with this email already exists.'],
            ];
        }
        error_log('[rekindle] registration failed: ' . $exception->getMessage());
        return ['ok' => false, 'status' => 500, 'message' => 'An unexpected error occurred.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $id];

    return ['ok' => true, 'user' => requireUser()];
}

function loginUser(array $input): array
{
    $email = normalizedUserEmail($input['email'] ?? null);
    $password = $input['password'] ?? null;
    if ($email === null || !is_string($password) || $password === '' || strlen($password) > 72) {
        return ['ok' => false, 'status' => 401, 'message' => 'Invalid email or password.'];
    }

    try {
        $statement = db()->prepare(
            'SELECT id, password_hash FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
    } catch (PDOException $exception) {
        error_log('[rekindle] login lookup failed: ' . $exception->getMessage());
        return ['ok' => false, 'status' => 500, 'message' => 'An unexpected error occurred.'];
    }

    static $dummyHash = null;
    if ($dummyHash === null) {
        $dummyHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    }
    $hash = $row === false ? $dummyHash : (string) $row['password_hash'];
    if (!password_verify($password, $hash) || $row === false) {
        return ['ok' => false, 'status' => 401, 'message' => 'Invalid email or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int) $row['id']];

    return ['ok' => true, 'user' => requireUser()];
}

function updateUserProfile(array $user, array $input): array
{
    $name = normalizedUserName($input['fullName'] ?? null);
    $email = normalizedUserEmail($input['email'] ?? null);
    $currentPassword = $input['currentPassword'] ?? '';
    $newPassword = $input['newPassword'] ?? '';
    $confirmPassword = $input['confirmPassword'] ?? '';
    $errors = [];

    if ($name === null || $name === '' || mb_strlen($name) > 150) {
        $errors['fullName'] = 'Enter a name between 1 and 150 characters.';
    }
    if ($email === null) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmPassword)) {
        $errors['password'] = 'Password fields must be text.';
        $currentPassword = '';
        $newPassword = '';
        $confirmPassword = '';
    }
    if ($newPassword !== '' && (strlen($newPassword) < 8 || strlen($newPassword) > 72)) {
        $errors['newPassword'] = 'New password must be between 8 and 72 characters.';
    }
    if ($newPassword !== '' && $newPassword !== $confirmPassword) {
        $errors['confirmPassword'] = 'Passwords do not match.';
    }
    if ($errors !== []) {
        return ['ok' => false, 'status' => 400, 'message' => 'Unable to update profile.', 'errors' => $errors];
    }

    try {
        $statement = db()->prepare(
            'SELECT email, user_type, password_hash
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $user['id']]);
        $account = $statement->fetch();
    } catch (PDOException $exception) {
        error_log('[rekindle] profile lookup failed: ' . $exception->getMessage());
        return ['ok' => false, 'status' => 500, 'message' => 'An unexpected error occurred.'];
    }

    if ($account === false) {
        return ['ok' => false, 'status' => 401, 'message' => 'Authentication required.'];
    }

    $accountType = (string) $account['user_type'];
    $passwordHash = (string) $account['password_hash'];
    $emailChanged = $email !== strtolower((string) $account['email']);
    $passwordChanged = $newPassword !== '';
    if (
        ($emailChanged || $passwordChanged)
        && ($currentPassword === '' || !password_verify($currentPassword, $passwordHash))
    ) {
        return requestError(400, 'Unable to update profile.', [
            'currentPassword' => 'Enter your current password to change your email or password.',
        ]);
    }

    if ($emailChanged && userTypeForEmail($email) !== $accountType) {
        return requestError(400, 'Unable to update profile.', [
            'email' => 'Your email must keep the account type assigned when you registered.',
        ]);
    }

    $updatedPasswordHash = $passwordChanged
        ? password_hash($newPassword, PASSWORD_DEFAULT)
        : $passwordHash;

    try {
        $statement = db()->prepare(
            'UPDATE users
             SET full_name = :full_name,
                 email = :email,
                 user_type = :user_type,
                 password_hash = :password_hash
             WHERE id = :id'
        );
        $statement->execute([
            'full_name' => $name,
            'email' => $email,
            'user_type' => $accountType,
            'password_hash' => $updatedPasswordHash,
            'id' => $user['id'],
        ]);
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            return requestError(409, 'Unable to update profile.', [
                'email' => 'An account with this email already exists.',
            ]);
        }
        error_log('[rekindle] profile update failed: ' . $exception->getMessage());
        return requestError(500, 'An unexpected error occurred.');
    }

    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int) $user['id']];

    $updatedUser = requireUser();

    return ['ok' => true, 'user' => $updatedUser];
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}
