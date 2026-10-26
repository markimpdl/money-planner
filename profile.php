<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/ProfileController.php';
require_once ROOT_PATH . '/controllers/SocialAuthController.php';

require_auth();

$controller = new ProfileController();
$action     = $_POST['action'] ?? $_GET['action'] ?? 'index';

switch ($action) {
    case 'update_profile':     $controller->updateProfile();     break;
    case 'update_preferences': $controller->updatePreferences(); break;
    case 'change_password':    $controller->changePassword();    break;
    case 'update_photo':       $controller->updatePhoto();       break;
    case 'update_privacy':     $controller->updatePrivacy();     break;
    case 'disconnect_identity': (new SocialAuthController())->disconnect(); break;
    default:                   $controller->index();
}
