<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/StatementController.php';

require_auth();

$controller = new StatementController();
$controller->index();
