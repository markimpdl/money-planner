<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/PersonController.php';

require_auth();

$controller = new PersonController();
$action     = $_POST['action'] ?? $_GET['action'] ?? 'index';
$id         = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

switch ($action) {
    case 'form':
        $controller->form($id ?: null);
        break;
    case 'report':
        $controller->report($id);
        break;
    case 'deactivate':
        $controller->deactivate($id);
        break;
    case 'reactivate':
        $controller->reactivate($id);
        break;
    case 'delete':
        $controller->delete($id);
        break;
    default:
        $controller->index();
}
