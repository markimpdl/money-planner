<?php
// =============================================================
// Money Planner v2 — ExpenseController
// =============================================================

require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/services/AuditService.php';

class ExpenseController
{
    private Expense       $model;
    private Person        $personModel;
    private AuditService  $audit;

    public function __construct()
    {
        $this->model       = new Expense();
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

        $expenses = $showAuto
            ? $this->model->all($userId, $selectedYear, $selectedMonth)
            : $this->model->manual($userId, $selectedYear, $selectedMonth);

        $firstDate     = $this->model->firstStartDate($userId);
        $firstYear     = $firstDate ? (int)substr($firstDate, 0, 4) : (int)date('Y');
        $availableYears = range(min($firstYear, (int)date('Y')), (int)date('Y') + 2);
        rsort($availableYears);

        $categories = Expense::categories();
        $activePage = 'expenses';
        $pageTitle  = __t('expense.title');
        require ROOT_PATH . '/views/expenses/index.php';
    }

    public function form(?int $id = null): void
    {
        $userId     = auth_id();
        $expense    = null;
        $errors     = [];
        $categories = Expense::categories();
        $people     = $this->personModel->active($userId);

        if ($id !== null) {
            $expense = $this->model->find($id, $userId);
            if (!$expense) {
                flash('danger', __t('flash.expense.not_found'));
                redirect('/expenses.php');
            }
            if ($expense['auto_generated']) {
                flash('warning', __t('flash.expense.auto_generated'));
                redirect('/expenses.php');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = $this->extractPost();
            $errors = $this->validate($data, $userId);

            if (empty($errors)) {
                if ($id !== null) {
                    $before = $expense;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId,
                        'expense',
                        AuditService::ACTION_UPDATE,
                        $id,
                        $this->entityLabel($after ?? $data),
                        $before,
                        $after,
                    );
                    flash('success', __t('flash.expense.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId,
                        'expense',
                        AuditService::ACTION_CREATE,
                        $newId,
                        $this->entityLabel($after ?? $data),
                        null,
                        $after,
                    );
                    flash('success', __t('flash.expense.created'), $auditId ?: null);
                    ga_queue_event('add_expense_completed');
                }
                redirect('/expenses.php');
            }

            $expense = array_merge($expense ?? [], $data);
        }

        $activePage = 'expenses';
        $pageTitle  = $id ? __t('expense.edit') : __t('expense.new');
        require ROOT_PATH . '/views/expenses/form.php';
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/expenses.php');
        }
        csrf_verify();

        $userId = auth_id();
        if ($id > 0) {
            $expense = $this->model->find($id, $userId);
            if ($expense) {
                $this->model->delete($id, $userId);
                $auditId = empty($expense['auto_generated'])
                    ? $this->audit->record(
                        $userId,
                        'expense',
                        AuditService::ACTION_DELETE,
                        $id,
                        $this->entityLabel($expense),
                        $expense,
                        null,
                    )
                    : 0;
                flash('success', __t('flash.expense.deleted'), $auditId ?: null);
            } else {
                flash('danger', __t('flash.expense.cannot_delete'));
            }
        }
        redirect('/expenses.php');
    }

    private function extractPost(): array
    {
        $entryType = $_POST['entry_type'] ?? 'unique';
        $type      = in_array($entryType, ['unique', 'recurring'], true) ? $entryType : 'unique';

        $nature = $_POST['expense_nature'] ?? 'variable';
        $nature = in_array($nature, ['fixed', 'variable'], true) ? $nature : 'variable';

        $interval = null;
        $unit     = null;
        if ($type === 'recurring') {
            $interval = max(1, (int)($_POST['recurrence_interval'] ?? 1));
            $unit     = $_POST['recurrence_unit'] ?? 'month';
            $unit     = in_array($unit, ['week', 'month'], true) ? $unit : 'month';
        }

        return [
            'person_id'           => (int)($_POST['person_id'] ?? 0),
            'description'         => trim($_POST['description'] ?? ''),
            'category'            => $_POST['category'] ?? 'other',
            'entry_type'          => $type,
            'expense_nature'      => $nature,
            'recurrence_interval' => $interval,
            'recurrence_unit'     => $unit,
            'amount'              => $_POST['amount'] ?? '',
            'currency'            => $_POST['currency'] ?? 'AED',
            'start_date'          => $_POST['start_date'] ?? '',
            'end_date'            => $type === 'recurring' ? ($_POST['end_date'] ?? '') : '',
        ];
    }

    private function validate(array $data, int $userId): array
    {
        $errors = [];

        if ($data['person_id'] > 0) {
            if (!$this->personModel->find($data['person_id'], $userId)) {
                $errors[] = __t('err.expense.person_invalid');
            }
        }

        if (empty($data['description'])) {
            $errors[] = __t('err.expense.desc_required');
        } elseif (mb_strlen($data['description']) > 255) {
            $errors[] = __t('err.expense.desc_max');
        }

        if (!array_key_exists($data['category'], Expense::categories())) {
            $errors[] = __t('err.expense.cat_invalid');
        }

        if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0) {
            $errors[] = __t('err.expense.amount_invalid');
        }

        if (!in_array($data['currency'], ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'], true)) {
            $errors[] = __t('err.expense.currency_invalid');
        }

        if (empty($data['start_date'])) {
            $errors[] = __t('err.expense.start_required');
        }

        if ($data['entry_type'] === 'recurring') {
            if (empty($data['end_date'])) {
                $errors[] = __t('err.expense.end_required');
            } elseif (!empty($data['start_date']) && $data['end_date'] < $data['start_date']) {
                $errors[] = __t('err.expense.end_invalid');
            }
            if ($data['recurrence_interval'] < 1 || $data['recurrence_interval'] > 52) {
                $errors[] = __t('err.expense.interval_invalid');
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
