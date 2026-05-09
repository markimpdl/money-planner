<?php
// =============================================================
// Money Planner v2 — LegalController
// Páginas públicas de Política de Privacidade e Termos de Uso.
// Acessíveis com ou sem login.
// =============================================================

class LegalController
{
    public function privacy(): void
    {
        $activePage = 'privacy';
        $pageTitle  = __t('legal.privacy.title');
        require ROOT_PATH . '/views/legal/privacy.php';
    }

    public function terms(): void
    {
        $activePage = 'terms';
        $pageTitle  = __t('legal.terms.title');
        require ROOT_PATH . '/views/legal/terms.php';
    }
}
