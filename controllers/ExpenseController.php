<?php
// =============================================================
// Money Planner v2 — ExpenseController
// =============================================================

require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/EntryValidator.php';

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
            $data   = EntryValidator::normalizeExpense($_POST);
            $errors = EntryValidator::validateExpense($data, $userId);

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
                        EntryValidator::label('expense', $after ?? $data),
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
                        EntryValidator::label('expense', $after ?? $data),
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
                        EntryValidator::label('expense', $expense),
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
}
