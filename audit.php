<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/AuditController.php';

require_auth();

$controller = new AuditController();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'undo') {
    $controller->undo();
} else {
    $controller->index();
}
