<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/UndoController.php';

require_auth();

(new UndoController())->handle();
