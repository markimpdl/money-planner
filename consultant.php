<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/ConsultantController.php';

require_auth();

$controller = new ConsultantController();
$action     = $_POST['action'] ?? $_GET['action'] ?? 'index';

switch ($action) {
    case 'send':
        $controller->send();
        break;
    case 'confirm':
        $controller->confirm();
        break;
    case 'cancel':
        $controller->cancel();
        break;
    case 'token':
        $controller->token();
        break;
    case 'clear':
        $controller->clear();
        break;
    case 'debug':
        // Diagnóstico mostra parte da chave do OpenRouter: só administrador.
        require_admin();
        $controller->debug();
        break;
    default:
        $controller->index();
}
