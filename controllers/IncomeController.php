<?php
// =============================================================
// Money Planner v2 — IncomeController
// =============================================================

require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/EntryValidator.php';
require_once ROOT_PATH . '/services/ProjectionService.php';

class IncomeController
{
    private Income        $model;
    private Person        $personModel;
    private AuditService  $audit;

    public function __construct()
    {
        $this->model       = new Income();
        $this->personModel = new Person();
        $this->audit       = new AuditService();
    }

    public function index(): void
    {
        $userId   = auth_id();
        $showAuto = isset($_GET['show_auto']) && $_GET['show_auto'] === '1';
        $viewAll  = ($_GET['view'] ?? '') === 'all';

        if ($viewAll) {
            $selectedYear  = null;
            $selectedMonth = null;
        } else {
            $selectedYear  = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
            $selectedMonth = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
            if ($selectedMonth < 1 || $selectedMonth > 12) {
                $selectedMonth = (int)date('n');
                $selectedYear  = (int)date('Y');
            }
        }

        $incomes = $showAuto
            ? $this->model->all($userId, $selectedYear, $selectedMonth)
            : $this->model->manual($userId, $selectedYear, $selectedMonth);

        $firstDate     = $this->model->firstStartDate($userId);
        $firstYear     = $firstDate ? (int)substr($firstDate, 0, 4) : (int)date('Y');
        $availableYears = range(min($firstYear, (int)date('Y')), (int)date('Y') + 2);
        rsort($availableYears);

        // Frase do cabeçalho: total do mês selecionado (ou do mês atual em "ver tudo").
        $projection      = new ProjectionService();
        $rate            = $projection->getRate();
        $headerYear      = $selectedYear  ?? (int)date('Y');
        $headerMonth     = $selectedMonth ?? (int)date('n');
        $monthIncomeAed  = $projection->monthTotals($userId, $headerYear, $headerMonth)['income'];
        $toAed           = fn(float $amount, string $currency): float => $projection->toAed($amount, $currency);
        $people          = $this->personModel->active($userId);

        $activePage = 'incomes';
        $pageTitle  = __t('income.title');
        require ROOT_PATH . '/views/incomes/index.php';
    }

    public function form(?int $id = null): void
    {
        $userId = auth_id();
        $income = null;
        $errors = [];
        $people = $this->personModel->active($userId);

        if ($id !== null) {
            $income = $this->model->find($id, $userId);
            if (!$income) {
                flash('danger', __t('flash.income.not_found'));
                redirect('/incomes.php');
            }
            if ($income['auto_generated']) {
                flash('warning', __t('flash.income.auto_generated'));
                redirect('/incomes.php');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = EntryValidator::normalizeIncome($_POST);
            $errors = EntryValidator::validateIncome($data, $userId);

            if (empty($errors)) {
                if ($id !== null) {
                    $before = $income;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId,
                        'income',
                        AuditService::ACTION_UPDATE,
                        $id,
                        EntryValidator::label('income', $after ?? $data),
                        $before,
                        $after,
                    );
                    flash('success', __t('flash.income.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId,
                        'income',
                        AuditService::ACTION_CREATE,
                        $newId,
                        EntryValidator::label('income', $after ?? $data),
                        null,
                        $after,
                    );
                    flash('success', __t('flash.income.created'), $auditId ?: null);
                    ga_queue_event('add_income_completed');
                }
                redirect('/incomes.php');
            }

            $income = array_merge($income ?? [], $data);
        }

        $activePage = 'incomes';
        $pageTitle  = $id ? __t('income.edit') : __t('income.new');
        require ROOT_PATH . '/views/incomes/form.php';
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/incomes.php');
        }
        csrf_verify();

        $userId = auth_id();
        if ($id > 0) {
            $income = $this->model->find($id, $userId);
            if ($income) {
                $this->model->delete($id, $userId);
                $auditId = empty($income['auto_generated'])
                    ? $this->audit->record(
                        $userId,
                        'income',
                        AuditService::ACTION_DELETE,
                        $id,
                        EntryValidator::label('income', $income),
                        $income,
                        null,
                    )
                    : 0;
                flash('success', __t('flash.income.deleted'), $auditId ?: null);
            } else {
                flash('danger', __t('flash.income.cannot_delete'));
            }
        }
        redirect('/incomes.php');
    }
}
