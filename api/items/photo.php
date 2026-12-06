<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('GET');
streamItemPhoto(currentUser() ?? ['id' => 0, 'is_student' => false], requestData());
