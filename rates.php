<?php
/**
 * Ponto de entrada — Cotações
 */

require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/FinancialIndexService.php';

require_auth();

$rateService  = new ExchangeRateService();
$indexService = new FinancialIndexService();
$action       = $_POST['action'] ?? $_GET['action'] ?? 'index';

// Forçar atualização via API (câmbio + cripto + índices brasileiros).
// GET continua aceito porque o painel ainda linka ?action=refresh.
if ($action === 'refresh') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
    }

    $fetched = $rateService->fetchAndSave();
    $indexService->sync();

    if ($fetched) {
        flash('success', __t('rates.fetch_ok', ['datetime' => date('d/m/Y H:i')]));
    } else {
        flash('warning', __t('rates.fetch_error'));
    }
    redirect('/rates.php');
}

// Cotação mais recente do banco (sem consultar a API de novo)
$rate    = $rateService->getLatest();
$history = $rateService->history(30);
$indexes = $indexService->getLatest();

$fiatSource   = 'open.er-api.com (ExchangeRate-API)';
$cryptoSource = 'CoinGecko';

$fiatRows   = [];
$cryptoRows = [];
if ($rate) {
    foreach (['USD', 'BRL', 'EUR', 'GBP', 'INR'] as $code) {
        $toAed = (float)($rate[strtolower($code) . '_to_aed'] ?? 0);
        if ($toAed <= 0) {
            continue;
        }
        $fiatRows[] = [
            'code'    => $code,
            'name'    => __t('currency.name.' . $code),
            'per_aed' => currency_symbol($code) . ' ' . num_fmt(1 / $toAed, 4),
            'in_aed'  => 'AED ' . num_fmt($toAed, 4),
            'source'  => $fiatSource,
        ];
    }

    $cryptoNames = [
        'BTC' => 'Bitcoin', 'ETH' => 'Ethereum', 'USDT' => 'Tether', 'BNB' => 'BNB',
        'SOL' => 'Solana', 'XRP' => 'XRP', 'ADA' => 'Cardano', 'DOGE' => 'Dogecoin',
    ];
    foreach ($cryptoNames as $symbol => $name) {
        $aed = $rateService->getCryptoAed($symbol, $rate);
        $usd = $rateService->getCryptoUsd($symbol, $rate);
        if ($aed <= 0) {
            continue;
        }
        $perAed = 1 / $aed;
        $cryptoRows[] = [
            'code'    => $symbol,
            'name'    => $name,
            'per_aed' => $symbol . ' ' . num_fmt($perAed, $perAed >= 1 ? 4 : 8),
            'in_aed'  => 'AED ' . num_fmt($aed, $aed >= 1 ? 2 : 6),
            'in_usd'  => 'US$ ' . num_fmt($usd, $usd >= 1 ? 2 : 6),
            'source'  => $cryptoSource,
        ];
    }
}

$rateDate      = $rate['rate_date'] ?? null;
$rateIsToday   = $rateDate === date('Y-m-d');
$hasIndexes    = !empty($indexes['reference_date']);

$pageTitle  = __t('fx.title');
$activePage = 'rates';
$pageCss    = ['rates'];

require ROOT_PATH . '/views/rates/index.php';
