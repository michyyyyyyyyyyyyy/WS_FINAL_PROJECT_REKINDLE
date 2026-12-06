<?php
declare(strict_types=1);

/**
 * Session contract for the authentication module.
 *
 * This file does not log users in. Login, registration, and logout belong to
 * the authentication module. After a successful login that module should store
 * the database user id in the PHP session, for example:
 *
 *   $_SESSION['user'] = ['id' => 12];
 *
 * Also accepted: $_SESSION['user']['user_id'] or $_SESSION['user_id'].
 *
 * Display name, email, and Student/Community type are read from the users
 * table for that id. Values posted by the browser, including any user id in
 * an item form, are never used as the owner of an item.
 */
function requireUser(): array
{
    $user = currentUser();
    if ($user === null) {
        jsonFail(401, 'Authentication required.');
    }

    return $user;
}

function currentUser(): ?array
{
    $id = sessionUserId();
    if ($id === null) {
        return null;
    }

    try {
        $statement = db()->prepare(
            'SELECT id, full_name, email, user_type
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
    } catch (PDOException $exception) {
        error_log('[rekindle] auth lookup failed: ' . $exception->getMessage());
        jsonFail(500, 'An unexpected error occurred.');
    }

    if ($row === false) {
        unset($_SESSION['user'], $_SESSION['user_id']);
        return null;
    }

    $email = strtolower(trim((string) $row['email']));
    $isStudent = (string) $row['user_type'] === 'Student' || str_ends_with($email, '@hcdc.edu.ph');

    return [
        'id' => (int) $row['id'],
        'full_name' => (string) $row['full_name'],
        'email' => (string) $row['email'],
        'type' => $isStudent ? 'Student' : 'Community',
        'is_student' => $isStudent,
    ];
}

function sessionUserId(): ?int
{
    $id = null;
    $sessionUser = $_SESSION['user'] ?? null;
    if (is_array($sessionUser)) {
        $id = $sessionUser['id'] ?? $sessionUser['user_id'] ?? null;
    }
    if ($id === null && isset($_SESSION['user_id'])) {
        $id = $_SESSION['user_id'];
    }
    if (!is_numeric($id)) {
        return null;
    }

    $id = (int) $id;
    return $id > 0 ? $id : null;
}
