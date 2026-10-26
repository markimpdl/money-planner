<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/PlansController.php';

require_auth();

$controller = new PlansController();

switch ($_POST['action'] ?? $_GET['action'] ?? 'index') {
    case 'subscribe':
        $controller->subscribe();
        break;
    case 'simulate_pix':
        $controller->simulatePix();
        break;
    case 'cancel':
        $controller->cancel();
        break;
    case 'status':
        $controller->status();
        break;
    default:
        $controller->index();
}
