<?php
// =============================================================
// OrtoFin — ExpenseController (Despesas)
// =============================================================

require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/EntryValidator.php';
require_once ROOT_PATH . '/services/ProjectionService.php';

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
        $nature   = $_GET['nat'] ?? 'all';
        if (!in_array($nature, ['all', 'fixed', 'variable'], true)) {
            $nature = 'all';
        }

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

        $rows = $showAuto
            ? $this->model->all($userId, $selectedYear, $selectedMonth)
            : $this->model->manual($userId, $selectedYear, $selectedMonth);

        $firstDate      = $this->model->firstStartDate($userId);
        $firstYear      = $firstDate ? (int)substr($firstDate, 0, 4) : (int)date('Y');
        $availableYears = range(min($firstYear, (int)date('Y')), (int)date('Y') + 2);
        rsort($availableYears);

        // Ocorrências do mês (mesma regra do painel/extrato) para valor em AED e frase do cabeçalho.
        $projection  = new ProjectionService();
        $headerYear  = $selectedYear  ?? (int)date('Y');
        $headerMonth = $selectedMonth ?? (int)date('n');
        $occHeader   = $projection->expenseOccurrencesForMonth($userId, $headerYear, $headerMonth);

        $monthFixedAed    = 0.0;
        $monthVariableAed = 0.0;
        foreach ($occHeader as $o) {
            if (($o['row']['expense_nature'] ?? 'variable') === 'fixed') {
                $monthFixedAed += $o['aed'];
            } else {
                $monthVariableAed += $o['aed'];
            }
        }
        $monthFixedAed    = round($monthFixedAed, 2);
        $monthVariableAed = round($monthVariableAed, 2);
        $monthExpenseAed  = round($monthFixedAed + $monthVariableAed, 2);

        // Linhas: dia efetivo no mês, valor em AED (ocorrências × cotação) e origem.
        $expenses = [];
        foreach ($rows as $exp) {
            $id  = (int)$exp['id'];
            $occ = $viewAll ? null : ($occHeader[$id] ?? null);
            if ($viewAll || $exp['entry_type'] === 'unique') {
                $day = $exp['start_date'];
            } else {
                $d   = min((int)date('j', strtotime($exp['start_date'])), (int)date('t', mktime(0, 0, 0, $selectedMonth, 1, $selectedYear)));
                $day = sprintf('%04d-%02d-%02d', $selectedYear, $selectedMonth, $d);
            }
            $exp['day']        = $day;
            $exp['occ']        = $occ['occ'] ?? 1;
            $exp['amount_aed'] = $occ['aed'] ?? round($projection->toAed((float)$exp['amount'], $exp['currency']), 2);
            $exp['origin']     = !empty($exp['auto_generated']) ? 'reserve'
                               : ((($exp['source'] ?? 'manual') === 'consultant') ? 'orto' : 'manual');
            $expenses[] = $exp;
        }
        if (!$viewAll) {
            usort($expenses, fn($a, $b) => [$a['day'], $a['description']] <=> [$b['day'], $b['description']]);
        }

        $tabCounts = ['all' => count($expenses), 'fixed' => 0, 'variable' => 0];
        foreach ($expenses as $exp) {
            $tabCounts[($exp['expense_nature'] ?? 'variable') === 'fixed' ? 'fixed' : 'variable']++;
        }
        if ($nature !== 'all') {
            $expenses = array_values(array_filter(
                $expenses,
                fn($x) => (($x['expense_nature'] ?? 'variable') === 'fixed' ? 'fixed' : 'variable') === $nature
            ));
        }
        $selectionAed = round(array_sum(array_column($expenses, 'amount_aed')), 2);

        $categories = Expense::categories();
        $people     = $this->personModel->active($userId);
        $activePage = 'expenses';
        $pageTitle  = __t('expense.title');
        $pageCss    = ['expenses'];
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
