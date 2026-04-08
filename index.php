<?php
require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';

// Redireciona conforme estado da sessão
if (auth()) {
    redirect('/dashboard.php');
} else {
    redirect('/login.php');
}
