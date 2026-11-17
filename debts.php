<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/DebtController.php';

require_auth();
require_feature('debt_tracking');

$controller = new DebtController();
$action     = $_POST['action'] ?? $_GET['action'] ?? 'index';
$id         = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

switch ($action) {
    case 'form':
        $controller->form($id ?: null);
        break;
    case 'show':
        $controller->show($id);
        break;
    case 'statement':
        $controller->statement($id);
        break;
    case 'pay':
        $controller->addPayment($id);
        break;
    case 'delete_payment':
        $controller->deletePayment($id);
        break;
    case 'receipt':
        $controller->receipt((int)($_GET['pid'] ?? 0));
        break;
    case 'close':
        $controller->close($id, true);
        break;
    case 'reopen':
        $controller->close($id, false);
        break;
    case 'delete':
        $controller->delete($id);
        break;
    default:
        $controller->index();
}
