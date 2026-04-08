<?php
// =============================================================
// Money Planner v2 — Middleware de autenticação
// =============================================================

/**
 * Exige usuário autenticado.
 * Redireciona para login se não houver sessão ativa.
 */
function require_auth(): void
{
    if (!isset($_SESSION['user'])) {
        flash('warning', 'Faça login para continuar.');
        redirect('/login.php');
    }
}

/**
 * Redireciona para o dashboard se o usuário já estiver logado.
 * Usar nas páginas de guest (login, register, etc.).
 */
function require_guest(): void
{
    if (isset($_SESSION['user'])) {
        redirect('/dashboard.php');
    }
}
