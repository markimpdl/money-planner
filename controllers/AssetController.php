<?php
// =============================================================
// Money Planner v2 — AssetController (Patrimônio)
// =============================================================

require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/AuditService.php';

class AssetController
{
    private Asset               $model;
    private ExchangeRateService $rateService;
    private AuditService        $audit;

    public function __construct()
    {
        $this->model       = new Asset();
        $this->rateService = new ExchangeRateService();
        $this->audit       = new AuditService();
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
                    $before = $asset;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'asset', AuditService::ACTION_UPDATE,
                        $id, $this->entityLabel($after ?? $data),
                        $before, $after,
                    );
                    flash('success', __t('flash.asset.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'asset', AuditService::ACTION_CREATE,
                        $newId, $this->entityLabel($after ?? $data),
                        null, $after,
                    );
                    flash('success', __t('flash.asset.created'), $auditId ?: null);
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
        $asset  = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($asset) {
            $this->model->deactivate($id, $userId);
            $after = $this->model->find($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'asset', AuditService::ACTION_UPDATE,
                $id, $this->entityLabel($asset),
                $asset, $after,
            );
            flash('success', __t('flash.asset.deactivated'), $auditId ?: null);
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
        $asset  = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($asset) {
            $this->model->reactivate($id, $userId);
            $after = $this->model->find($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'asset', AuditService::ACTION_UPDATE,
                $id, $this->entityLabel($asset),
                $asset, $after,
            );
            flash('success', __t('flash.asset.reactivated'), $auditId ?: null);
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
        $asset  = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($asset) {
            $this->model->delete($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'asset', AuditService::ACTION_DELETE,
                $id, $this->entityLabel($asset),
                $asset, null,
            );
            flash('success', __t('flash.asset.deleted'), $auditId ?: null);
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

    private function entityLabel(array $row): string
    {
        $name     = (string)($row['name'] ?? '');
        $value    = number_format((float)($row['value'] ?? 0), 2, ',', '.');
        $currency = (string)($row['currency'] ?? '');
        return mb_substr(trim("{$name} — {$value} {$currency}"), 0, 255);
    }
}
