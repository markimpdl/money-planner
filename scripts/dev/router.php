<?php
// =============================================================
// OrtoFin — Roteador do servidor local, espelho do .htaccess:
//   php -S localhost:8000 scripts/dev/router.php
// Não vai para produção (excluído do deploy).
// =============================================================

$root  = dirname(__DIR__, 2);
$uri   = $_SERVER['REQUEST_URI'];
$path  = rawurldecode(parse_url($uri, PHP_URL_PATH) ?? '/');
$query = parse_url($uri, PHP_URL_QUERY);
$qs    = $query !== null ? '?' . $query : '';

// /assets é a pasta de CSS/JS; a tela de Bens mora em /holdings.
if (preg_match('#^/assets(?:/|\.php)?$#', $path)) {
    header('Location: /holdings' . $qs, true, 301);
    return true;
}

// /lang é a pasta das traduções; a troca de idioma mora em /language.
if (preg_match('#^/lang(?:/|\.php)?$#', $path)) {
    header('Location: /language' . $qs, true, 301);
    return true;
}

// Endereço antigo com .php → endereço limpo (só GET/HEAD, como no Apache).
if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)
    && preg_match('#^/((?:admin/)?)([a-z_]+)\.php$#', $path, $m)) {
    header('Location: /' . $m[1] . ($m[2] === 'index' ? '' : $m[2]) . $qs, true, 301);
    return true;
}

// storage/ é privado (o Apache nega pelo .htaccess).
if (str_starts_with($path, '/storage')) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Arquivo estático existente: o servidor embutido entrega.
if ($path !== '/' && is_file($root . $path)) {
    return false;
}

if (preg_match('#^/((?:admin/)?)([a-z_]*)/?$#', $path, $m)) {
    $file = $root . '/' . $m[1] . ($m[2] === '' ? 'index' : $m[2]) . '.php';
    if (is_file($file)) {
        $_SERVER['SCRIPT_NAME']     = substr($file, strlen($root));
        $_SERVER['SCRIPT_FILENAME'] = $file;
        chdir(dirname($file));
        require $file;
        return true;
    }
}

http_response_code(404);
echo 'Not found';
return true;
