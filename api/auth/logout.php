<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('POST');
logoutUser();
jsonSuccess(200, 'Logged out successfully.');
