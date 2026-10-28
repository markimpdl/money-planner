<?php
// =============================================================
// OrtoFin — LegalController
// Termos de Uso e Política de Privacidade numa página só, com abas.
// Cada rota abre a sua aba. Acessível com ou sem login (layout público).
// =============================================================

class LegalController
{
    /** Data da última revisão dos textos (marca OrtoFin, Asaas e login social). */
    private const UPDATED_AT = '27/10/2026';

    private const SECTIONS = 10;

    public function privacy(): void
    {
        $this->render('privacy');
    }

    public function terms(): void
    {
        $this->render('terms');
    }

    private function render(string $doc): void
    {
        $sections = [];
        for ($i = 1; $i <= self::SECTIONS; $i++) {
            $sections[] = [
                'id'    => "{$doc}-s{$i}",
                'title' => $i . '. ' . __t("legal.{$doc}.s{$i}_title"),
                'body'  => __t("legal.{$doc}.s{$i}_body"),
            ];
        }

        $tabs = [
            'terms'   => ['label' => __t('legal.terms.title'),   'url' => APP_URL . '/terms.php'],
            'privacy' => ['label' => __t('legal.privacy.title'), 'url' => APP_URL . '/privacy.php'],
        ];

        $docTitle   = __t("legal.{$doc}.title");
        $docIntro   = __t("legal.{$doc}.intro");
        $tocLabel   = __t($doc === 'terms' ? 'legal.toc_terms' : 'legal.toc_privacy');
        $updatedAt  = self::UPDATED_AT;
        $isGuest    = auth() === null;
        $activePage = $doc;
        $pageTitle  = $docTitle;
        $pageCss    = ['legal'];
        require ROOT_PATH . '/views/legal/index.php';
    }
}
