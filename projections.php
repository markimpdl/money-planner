<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/ProjectionController.php';

require_auth();

$months = isset($_GET['months']) ? (int)$_GET['months'] : 12;

(new ProjectionController())->index($months);
