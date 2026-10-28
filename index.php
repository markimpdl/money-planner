<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/controllers/LandingController.php';

// Visitantes veem a landing; quem está logado vai para o painel.
(new LandingController())->handle();
