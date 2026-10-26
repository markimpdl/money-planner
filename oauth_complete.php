<?php
// Login social: passo 2 do cadastro (nome, moeda, idioma, aceite).
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/SocialAuthController.php';

require_guest();
(new SocialAuthController())->complete();
