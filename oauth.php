<?php
// Login social: leva ao provedor (Google, Apple, Microsoft).
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/SocialAuthController.php';

(new SocialAuthController())->start();
