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
$action       = $_GET['action'] ?? 'index';
$message      = '';
$messageType  = 'success';

// Forçar atualização via API (câmbio + índices brasileiros)
if ($action === 'refresh') {
    $fetched = $rateService->fetchAndSave();

    // Always attempt index sync alongside exchange rates
    $indexService->sync();

    if ($fetched) {
        $message     = __t('rates.fetch_ok', ['datetime' => date('d/m/Y H:i')]);
        $messageType = 'success';
    } else {
        $message     = __t('rates.fetch_error');
        $messageType = 'warning';
    }
}

// Busca a cotação mais recente do banco (sem consultar API novamente)
$rate    = $rateService->getLatest();
$history = $rateService->history(30);
$indexes = $indexService->getLatest();

$pageTitle  = __t('rates.title');
$activePage = 'rates';

require ROOT_PATH . '/views/rates/index.php';
