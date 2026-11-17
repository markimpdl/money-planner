<?php
// =============================================================
// OrtoFin — Troca de idioma (rota /language; /lang é a pasta das traduções)
// Salva na sessão e atualiza users.preferred_language
// =============================================================

require_once __DIR__ . '/bootstrap.php';

$allowed = ['pt', 'en'];
$lang    = $_GET['lang'] ?? '';

if (in_array($lang, $allowed, true)) {
    $_SESSION['lang'] = $lang;

    // Persiste no banco apenas se estiver autenticado
    require_once ROOT_PATH . '/middleware/auth.php';
    $userId = auth_id();
    if ($userId) {
        $pdo  = db();
        $stmt = $pdo->prepare(
            'UPDATE users SET preferred_language = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$lang, $userId]);
        flash('success', __t('msg.lang_changed'));
    }
}

// Volta para a página anterior ou para o login
$referer = $_SERVER['HTTP_REFERER'] ?? null;

if ($referer && str_starts_with($referer, APP_URL)) {
    redirect($referer);
} else {
    redirect('/login');
}
