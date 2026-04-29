<?php
// =============================================================
// Money Planner v2 — AssetController (Patrimônio)
// =============================================================

require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';

class AssetController
{
    private Asset               $model;
    private ExchangeRateService $rateService;

    public function __construct()
    {
        $this->model       = new Asset();
        $this->rateService = new ExchangeRateService();
    }

    // ----------------------------------------------------------
    // Listagem
    // ----------------------------------------------------------

    public function index(): void
    {
        $userId  = auth_id();
        $assets  = $this->model->all($userId);
        $types   = Asset::types();
        $rate    = $this->rateService->getOrFetch();

        $totalAed = 0.0;
        foreach ($assets as $a) {
            if ($a['active']) {
                $totalAed += $this->rateService->toAed((float)$a['value'], $a['currency'], $rate);
            }
        }

        $rateService = $this->rateService;
        $activePage  = 'assets';
        $pageTitle   = 'Patrimônio';
        require ROOT_PATH . '/views/assets/index.php';
    }

    // ----------------------------------------------------------
    // Formulário criar / editar
    // ----------------------------------------------------------

    public function form(?int $id = null): void
    {
        $userId = auth_id();
        $asset  = null;
        $errors = [];
        $types  = Asset::types();

        if ($id !== null) {
            $asset = $this->model->find($id, $userId);
            if (!$asset) {
                flash('danger', __t('flash.asset.not_found'));
                redirect('/assets.php');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = $this->extractPost();
            $errors = $this->validate($data);

            if (empty($errors)) {
                if ($id !== null) {
                    $this->model->update($id, $userId, $data);
                    flash('success', __t('flash.asset.updated'));
                } else {
                    $this->model->create($userId, $data);
                    flash('success', __t('flash.asset.created'));
                }
                redirect('/assets.php');
            }

            $asset = array_merge($asset ?? [], $data);
        }

        $activePage = 'assets';
        $pageTitle  = ($id ? 'Editar' : 'Novo') . ' Patrimônio';
        require ROOT_PATH . '/views/assets/form.php';
    }

    // ----------------------------------------------------------
    // Inativar / Reativar
    // ----------------------------------------------------------

    public function deactivate(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/assets.php');
        }
        csrf_verify();

        $userId = auth_id();
        if ($id > 0 && $this->model->find($id, $userId)) {
            $this->model->deactivate($id, $userId);
            flash('success', __t('flash.asset.deactivated'));
        }
        redirect('/assets.php');
    }

    public function reactivate(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/assets.php');
        }
        csrf_verify();

        $userId = auth_id();
        if ($id > 0 && $this->model->find($id, $userId)) {
            $this->model->reactivate($id, $userId);
            flash('success', __t('flash.asset.reactivated'));
        }
        redirect('/assets.php');
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/assets.php');
        }
        csrf_verify();

        $userId = auth_id();
        if ($id > 0 && $this->model->find($id, $userId)) {
            $this->model->delete($id, $userId);
            flash('success', __t('flash.asset.deleted'));
        } else {
            flash('danger', __t('flash.asset.not_found'));
        }
        redirect('/assets.php');
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    private function extractPost(): array
    {
        return [
            'name'        => trim($_POST['name']        ?? ''),
            'asset_type'  => $_POST['asset_type']       ?? 'outro',
            'value'       => $_POST['value']            ?? '',
            'currency'    => $_POST['currency']         ?? 'AED',
            'description' => trim($_POST['description'] ?? ''),
        ];
    }

    private function validate(array $data): array
    {
        $errors = [];

        if (empty($data['name'])) {
            $errors[] = __t('err.asset.name_required');
        } elseif (mb_strlen($data['name']) > 100) {
            $errors[] = __t('err.asset.name_max');
        }

        if (!array_key_exists($data['asset_type'], Asset::types())) {
            $errors[] = __t('err.asset.type_invalid');
        }

        if (!is_numeric($data['value']) || (float)$data['value'] < 0) {
            $errors[] = __t('err.asset.amount_invalid');
        }

        if (!in_array($data['currency'], ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'], true)) {
            $errors[] = __t('err.asset.currency_invalid');
        }

        return $errors;
    }
}
