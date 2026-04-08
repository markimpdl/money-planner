<?php
// =============================================================
// Money Planner v2 — BtcController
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
        $totalBtc = $this->model->totalBtc($userId);
        $totalUsd = $totalBtc * (float)($rate['btc_to_usd'] ?? 0);
        $totalAed = $totalBtc * (float)($rate['btc_to_aed'] ?? 0);

        $activePage = 'btc';
        $pageTitle  = __t('btc.title');
        require ROOT_PATH . '/views/btc/index.php';
    }

    public function form(?int $id = null): void
    {
        $userId  = auth_id();
        $holding = null;
        $errors  = [];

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
        return [
            'amount_btc'         => $_POST['amount_btc']         ?? '',
            'purchase_price_usd' => $_POST['purchase_price_usd'] ?? '',
            'purchase_date'      => $_POST['purchase_date']       ?? '',
            'notes'              => trim($_POST['notes']          ?? ''),
        ];
    }

    private function validate(array $data): array
    {
        $errors = [];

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
