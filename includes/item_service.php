<?php
declare(strict_types=1);

const ITEM_MAX_PHOTO_BYTES = 5242880;
const ITEM_PHOTO_DIRECTORY = 'storage/item-photos';
const ITEM_ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];

function itemCategories(): array
{
    return [
        'Clothing',
        'Books',
        'School Supplies',
        'Bags',
        'Household Items',
        'Electronics',
        'Other',
    ];
}

function canonicalCategory(string $value): ?string
{
    $key = strtolower(trim($value));
    $map = [
        'clothing' => 'Clothing',
        'clothes' => 'Clothing',
        'books' => 'Books',
        'book' => 'Books',
        'school supplies' => 'School Supplies',
        'school supply' => 'School Supplies',
        'bags' => 'Bags',
        'bag' => 'Bags',
        'household items' => 'Household Items',
        'household' => 'Household Items',
        'electronics' => 'Electronics',
        'other' => 'Other',
    ];

    return $map[$key] ?? null;
}

function canonicalCondition(string $value): ?string
{
    $key = strtolower(trim($value));
    $map = [
        'new' => 'New',
        'like new' => 'Like New',
        'used - like new' => 'Like New',
        'used - very good' => 'Like New',
        'good' => 'Good',
        'used - good' => 'Good',
        'fair' => 'Fair',
        'used - fair' => 'Fair',
        'used - acceptable' => 'Fair',
        'used - worn' => 'Fair',
    ];

    return $map[$key] ?? null;
}

function canonicalAvailability(string $value): ?string
{
    $key = strtolower(trim($value));
    $map = [
        'available' => 'Available',
        'reserved' => 'Reserved',
        'unavailable' => 'Unavailable',
    ];

    return $map[$key] ?? null;
}

function canonicalVisibility(string $value): ?string
{
    $key = strtolower(trim($value));
    $map = [
        'hcdc_students' => 'hcdc_students',
        'hcdc students only' => 'hcdc_students',
        'hcdc only' => 'hcdc_students',
        'hcdc' => 'hcdc_students',
        'students' => 'hcdc_students',
        'student' => 'hcdc_students',
        'community' => 'community',
        'open to the community' => 'community',
        'open' => 'community',
    ];

    return $map[$key] ?? null;
}

function cleanItemText(string $value): string
{
    $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
    $cleaned = preg_replace("/[\x00-\x08\x0B\x0C\x0E-\x1F]/", '', $value);

    return $cleaned ?? '';
}

function itemError(int $status, string $message, array $errors = []): array
{
    $result = [
        'ok' => false,
        'status' => $status,
        'message' => $message,
    ];
    if ($errors !== []) {
        $result['errors'] = $errors;
    }

    return $result;
}

function positiveInt(mixed $value): ?int
{
    if (is_int($value) && $value > 0) {
        return $value;
    }
    if (is_string($value) && preg_match('/^\d+$/', $value) === 1) {
        $number = (int) $value;
        return $number > 0 ? $number : null;
    }
    if (is_float($value) && $value > 0 && floor($value) === $value) {
        return (int) $value;
    }

    return null;
}

function requestedItemId(array $input): ?int
{
    if (array_key_exists('id', $input)) {
        return positiveInt($input['id']);
    }
    if (array_key_exists('item_id', $input)) {
        return positiveInt($input['item_id']);
    }

    return null;
}

