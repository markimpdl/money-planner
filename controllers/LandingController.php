<?php
// =============================================================
// OrtoFin — LandingController
// Página pública de apresentação. Quem já está logado vai direto
// para o painel. A demonstração do Orto usa valores e cotações de
// exemplo fixos (rotulados como exemplo na página), nunca dados reais.
// =============================================================

class LandingController
{
    /** Unidades de cada moeda por 1 AED — só para a demonstração. */
    private const DEMO_RATES = [
        'AED' => 1.0, 'BRL' => 1.4973, 'USD' => 0.2723,
        'EUR' => 0.2347, 'GBP' => 0.2047, 'INR' => 23.96,
    ];

    private const DEMO_ORDER = ['BRL', 'AED', 'USD', 'EUR', 'GBP', 'INR'];

    public function handle(): void
    {
        if (auth()) {
            redirect('/dashboard.php');
        }

        $toAed = fn(float $v, string $cur): float => round($v / self::DEMO_RATES[$cur], 2);
        $conv  = fn(float $aed, string $cur): float => round($aed * self::DEMO_RATES[$cur], 2);

        // Mês de exemplo: salário AED 28.000 + freela R$ 6.500; contas em AED e BRL; hoje AED 240 no mercado.
        $aedSpend = 9500 + 4200 + 240;
        $brlSpend = 3850 + 1240 + 980;
        $inAed    = round(28000 + $toAed(6500, 'BRL'), 2);
        $outAed   = round($aedSpend + $toAed($brlSpend, 'BRL'), 2);
        $leftAed  = round($inAed - $outAed, 2);

        $demoDefault = 'BRL';
        $demo = [];
        foreach (self::DEMO_ORDER as $cur) {
            $demo[$cur] = [
                'name'  => __t('currency.name.' . $cur),
                'spent' => money($conv(240, $cur), $cur),
                'in'    => money($conv($inAed, $cur), $cur),
                'out'   => money($conv($outAed, $cur), $cur),
                'left'  => money($conv($leftAed, $cur), $cur),
            ];
        }

        // Fechamento do mês, com o metrô em euros.
        $eurAed      = $toAed(45, 'EUR');
        $closeLeft   = round($inAed - ($aedSpend + $toAed($brlSpend, 'BRL') + $eurAed), 2);
        $closePct    = (int)round($closeLeft / $inAed * 100) . '%';
        $closeRows   = [
            ['label' => __t('landing.close_r1'), 'orig' => money($aedSpend, 'AED'),      'aed' => num_fmt($aedSpend)],
            ['label' => __t('landing.close_r2'), 'orig' => money($brlSpend, 'BRL'),      'aed' => num_fmt($toAed($brlSpend, 'BRL'))],
            ['label' => __t('landing.close_r3'), 'orig' => money(45, 'EUR'),             'aed' => num_fmt($eurAed)],
        ];
        $eur45      = money(45, 'EUR');
        $eur45InAed = money($eurAed, 'AED');
        $closeLeftFmt = money($closeLeft, 'AED');

        $featureGroups = [];
        foreach ([1, 2, 3] as $g) {
            $items = [];
            for ($i = 1; $i <= 5; $i++) {
                $items[] = ['name' => __t("landing.f{$g}_{$i}"), 'desc' => __t("landing.f{$g}_{$i}d")];
            }
            $featureGroups[] = ['title' => __t("landing.g{$g}"), 'items' => $items];
        }

        $faq = [];
        for ($i = 1; $i <= 7; $i++) {
            $faq[] = ['q' => __t("landing.q{$i}"), 'a' => __t("landing.a{$i}")];
        }

        $pageTitle = __t('pub.tagline');
        $pageCss   = ['landing'];
        require ROOT_PATH . '/views/landing/index.php';
    }
}
