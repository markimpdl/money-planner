<?php
// Login social: retorno do provedor (GET; Apple chega por POST form_post).
// Sem CSRF de formulário: a proteção é o state guardado na sessão.
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/SocialAuthController.php';

(new SocialAuthController())->callback();