function createItem(array $user, array $input, ?array $file): array
{
    if (requestIsTooLarge()) {
        return itemError(413, 'Unable to create item.', [
            'photo' => 'The upload exceeds the server size limit.',
        ]);
    }

    $parsed = collectItemFields($input, null);
    if ($parsed['errors'] !== []) {
        return itemError(400, 'Unable to create item.', $parsed['errors']);
    }

    $photo = storeItemPhoto($file, false);
    if (!$photo['ok']) {
        return itemError(400, 'Unable to create item.', ['photo' => $photo['message']]);
    }

    $pdo = db();
    try {
        $categoryId = categoryIdByName($pdo, $parsed['fields']['category']);
        if ($categoryId === null) {
            removeStoredPhoto($photo['path']);
            return itemError(400, 'Unable to create item.', [
                'category' => 'Please select a valid category.',
            ]);
        }

        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'INSERT INTO items (
                user_id, category_id, title, description, item_condition,
                photo_path, availability, visibility, meeting_place, contact_number, facebook_url
             ) VALUES (
                :user_id, :category_id, :title, :description, :item_condition,
                :photo_path, :availability, :visibility, :meeting_place, :contact_number, :facebook_url
             )'
        );
        $statement->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $statement->bindValue(':title', $parsed['fields']['title']);
        $statement->bindValue(':description', $parsed['fields']['description']);
        $statement->bindValue(':item_condition', $parsed['fields']['condition']);
        $statement->bindValue(':photo_path', $photo['path']);
        $statement->bindValue(':availability', $parsed['fields']['availability']);
        $statement->bindValue(':visibility', $parsed['fields']['visibility']);
        $statement->bindValue(':meeting_place', $parsed['fields']['meeting_place']);
        $statement->bindValue(':contact_number', $parsed['fields']['contact_number']);
        if ($parsed['fields']['facebook_url'] === '') {
            $statement->bindValue(':facebook_url', null, PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':facebook_url', $parsed['fields']['facebook_url']);
        }
        $statement->execute();
        $id = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        removeStoredPhoto($photo['path']);
        throw $exception;
    }

    $item = findItemById($pdo, $id);
    if ($item === null) {
        return itemError(500, 'Unable to create item.');
    }

    return [
        'ok' => true,
        'item' => formatItem($item, $user),
    ];
}

