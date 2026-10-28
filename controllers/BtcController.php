<?php
// =============================================================
// OrtoFin — BtcController (multi-crypto, Premium: crypto_module)
// =============================================================

require_once ROOT_PATH . '/models/BtcHolding.php';
require_once ROOT_PATH . '/models/Plan.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/AuditService.php';

class BtcController
{
    private BtcHolding          $model;
    private ExchangeRateService $rateService;
    private AuditService        $audit;

    public function __construct()
    {
        $this->model       = new BtcHolding();
        $this->rateService = new ExchangeRateService();
        $this->audit       = new AuditService();
    }

    public function index(): void
    {
        $userId   = auth_id();
        $cryptos  = BtcHolding::supportedCryptos();

        if (!can_use('crypto_module')) {
            $this->invite($userId, $cryptos);
            return;
        }

        $holdings = $this->model->all($userId);
        $rate     = $this->rateService->getOrFetch();

        // Display currency (session-based)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';
        $toDisplay = fn(float $aed): float => ($displayCurrency !== 'AED' && $rate)
            ? $this->rateService->fromAed($aed, $displayCurrency, $rate)
            : $aed;

        // Per-symbol totals with current valuations
        $cryptoTotals = [];
        foreach ($cryptos as $symbol => $meta) {
            $qty      = 0.0;
            $priceUsd = $rate ? $this->rateService->getCryptoUsd($symbol, $rate) : 0.0;
            $priceAed = $rate ? $this->rateService->getCryptoAed($symbol, $rate) : 0.0;

            foreach ($holdings as $h) {
                if (($h['crypto_symbol'] ?? 'BTC') === $symbol) {
                    $qty += (float)$h['amount_btc'];
                }
            }

            $valueAed = $qty * $priceAed;
            $cryptoTotals[$symbol] = [
                'name'          => $meta['name'],
                'decimals'      => $meta['decimals'],
                'qty'           => $qty,
                'price_usd'     => $priceUsd,
                'price_aed'     => $priceAed,
                'value_usd'     => $qty * $priceUsd,
                'value_aed'     => $valueAed,
                'value_display' => round($toDisplay($valueAed), 2),
            ];
        }

        // Linhas da tabela, já com valores atuais calculados
        $rows    = [];
        $costUsd = 0.0;
        foreach ($holdings as $h) {
            $symbol   = $h['crypto_symbol'] ?? 'BTC';
            $qty      = (float)$h['amount_btc'];
            $buyUsd   = (float)$h['purchase_price_usd'];
            $nowUsd   = $cryptoTotals[$symbol]['price_usd'] ?? 0.0;
            $nowAed   = $cryptoTotals[$symbol]['price_aed'] ?? 0.0;
            $costUsd += $qty * $buyUsd;
            $rows[] = [
                'id'         => (int)$h['id'],
                'symbol'     => $symbol,
                'name'       => $cryptos[$symbol]['name'] ?? $symbol,
                'decimals'   => $cryptos[$symbol]['decimals'] ?? 8,
                'qty'        => $qty,
                'buy_usd'    => $buyUsd,
                'now_usd'    => $nowUsd,
                'change_pct' => ($rate && $buyUsd > 0 && $nowUsd > 0) ? ($nowUsd - $buyUsd) / $buyUsd * 100 : null,
                'value'      => $nowAed > 0 ? round($toDisplay($qty * $nowAed), 2) : null,
                'date'       => $h['purchase_date'],
                'notes'      => (string)($h['notes'] ?? ''),
            ];
        }

        // Grand totals
        $totalUsd     = array_sum(array_column($cryptoTotals, 'value_usd'));
        $totalAed     = array_sum(array_column($cryptoTotals, 'value_aed'));
        $totalDisplay = $toDisplay($totalAed);
        $totalChange  = ($rate && $costUsd > 0 && $totalUsd > 0) ? ($totalUsd - $costUsd) / $costUsd * 100 : null;
        $coinCount    = count(array_filter($cryptoTotals, fn($c) => $c['qty'] > 0));

        $holding    = null;
        $errors     = [];
        $activePage = 'btc';
        $pageTitle  = __t('crypto.page_title');
        $pageCss    = ['premium'];
        require ROOT_PATH . '/views/btc/index.php';
    }

    /** Convite Premium para quem não tem o módulo (dados existentes ficam guardados). */
    private function invite(int $userId, array $cryptos): void
    {
        $keptCount   = count($this->model->all($userId));
        $premiumPlan = $this->premiumPlan();

        // Exemplo ilustrativo (rotulado na tela), em USD e AED fixos
        $example = [
            ['sym' => 'BTC', 'name' => 'Bitcoin',  'qty' => 0.25, 'buy' => 61200.0, 'now' => 108920.0, 'aed' => 100000.00],
            ['sym' => 'ETH', 'name' => 'Ethereum', 'qty' => 1.8,  'buy' => 2950.0,  'now' => 3870.0,   'aed' => 25582.08],
        ];

        $inviteTitle = __t('crypto.inv_title');
        $inviteText  = __t('crypto.inv_text');
        $activePage  = 'btc';
        $pageTitle   = __t('crypto.page_title');
        $pageCss     = ['premium'];
        require ROOT_PATH . '/views/btc/invite.php';
    }

    private function premiumPlan(): ?array
    {
        foreach ((new Plan())->active() as $plan) {
            if ((float)$plan['price'] > 0) {
                return $plan;
            }
        }
        return null;
    }

    public function form(?int $id = null): void
    {
        require_feature('crypto_module');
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
                    $before = $holding;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'crypto', AuditService::ACTION_UPDATE,
                        $id, $this->entityLabel($after ?? $data),
                        $before, $after,
                    );
                    flash('success', __t('flash.btc.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'crypto', AuditService::ACTION_CREATE,
                        $newId, $this->entityLabel($after ?? $data),
                        null, $after,
                    );
                    flash('success', __t('flash.btc.created'), $auditId ?: null);
                }
                redirect('/btc.php');
            }

            $holding = array_merge($holding ?? [], $data);
        }

        $activePage = 'btc';
        $pageTitle  = $id ? __t('crypto.edit_title') : __t('crypto.add');
        $pageCss    = ['premium'];
        require ROOT_PATH . '/views/btc/form.php';
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/btc.php');
        }
        csrf_verify();
        require_feature('crypto_module');

        $userId  = auth_id();
        $holding = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($holding) {
            $this->model->delete($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'crypto', AuditService::ACTION_DELETE,
                $id, $this->entityLabel($holding),
                $holding, null,
            );
            flash('success', __t('flash.btc.deleted'), $auditId ?: null);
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

    private function entityLabel(array $row): string
    {
        $symbol = (string)($row['crypto_symbol'] ?? 'BTC');
        $qty    = rtrim(rtrim(number_format((float)($row['amount_btc'] ?? 0), 8, ',', '.'), '0'), ',');
        return mb_substr(trim("{$symbol} — {$qty}"), 0, 255);
    }
}
