<?php
// Só para o PHPStan: define as constantes que o bootstrap.php cria em
// tempo de execução (sem sessão, .env nem banco).
define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/config/app.php';
require ROOT_PATH . '/config/mail.php';
require ROOT_PATH . '/config/services.php';
