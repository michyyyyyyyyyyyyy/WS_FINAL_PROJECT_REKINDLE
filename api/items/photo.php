<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

requireMethod('GET');
streamItemPhoto(requireUser(), requestData());
