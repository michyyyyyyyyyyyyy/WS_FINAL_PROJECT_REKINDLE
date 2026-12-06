<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this seeder from the command line.\n");
}

define('REKINDLE_ROOT', dirname(__DIR__));
require_once REKINDLE_ROOT . '/config/database.php';
require_once REKINDLE_ROOT . '/includes/database.php';

$items = [
    [
        'title' => 'Introduction to Algorithms, 3rd Edition',
        'category' => 'Books',
        'condition' => 'Like New',
        'description' => 'The classic textbook for computer science students. Gently used, no markings on the pages. A must-have for any aspiring software engineer.',
        'owner' => 'Admin',
        'visibility' => 'hcdc_students',
        'image' => 'book-algorithms.png',
    ],
    [
        'title' => 'Scientific Calculator - Casio FX-991EX',
        'category' => 'School Supplies',
        'condition' => 'Good',
        'description' => 'Fully functional scientific calculator, perfect for engineering and science courses. Includes original cover.',
        'owner' => 'John Smith',
        'visibility' => 'community',
        'image' => 'calculator-casio.png',
    ],
    [
        'title' => "Men's Blue Denim Jacket, Size M",
        'category' => 'Clothing',
        'condition' => 'Like New',
        'description' => 'A stylish and comfortable denim jacket from a well-known brand. Worn only a few times, no visible signs of wear.',
        'owner' => 'Emily White',
        'visibility' => 'community',
        'image' => 'jacket-denim.png',
    ],
    [
        'title' => 'Leather Backpack for 15-inch Laptop',
        'category' => 'Bags',
        'condition' => 'Fair',
        'description' => 'Durable leather backpack with multiple compartments and a padded laptop sleeve. Some minor scuffs but fully functional.',
        'owner' => 'Admin',
        'visibility' => 'hcdc_students',
        'image' => 'backpack-leather.png',
    ],
    [
        'title' => 'Web Development with Node.js and Express',
        'category' => 'Books',
        'condition' => 'Good',
        'description' => 'A practical guide to building web applications. Second edition. Great for learning backend development.',
        'owner' => 'Jane Doe',
        'visibility' => 'community',
        'image' => 'book-webdev.png',
    ],
    [
        'title' => 'Set of 12 Sketching Pencils',
        'category' => 'School Supplies',
        'condition' => 'New',
        'description' => 'High-quality graphite pencils for artists. Includes a range of hardness from 6H to 8B. Never used.',
        'owner' => 'Admin',
        'visibility' => 'hcdc_students',
        'image' => 'pencils-sketching.png',
    ],
    [
        'title' => 'Portable Bluetooth Speaker',
        'category' => 'Electronics',
        'condition' => 'Good',
        'description' => 'Compact and powerful Bluetooth speaker with a 10-hour battery life. Great sound quality for its size.',
        'owner' => 'Chris Green',
        'visibility' => 'community',
        'image' => 'speaker-bluetooth.png',
    ],
    [
        'title' => 'Yoga Mat with Carrying Strap',
        'category' => 'Other',
        'condition' => 'Like New',
        'description' => 'Thick, non-slip yoga mat. Perfect for home workouts or studio classes. Includes a convenient carrying strap.',
        'owner' => 'Patricia Williams',
        'visibility' => 'community',
        'image' => 'yoga-mat.png',
    ],
];

$pdo = db();
$createdPhotos = [];
$added = 0;
$skipped = 0;

try {
    $pdo->beginTransaction();
    $findUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $insertUser = $pdo->prepare(
        'INSERT IGNORE INTO users (full_name, email, password_hash, user_type)
         VALUES (:full_name, :email, :password_hash, :user_type)'
    );
    $findCategory = $pdo->prepare('SELECT id FROM categories WHERE name = :name LIMIT 1');
    $findItem = $pdo->prepare('SELECT id FROM items WHERE user_id = :user_id AND title = :title LIMIT 1');
    $insertItem = $pdo->prepare(
        'INSERT INTO items (
            user_id, category_id, title, description, item_condition, photo_path, availability, visibility
         ) VALUES (
            :user_id, :category_id, :title, :description, :item_condition, :photo_path, \'Available\', :visibility
         )'
    );

    foreach ($items as $item) {
        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $item['owner']));
        $email = 'demo-' . trim($slug, '-') . '@rekindle.invalid';
        $userType = $item['owner'] === 'Admin' ? 'Student' : 'Community';

        $insertUser->execute([
            'full_name' => $item['owner'],
            'email' => $email,
            'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'user_type' => $userType,
        ]);
        $findUser->execute(['email' => $email]);
        $userId = (int) $findUser->fetchColumn();
        if ($userId < 1) {
            throw new RuntimeException('Unable to find or create demo owner "' . $item['owner'] . '".');
        }

        $findItem->execute(['user_id' => $userId, 'title' => $item['title']]);
        if ($findItem->fetchColumn() !== false) {
            $skipped++;
            continue;
        }

        $findCategory->execute(['name' => $item['category']]);
        $categoryId = (int) $findCategory->fetchColumn();
        if ($categoryId < 1) {
            throw new RuntimeException('Missing item category "' . $item['category'] . '". Run the migration first.');
        }

        $source = REKINDLE_ROOT . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'images'
            . DIRECTORY_SEPARATOR . $item['image'];
        $photoName = 'demo-' . pathinfo($item['image'], PATHINFO_FILENAME) . '.png';
        $relativePhoto = 'storage/item-photos/' . $photoName;
        $destination = REKINDLE_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePhoto);
        if (!is_file($source)) {
            throw new RuntimeException('Missing sample image "' . $item['image'] . '".');
        }
        if (!is_file($destination)) {
            if (!copy($source, $destination)) {
                throw new RuntimeException('Unable to copy sample image "' . $item['image'] . '".');
            }
            $createdPhotos[] = $destination;
        }

        $insertItem->execute([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'title' => $item['title'],
            'description' => $item['description'],
            'item_condition' => $item['condition'],
            'photo_path' => $relativePhoto,
            'visibility' => $item['visibility'],
        ]);
        $added++;
    }

    $pdo->commit();
    fwrite(STDOUT, "Seeded {$added} sample item(s); skipped {$skipped} existing item(s).\n");
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($createdPhotos as $photo) {
        if (is_file($photo)) {
            unlink($photo);
        }
    }
    fwrite(STDERR, 'Seeding failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
