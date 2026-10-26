<?php
// =============================================================
// Money Planner v2 — AssetController (Patrimônio)
// =============================================================

require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/EntryValidator.php';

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
        $userId       = auth_id();
        $showInactive = ($_GET['inactive'] ?? '') === '1';
        $all          = $this->model->all($userId);
        $types        = Asset::types();
        $rate         = $this->rateService->getOrFetch() ?: [];

        $totalAed      = 0.0;
        $aedById       = [];
        $inactiveCount = 0;
        foreach ($all as $a) {
            $aed = $this->rateService->toAed((float)$a['value'], $a['currency'], $rate);
            $aedById[(int)$a['id']] = $aed;
            if ($a['active']) {
                $totalAed += $aed;
            } else {
                $inactiveCount++;
            }
        }

        // Ativos primeiro; inativos (quando visíveis) no fim.
        $assets = array_values(array_filter($all, fn($a) => $showInactive || $a['active']));
        usort($assets, fn($x, $y) => [(int)!$x['active'], $x['name']] <=> [(int)!$y['active'], $y['name']]);
        $hasAny = !empty($all);

        $activePage = 'assets';
        $pageTitle  = __t('bens.title');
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
            $data   = EntryValidator::normalizeAsset($_POST);
            $errors = EntryValidator::validateAsset($data);

            if (empty($errors)) {
                if ($id !== null) {
                    $before = $asset;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'asset', AuditService::ACTION_UPDATE,
                        $id, EntryValidator::label('asset', $after ?? $data),
                        $before, $after,
                    );
                    flash('success', __t('flash.asset.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'asset', AuditService::ACTION_CREATE,
                        $newId, EntryValidator::label('asset', $after ?? $data),
                        null, $after,
                    );
                    flash('success', __t('flash.asset.created'), $auditId ?: null);
                }
                redirect('/assets.php');
            }

            $asset = array_merge($asset ?? [], $data);
        }

        $activePage = 'assets';
        $pageTitle  = $id ? __t('bens.edit') : __t('bens.new');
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
                $id, EntryValidator::label('asset', $asset),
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
                $id, EntryValidator::label('asset', $asset),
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
                $id, EntryValidator::label('asset', $asset),
                $asset, null,
            );
            flash('success', __t('flash.asset.deleted'), $auditId ?: null);
        } else {
            flash('danger', __t('flash.asset.not_found'));
        }
        redirect('/assets.php');
    }
}
