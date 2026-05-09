<?php
// =============================================================
// Money Planner v2 — IncomeController
// =============================================================

require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/services/AuditService.php';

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
            $data   = $this->extractPost();
            $errors = $this->validate($data, $userId);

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
                        $this->entityLabel($after ?? $data),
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
                        $this->entityLabel($after ?? $data),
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
                        $this->entityLabel($income),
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

    private function extractPost(): array
    {
        $entryType = $_POST['entry_type'] ?? 'unique';
        $type      = in_array($entryType, ['unique', 'recurring'], true) ? $entryType : 'unique';

        return [
            'person_id'   => (int)($_POST['person_id'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'entry_type'  => $type,
            'amount'      => $_POST['amount'] ?? '',
            'currency'    => $_POST['currency'] ?? 'AED',
            'start_date'  => $_POST['start_date'] ?? '',
            'end_date'    => $type === 'recurring' ? ($_POST['end_date'] ?? '') : '',
        ];
    }

    private function validate(array $data, int $userId): array
    {
        $errors = [];

        if ($data['person_id'] > 0) {
            if (!$this->personModel->find($data['person_id'], $userId)) {
                $errors[] = __t('err.income.person_invalid');
            }
        }

        if (empty($data['description'])) {
            $errors[] = __t('err.income.desc_required');
        } elseif (mb_strlen($data['description']) > 255) {
            $errors[] = __t('err.income.desc_max');
        }

        if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0) {
            $errors[] = __t('err.income.amount_invalid');
        }

        if (!in_array($data['currency'], ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'], true)) {
            $errors[] = __t('err.income.currency_invalid');
        }

        if (empty($data['start_date'])) {
            $errors[] = __t('err.income.start_required');
        }

        if ($data['entry_type'] === 'recurring') {
            if (empty($data['end_date'])) {
                $errors[] = __t('err.income.end_required');
            } elseif (!empty($data['start_date']) && $data['end_date'] < $data['start_date']) {
                $errors[] = __t('err.income.end_invalid');
            }
        }

        return $errors;
    }

    /**
     * Builds the human-readable label stored in audit_log.entity_label.
     * Survives the original row being deleted, so listings stay readable
     * even after the entity is gone.
     */
    private function entityLabel(array $row): string
    {
        $description = (string)($row['description'] ?? '');
        $amount      = number_format((float)($row['amount'] ?? 0), 2, ',', '.');
        $currency    = (string)($row['currency'] ?? '');
        return mb_substr(trim("{$description} — {$amount} {$currency}"), 0, 255);
    }
}
