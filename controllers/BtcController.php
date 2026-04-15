<?php
// =============================================================
// Money Planner v2 — BtcController (multi-crypto)
// =============================================================

require_once ROOT_PATH . '/models/BtcHolding.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';

class BtcController
{
    private BtcHolding          $model;
    private ExchangeRateService $rateService;

    public function __construct()
    {
        $this->model       = new BtcHolding();
        $this->rateService = new ExchangeRateService();
    }

    public function index(): void
    {
        $userId   = auth_id();
        $holdings = $this->model->all($userId);
        $rate     = $this->rateService->getOrFetch();
        $cryptos  = BtcHolding::supportedCryptos();

        // Display currency (session-based)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';

        // Per-symbol totals with current valuations
        $cryptoTotals = [];
        foreach ($cryptos as $symbol => $meta) {
            $qty      = 0.0;
            $priceUsd = $rate ? $this->rateService->getCryptoUsd($symbol, $rate) : 0.0;
            $priceAed = $rate ? $this->rateService->getCryptoAed($symbol, $rate) : 0.0;

            // Sum qty from holdings
            foreach ($holdings as $h) {
                if (($h['crypto_symbol'] ?? 'BTC') === $symbol) {
                    $qty += (float)$h['amount_btc'];
                }
            }

            $valueAed = $qty * $priceAed;

            // Convert to display currency
            $valueDisplay = ($displayCurrency !== 'AED' && $rate)
                ? $this->rateService->fromAed($valueAed, $displayCurrency, $rate)
                : $valueAed;

            $cryptoTotals[$symbol] = [
                'name'          => $meta['name'],
                'decimals'      => $meta['decimals'],
                'qty'           => $qty,
                'price_usd'     => $priceUsd,
                'price_aed'     => $priceAed,
                'value_usd'     => $qty * $priceUsd,
                'value_aed'     => $valueAed,
                'value_display' => round($valueDisplay, 2),
            ];
        }

        // Grand totals
        $totalUsd = array_sum(array_column($cryptoTotals, 'value_usd'));
        $totalAed = array_sum(array_column($cryptoTotals, 'value_aed'));
        $totalDisplay = ($displayCurrency !== 'AED' && $rate)
            ? $this->rateService->fromAed($totalAed, $displayCurrency, $rate)
            : $totalAed;

        $rateService = $this->rateService; // exposed for view
        $activePage  = 'btc';
        $pageTitle   = __t('crypto.title');
        require ROOT_PATH . '/views/btc/index.php';
    }

    public function form(?int $id = null): void
    {
        $userId  = auth_id();
        $holding = null;
        $errors  = [];
        $cryptos = BtcHolding::supportedCryptos();

        if ($id !== null) {
            $holding = $this->model->find($id, $userId);
            if (!$holding) {
                flash('danger', __t('flash.btc.not_found'));
                redirect('/btc.php');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = $this->extractPost();
            $errors = $this->validate($data);

            if (empty($errors)) {
                if ($id !== null) {
                    $this->model->update($id, $userId, $data);
                    flash('success', __t('flash.btc.updated'));
                } else {
                    $this->model->create($userId, $data);
                    flash('success', __t('flash.btc.created'));
                }
                redirect('/btc.php');
            }

            $holding = array_merge($holding ?? [], $data);
        }

        $activePage = 'btc';
        $pageTitle  = $id ? __t('btc.edit') : __t('btc.form_new');
        require ROOT_PATH . '/views/btc/form.php';
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/btc.php');
        }
        csrf_verify();

        $userId = auth_id();
        if ($id > 0 && $this->model->find($id, $userId)) {
            $this->model->delete($id, $userId);
            flash('success', __t('flash.btc.deleted'));
        }
        redirect('/btc.php');
    }

    private function extractPost(): array
    {
        $symbol = strtoupper(trim($_POST['crypto_symbol'] ?? 'BTC'));
        return [
            'crypto_symbol'      => $symbol,
            'amount_btc'         => $_POST['amount_btc']         ?? '',
            'purchase_price_usd' => $_POST['purchase_price_usd'] ?? '',
            'purchase_date'      => $_POST['purchase_date']       ?? '',
            'notes'              => trim($_POST['notes']          ?? ''),
        ];
    }

    private function validate(array $data): array
    {
        $errors  = [];
        $allowed = array_keys(BtcHolding::supportedCryptos());

        if (!in_array($data['crypto_symbol'], $allowed, true)) {
            $errors[] = __t('err.btc.symbol_invalid');
        }

        if (!is_numeric($data['amount_btc']) || (float)$data['amount_btc'] <= 0) {
            $errors[] = __t('err.btc.qty_invalid');
        }

        if (!is_numeric($data['purchase_price_usd']) || (float)$data['purchase_price_usd'] < 0) {
            $errors[] = __t('err.btc.price_invalid');
        }

        if (empty($data['purchase_date'])) {
            $errors[] = __t('err.btc.date_required');
        }

        return $errors;
    }
}
