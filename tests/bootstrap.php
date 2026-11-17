<?php
// Bootstrap do PHPUnit: carrega o app como uma requisição CLI (sem
// headers nem saída). Os testes de integração usam o banco do .env local.
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$_SERVER['HTTP_HOST']      = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REMOTE_ADDR']    = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
ob_start();
require dirname(__DIR__) . '/bootstrap.php';
ob_end_clean();

// error_log() do app (ex.: "[webhook] erro em ...") vai para arquivo, não para a saída dos testes.
ini_set('error_log', sys_get_temp_dir() . '/ortofin-phpunit.log');