function listVisibleItems(array $user, array $input): array
{
    $filters = [];
    $where = [visibilitySql()];
    $params = visibilityParams($user);

    if (isset($input['category']) && trim((string) $input['category']) !== '' && (string) $input['category'] !== 'All') {
        $category = canonicalCategory((string) $input['category']);
        if ($category === null) {
            return itemError(400, 'Unable to retrieve items.', [
                'category' => 'Please select a valid category.',
            ]);
        }
        $where[] = 'c.name = :category';
        $filters['category'] = $category;
    }

    if (isset($input['availability']) && trim((string) $input['availability']) !== '') {
        $availability = canonicalAvailability((string) $input['availability']);
        if ($availability === null) {
            return itemError(400, 'Unable to retrieve items.', [
                'availability' => 'Invalid availability status.',
            ]);
        }
        $where[] = 'i.availability = :availability';
        $filters['availability'] = $availability;
    }

    $search = trim((string) ($input['q'] ?? $input['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(i.title LIKE :search_title OR i.description LIKE :search_description)';
        $like = '%' . addcslashes(mb_substr($search, 0, 100), '%_\\') . '%';
        $filters['search_title'] = $like;
        $filters['search_description'] = $like;
    }

    $sql = itemSelectSql() . ' WHERE ' . implode(' AND ', $where)
        . ' ORDER BY i.created_at DESC, i.id DESC LIMIT 500';
    $statement = db()->prepare($sql);
    bindVisibility($statement, $params);
    foreach ($filters as $name => $value) {
        $statement->bindValue(':' . $name, $value);
    }
    $statement->execute();

    $items = [];
    foreach ($statement->fetchAll() as $row) {
        $items[] = formatItem($row, $user);
    }

    return ['ok' => true, 'items' => $items];
}

function listMyItems(array $user): array
{
    $statement = db()->prepare(
        itemSelectSql() . ' WHERE i.user_id = :user_id ORDER BY i.created_at DESC, i.id DESC LIMIT 500'
    );
    $statement->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
    $statement->execute();

    $items = [];
    foreach ($statement->fetchAll() as $row) {
        $items[] = formatItem($row, $user);
    }

    return ['ok' => true, 'items' => $items];
}

function getVisibleItem(array $user, array $input): array
{
    $id = requestedItemId($input);
    if ($id === null) {
        return itemError(400, 'A valid item id is required.');
    }

    $item = findVisibleItem(db(), $user, $id);
    if ($item === null) {
        return itemError(404, 'Item not found.');
    }

    return ['ok' => true, 'item' => formatItem($item, $user), 'row' => $item];
}

function updateItem(array $user, array $input, ?array $file): array
{
    if (requestIsTooLarge()) {
        return itemError(413, 'Unable to update item.', [
            'photo' => 'The upload exceeds the server size limit.',
        ]);
    }

    $id = requestedItemId($input);
    if ($id === null) {
        return itemError(400, 'A valid item id is required.');
    }

    $pdo = db();
    $existing = findItemById($pdo, $id);
    if ($existing === null) {
        return itemError(404, 'Item not found.');
    }
    if ((int) $existing['user_id'] !== (int) $user['id']) {
        return itemError(403, 'You can only edit items you posted.');
    }

    $parsed = collectItemFields($input, $existing);
    if ($parsed['errors'] !== []) {
        return itemError(400, 'Unable to update item.', $parsed['errors']);
    }
    if (
        (string) $existing['availability'] !== $parsed['fields']['availability']
        && hasAcceptedItemRequest($pdo, $id)
    ) {
        return itemError(409, 'Update the accepted request before changing item availability.');
    }

    $newPhoto = null;
    if (hasUploadedPhoto($file)) {
        $photo = storeItemPhoto($file, false);
        if (!$photo['ok']) {
            return itemError(400, 'Unable to update item.', ['photo' => $photo['message']]);
        }
        $newPhoto = $photo['path'];
    }

    $categoryId = categoryIdByName($pdo, $parsed['fields']['category']);
    if ($categoryId === null) {
        removeStoredPhoto($newPhoto);
        return itemError(400, 'Unable to update item.', [
            'category' => 'Please select a valid category.',
        ]);
    }

    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT user_id, availability FROM items WHERE id = :id FOR UPDATE');
        $lock->bindValue(':id', $id, PDO::PARAM_INT);
        $lock->execute();
        $lockedItem = $lock->fetch();
        if ($lockedItem === false || (int) $lockedItem['user_id'] !== (int) $user['id']) {
            $pdo->rollBack();
            removeStoredPhoto($newPhoto);
            return itemError(404, 'Item not found.');
        }
        if (
            (string) $lockedItem['availability'] !== $parsed['fields']['availability']
            && hasAcceptedItemRequest($pdo, $id)
        ) {
            $pdo->rollBack();
            removeStoredPhoto($newPhoto);
            return itemError(409, 'Update the accepted request before changing item availability.');
        }

        $statement = $pdo->prepare(
            'UPDATE items
             SET category_id = :category_id,
                 title = :title,
                 description = :description,
                 item_condition = :item_condition,
                 photo_path = :photo_path,
                 availability = :availability,
                 visibility = :visibility,
                 meeting_place = :meeting_place,
                 contact_number = :contact_number,
                 facebook_url = :facebook_url
             WHERE id = :id AND user_id = :user_id'
        );
        $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $statement->bindValue(':title', $parsed['fields']['title']);
        $statement->bindValue(':description', $parsed['fields']['description']);
        $statement->bindValue(':item_condition', $parsed['fields']['condition']);
        $photoPath = $newPhoto ?? $existing['photo_path'];
        if ($photoPath === null || $photoPath === '') {
            $statement->bindValue(':photo_path', null, PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':photo_path', $photoPath);
        }
        $statement->bindValue(':availability', $parsed['fields']['availability']);
        $statement->bindValue(':visibility', $parsed['fields']['visibility']);
        $statement->bindValue(':meeting_place', $parsed['fields']['meeting_place']);
        $statement->bindValue(':contact_number', $parsed['fields']['contact_number']);
        if ($parsed['fields']['facebook_url'] === '') {
            $statement->bindValue(':facebook_url', null, PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':facebook_url', $parsed['fields']['facebook_url']);
        }
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        $statement->execute();

        $updated = findItemById($pdo, $id);
        if ($updated === null || (int) $updated['user_id'] !== (int) $user['id']) {
            $pdo->rollBack();
            removeStoredPhoto($newPhoto);
            return itemError(403, 'You can only edit items you posted.');
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        removeStoredPhoto($newPhoto);
        throw $exception;
    }

    if ($newPhoto !== null && $existing['photo_path'] !== null && $existing['photo_path'] !== $newPhoto) {
        removeStoredPhoto((string) $existing['photo_path']);
    }

    return ['ok' => true, 'item' => formatItem($updated, $user)];
}

function updateItemAvailability(array $user, array $input): array
{
    $id = requestedItemId($input);
    if ($id === null) {
        return itemError(400, 'A valid item id is required.');
    }

    $raw = $input['availability'] ?? $input['status'] ?? null;
    $availability = is_string($raw) || is_numeric($raw) ? canonicalAvailability((string) $raw) : null;
    if ($availability === null) {
        return itemError(400, 'Unable to update availability.', [
            'availability' => 'Availability must be Available, Reserved, or Unavailable.',
        ]);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT user_id, availability FROM items WHERE id = :id FOR UPDATE');
        $lock->bindValue(':id', $id, PDO::PARAM_INT);
        $lock->execute();
        $existing = $lock->fetch();
        if ($existing === false) {
            $pdo->rollBack();
            return itemError(404, 'Item not found.');
        }
        if ((int) $existing['user_id'] !== (int) $user['id']) {
            $pdo->rollBack();
            return itemError(403, 'You can only change availability for items you posted.');
        }
        if (
            (string) $existing['availability'] !== $availability
            && hasAcceptedItemRequest($pdo, $id)
        ) {
            $pdo->rollBack();
            return itemError(409, 'Update the accepted request before changing item availability.');
        }

        $statement = $pdo->prepare(
            'UPDATE items
             SET availability = :availability
             WHERE id = :id AND user_id = :user_id'
        );
        $statement->bindValue(':availability', $availability);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        $statement->execute();

        $updated = findItemById($pdo, $id);
        if ($updated === null || (string) $updated['availability'] !== $availability) {
            $pdo->rollBack();
            return itemError(500, 'Unable to update availability.');
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return ['ok' => true, 'item' => formatItem($updated, $user)];
}

function deleteItem(array $user, array $input): array
{
    $id = requestedItemId($input);
    if ($id === null) {
        return itemError(400, 'A valid item id is required.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT user_id, photo_path FROM items WHERE id = :id FOR UPDATE');
        $lock->bindValue(':id', $id, PDO::PARAM_INT);
        $lock->execute();
        $existing = $lock->fetch();
        if ($existing === false) {
            $pdo->rollBack();
            return itemError(404, 'Item not found.');
        }
        if ((int) $existing['user_id'] !== (int) $user['id']) {
            $pdo->rollBack();
            return itemError(403, 'You can only delete items you posted.');
        }
        if (hasItemRequestHistory($pdo, $id)) {
            $pdo->rollBack();
            return itemError(409, 'Items with request history cannot be deleted.');
        }

        $statement = $pdo->prepare('DELETE FROM items WHERE id = :id AND user_id = :user_id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $user['id'], PDO::PARAM_INT);
        $statement->execute();

        if ($statement->rowCount() < 1) {
            $pdo->rollBack();
            return itemError(403, 'You can only delete items you posted.');
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    if ($existing['photo_path'] !== null) {
        removeStoredPhoto((string) $existing['photo_path']);
    }

    return ['ok' => true, 'id' => $id];
}

function hasItemRequestHistory(PDO $pdo, int $itemId): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM item_requests WHERE item_id = :item_id LIMIT 1');
    $statement->bindValue(':item_id', $itemId, PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchColumn() !== false;
}

function hasAcceptedItemRequest(PDO $pdo, int $itemId): bool
{
    $statement = $pdo->prepare(
        'SELECT 1 FROM item_requests WHERE item_id = :item_id AND status = \'Accepted\' LIMIT 1'
    );
    $statement->bindValue(':item_id', $itemId, PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchColumn() !== false;
}

function streamItemPhoto(array $user, array $input): void
{
    $result = getVisibleItem($user, $input);
    if (!$result['ok']) {
        jsonFail($result['status'], $result['message'], $result['errors'] ?? null);
    }

    $relative = (string) ($result['row']['photo_path'] ?? '');
    $fullPath = storedPhotoPath($relative);
    if ($fullPath === null) {
        jsonFail(404, 'Item photo not found.');
    }

    $mime = imageMime($fullPath);
    if ($mime === null || !isset(ITEM_ALLOWED_MIME[$mime])) {
        jsonFail(404, 'Item photo not found.');
    }

    $extension = ITEM_ALLOWED_MIME[$mime];
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($fullPath));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="item-' . (int) $result['row']['id'] . '.' . $extension . '"');
    header('Cache-Control: private, no-store');
    readfile($fullPath);
    exit;
}

function collectItemFields(array $input, ?array $existing): array
{
    $creating = $existing === null;
    $errors = [];

    $title = $creating || array_key_exists('title', $input)
        ? cleanItemText((string) ($input['title'] ?? ''))
        : (string) $existing['title'];
    if ($creating || array_key_exists('title', $input)) {
        $length = mb_strlen($title);
        if ($title === '') {
            $errors['title'] = 'Item title is required.';
        } elseif ($length < 3) {
            $errors['title'] = 'Item title must be at least 3 characters.';
        } elseif ($length > 150) {
            $errors['title'] = 'Item title must be 150 characters or fewer.';
        }
    }

    $description = $creating || array_key_exists('description', $input)
        ? cleanItemText((string) ($input['description'] ?? ''))
        : (string) $existing['description'];
    if ($creating || array_key_exists('description', $input)) {
        $length = mb_strlen($description);
        if ($description === '') {
            $errors['description'] = 'Item description is required.';
        } elseif ($length < 10) {
            $errors['description'] = 'Item description must be at least 10 characters.';
        } elseif ($length > 5000) {
            $errors['description'] = 'Item description must be 5000 characters or fewer.';
        }
    }

    if ($creating || array_key_exists('category', $input) || array_key_exists('category_id', $input)) {
        $category = resolveCategoryName($input);
        if ($category === null) {
            $errors['category'] = 'Please select a valid category.';
            $category = $creating ? '' : (string) $existing['category_name'];
        }
    } else {
        $category = (string) $existing['category_name'];
    }

    if ($creating || array_key_exists('condition', $input)) {
        $condition = canonicalCondition((string) ($input['condition'] ?? ''));
        if ($condition === null) {
            $errors['condition'] = 'Condition must be New, Like New, Good, or Fair.';
            $condition = $creating ? '' : (string) $existing['item_condition'];
        }
    } else {
        $condition = (string) $existing['item_condition'];
    }

    [$visibility, $visibilityError] = resolveVisibility(
        $input,
        $creating ? null : (string) $existing['visibility']
    );
    if ($visibilityError !== null) {
        $errors['visibility'] = $visibilityError;
    }

    [$availability, $availabilityError] = resolveAvailability(
        $input,
        $creating ? 'Available' : (string) $existing['availability']
    );
    if ($availabilityError !== null) {
        $errors['availability'] = $availabilityError;
    }

    if (
        array_key_exists('availability', $input)
        && trim((string) $input['availability']) !== ''
        && canonicalAvailability((string) $input['availability']) === null
        && canonicalVisibility((string) $input['availability']) === null
    ) {
        $errors['availability'] = 'Invalid availability or visibility value.';
    }

    $meetingPlace = $creating || array_key_exists('meeting_place', $input)
        ? cleanItemText((string) ($input['meeting_place'] ?? ''))
        : (string) ($existing['meeting_place'] ?? '');
    if ($creating || array_key_exists('meeting_place', $input)) {
        $length = mb_strlen($meetingPlace);
        if ($meetingPlace === '') {
            $errors['meeting_place'] = 'A meeting place is required.';
        } elseif ($length > 255) {
            $errors['meeting_place'] = 'Meeting place must be 255 characters or fewer.';
        }
    }

    $contactNumber = $creating || array_key_exists('contact_number', $input)
        ? trim((string) ($input['contact_number'] ?? ''))
        : (string) ($existing['contact_number'] ?? '');
    if ($creating || array_key_exists('contact_number', $input)) {
        $digitCount = preg_match_all('/[0-9]/', $contactNumber);
        if ($contactNumber === '') {
            $errors['contact_number'] = 'A contact number is required.';
        } elseif (
            mb_strlen($contactNumber) > 32
            || preg_match('/^\+?[0-9][0-9(). -]{5,30}$/', $contactNumber) !== 1
            || $digitCount < 7
            || $digitCount > 15
        ) {
            $errors['contact_number'] = 'Enter a valid phone number using digits and common phone punctuation.';
        }
    }

    $facebookUrl = $creating || array_key_exists('facebook_url', $input)
        ? trim((string) ($input['facebook_url'] ?? ''))
        : (string) ($existing['facebook_url'] ?? '');
    if ($creating || array_key_exists('facebook_url', $input)) {
        if ($facebookUrl === '') {
            $errors['facebook_url'] = 'A Facebook profile link is required.';
        } elseif (mb_strlen($facebookUrl) > 2048 || !validFacebookUrl($facebookUrl)) {
            $errors['facebook_url'] = 'Enter a valid HTTPS link to a Facebook profile or page.';
        }
    }

    return [
        'errors' => $errors,
        'fields' => [
            'title' => $title,
            'description' => $description,
            'category' => $category ?? '',
            'condition' => $condition ?? '',
            'visibility' => $visibility ?? 'community',
            'availability' => $availability ?? 'Available',
            'meeting_place' => $meetingPlace,
            'contact_number' => $contactNumber,
            'facebook_url' => $facebookUrl,
        ],
    ];
}

function validFacebookUrl(string $value): bool
{
    if (filter_var($value, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $parts = parse_url($value);
    if (
        !is_array($parts)
        || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
        || isset($parts['user'])
        || isset($parts['pass'])
    ) {
        return false;
    }

    return in_array(strtolower((string) ($parts['host'] ?? '')), [
        'facebook.com',
        'www.facebook.com',
        'm.facebook.com',
        'fb.com',
        'www.fb.com',
        'fb.me',
    ], true);
}

function resolveCategoryName(array $input): ?string
{
    if (array_key_exists('category', $input) && trim((string) $input['category']) !== '') {
        return canonicalCategory((string) $input['category']);
    }
    if (array_key_exists('category_id', $input)) {
        $id = positiveInt($input['category_id']);
        if ($id === null) {
            return null;
        }
        $statement = db()->prepare('SELECT name FROM categories WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $name = $statement->fetchColumn();
        if (!is_string($name)) {
            return null;
        }

        return in_array($name, itemCategories(), true) ? $name : null;
    }

    return null;
}

function resolveVisibility(array $input, ?string $current): array
{
    $raw = null;
    if (array_key_exists('visibility', $input) && trim((string) $input['visibility']) !== '') {
        $raw = (string) $input['visibility'];
    } elseif (array_key_exists('type', $input) && trim((string) $input['type']) !== '') {
        $raw = (string) $input['type'];
    } elseif (
        array_key_exists('availability', $input)
        && canonicalVisibility((string) $input['availability']) !== null
    ) {
        $raw = (string) $input['availability'];
    }

    if ($raw === null) {
        if ($current === null) {
            return [null, 'Item visibility is required.'];
        }
        return [$current, null];
    }

    $visibility = canonicalVisibility($raw);
    if ($visibility === null) {
        return [null, 'Visibility must be HCDC Students Only or Open to the Community.'];
    }

    return [$visibility, null];
}

function resolveAvailability(array $input, string $current): array
{
    $raw = null;
    if (array_key_exists('status', $input) && trim((string) $input['status']) !== '') {
        $raw = (string) $input['status'];
    } elseif (array_key_exists('availability_status', $input) && trim((string) $input['availability_status']) !== '') {
        $raw = (string) $input['availability_status'];
    } elseif (
        array_key_exists('availability', $input)
        && canonicalAvailability((string) $input['availability']) !== null
    ) {
        $raw = (string) $input['availability'];
    }

    if ($raw === null) {
        return [$current, null];
    }

    $availability = canonicalAvailability($raw);
    if ($availability === null) {
        return [null, 'Availability must be Available, Reserved, or Unavailable.'];
    }

    return [$availability, null];
}

function categoryIdByName(PDO $pdo, string $name): ?int
{
    $statement = $pdo->prepare('SELECT id FROM categories WHERE name = :name LIMIT 1');
    $statement->bindValue(':name', $name);
    $statement->execute();
    $id = $statement->fetchColumn();

    return is_numeric($id) ? (int) $id : null;
}

function itemSelectSql(): string
{
    return 'SELECT i.id, i.user_id, i.category_id, i.title, i.description, i.item_condition,
            i.photo_path, i.availability, i.visibility, i.meeting_place, i.contact_number,
            i.facebook_url, i.created_at, i.updated_at,
            c.name AS category_name, u.full_name AS owner_name
        FROM items i
        INNER JOIN categories c ON c.id = i.category_id
        INNER JOIN users u ON u.id = i.user_id';
}

function visibilitySql(): string
{
    return '(i.user_id = :viewer_id OR i.visibility = \'community\' OR (:is_student = 1 AND i.visibility = \'hcdc_students\'))';
}

function visibilityParams(array $user): array
{
    return [
        'viewer_id' => (int) $user['id'],
        'is_student' => $user['is_student'] ? 1 : 0,
    ];
}

function bindVisibility(PDOStatement $statement, array $params): void
{
    $statement->bindValue(':viewer_id', $params['viewer_id'], PDO::PARAM_INT);
    $statement->bindValue(':is_student', $params['is_student'], PDO::PARAM_INT);
}

function findItemById(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare(itemSelectSql() . ' WHERE i.id = :id LIMIT 1');
    $statement->bindValue(':id', $id, PDO::PARAM_INT);
    $statement->execute();
    $row = $statement->fetch();

    return $row === false ? null : $row;
}

function findVisibleItem(PDO $pdo, array $user, int $id): ?array
{
    $statement = $pdo->prepare(itemSelectSql() . ' WHERE i.id = :id AND ' . visibilitySql() . ' LIMIT 1');
    $statement->bindValue(':id', $id, PDO::PARAM_INT);
    bindVisibility($statement, visibilityParams($user));
    $statement->execute();
    $row = $statement->fetch();

    return $row === false ? null : $row;
}

function formatItem(array $row, array $viewer): array
{
    $id = (int) $row['id'];
    $hasPhoto = trim((string) ($row['photo_path'] ?? '')) !== '';
    $photo = $hasPhoto ? '/api/items/photo.php?id=' . $id : null;
    $visibility = (string) $row['visibility'];
    $studentOnly = $visibility === 'hcdc_students';

    return [
        'id' => $id,
        'owner_id' => (int) $row['user_id'],
        'owner' => (string) $row['owner_name'],
        'owner_info' => [
            'id' => (int) $row['user_id'],
            'full_name' => (string) $row['owner_name'],
        ],
        'title' => (string) $row['title'],
        'name' => (string) $row['title'],
        'description' => (string) $row['description'],
        'category_id' => (int) $row['category_id'],
        'category' => (string) $row['category_name'],
        'condition' => (string) $row['item_condition'],
        'meeting_place' => (string) ($row['meeting_place'] ?? ''),
        'contact_number' => (string) ($row['contact_number'] ?? ''),
        'facebook_url' => isset($row['facebook_url']) ? (string) $row['facebook_url'] : null,
        'photo' => $photo,
        'imageUrl' => $photo,
        'availability' => (string) $row['availability'],
        'visibility' => $studentOnly ? 'HCDC Students Only' : 'Open to the Community',
        'visibility_code' => $visibility,
        'type' => $studentOnly ? 'HCDC Only' : 'Community',
        'is_owner' => (int) $row['user_id'] === (int) $viewer['id'],
        'created_at' => (string) $row['created_at'],
        'updated_at' => (string) $row['updated_at'],
    ];
}

function hasUploadedPhoto(?array $file): bool
{
    if ($file === null) {
        return false;
    }
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    return $error !== UPLOAD_ERR_NO_FILE;
}

function storeItemPhoto(?array $file, bool $required): array
{
    if (!hasUploadedPhoto($file)) {
        if ($required) {
            return ['ok' => false, 'message' => 'Item photo is required.'];
        }
        return ['ok' => true, 'path' => null];
    }

    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'message' => 'Item photo must be 5 MB or smaller.'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Item photo could not be uploaded.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = is_file($tmp) ? (int) filesize($tmp) : 0;
    if ($size < 1) {
        return ['ok' => false, 'message' => 'Item photo is empty.'];
    }
    if ($size > ITEM_MAX_PHOTO_BYTES) {
        return ['ok' => false, 'message' => 'Item photo must be 5 MB or smaller.'];
    }

    $mime = imageMime($tmp);
    if ($mime === null || !isset(ITEM_ALLOWED_MIME[$mime])) {
        return ['ok' => false, 'message' => 'Item photo must be a JPEG, PNG, GIF, or WebP image.'];
    }

    $directory = REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ITEM_PHOTO_DIRECTORY);
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        return ['ok' => false, 'message' => 'Upload directory is not available.'];
    }

    $filename = 'item_' . bin2hex(random_bytes(16)) . '.' . ITEM_ALLOWED_MIME[$mime];
    $relative = ITEM_PHOTO_DIRECTORY . '/' . $filename;
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    $moved = false;
    if (is_uploaded_file($tmp)) {
        $moved = move_uploaded_file($tmp, $destination);
    } elseif (PHP_SAPI === 'cli' && getenv('REKINDLE_CLI_PHOTO') === '1') {
        $moved = copy($tmp, $destination);
    }

    if (!$moved) {
        return ['ok' => false, 'message' => 'Item photo could not be saved.'];
    }

    return ['ok' => true, 'path' => $relative];
}

function imageMime(string $path): ?string
{
    if (!is_file($path)) {
        return null;
    }
    $info = @getimagesize($path);
    if (!is_array($info) || !isset($info['mime']) || !is_string($info['mime'])) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detected = $finfo->file($path);
    if (!is_string($detected) || $detected !== $info['mime']) {
        return null;
    }
    if (!isset(ITEM_ALLOWED_MIME[$detected])) {
        return null;
    }

    return $detected;
}

function storedPhotoPath(string $relative): ?string
{
    $relative = str_replace('\\', '/', $relative);
    if (!str_starts_with($relative, ITEM_PHOTO_DIRECTORY . '/')) {
        return null;
    }
    if (str_contains($relative, '..')) {
        return null;
    }

    $directory = realpath(REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ITEM_PHOTO_DIRECTORY));
    $candidate = REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $file = realpath($candidate);
    if ($directory === false || $file === false || !is_file($file)) {
        return null;
    }

    $prefix = rtrim($directory, '\\/') . DIRECTORY_SEPARATOR;
    if (!str_starts_with(strtolower($file), strtolower($prefix))) {
        return null;
    }

    return $file;
}

function removeStoredPhoto(?string $relative): void
{
    if ($relative === null || $relative === '') {
        return;
    }
    $fullPath = storedPhotoPath($relative);
    if ($fullPath !== null && is_file($fullPath)) {
        unlink($fullPath);
    }
}
