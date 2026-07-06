<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/ReserveController.php';

require_auth();

$controller = new ReserveController();
$action     = $_POST['action'] ?? $_GET['action'] ?? 'index';
$id         = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

switch ($action) {
    case 'form':
        $controller->form($id ?: null);
        break;
    case 'movements':
        $controller->movements($id);
        break;
    case 'deposit':
        $controller->deposit($id);
        break;
    case 'withdraw':
        $controller->withdrawToBalance($id);
        break;
    case 'pay_reserve':
        $controller->payWithReserve($id);
        break;
    case 'cancel_movement':
        $controller->cancelMovement($id);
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
