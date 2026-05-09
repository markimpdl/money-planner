<?php
// =============================================================
// Money Planner v2 — BudgetController
// =============================================================

require_once ROOT_PATH . '/models/Budget.php';
require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/AuditService.php';

class BudgetController
{
    private Budget            $model;
    private ProjectionService $projService;
    private AuditService      $audit;

    public function __construct()
    {
        $this->model       = new Budget();
        $this->projService = new ProjectionService();
        $this->audit       = new AuditService();
    }

    public function index(): void
    {
        $userId     = auth_id();
        $budgets    = $this->model->allByUser($userId);
        $categories = Expense::categories();
        $rate       = $this->projService->getRate();

        // Gasto real do mês atual por categoria (em AED)
        $actualByCategory = $this->projService->expenseByCategoryForMonth($userId);

        // Monta sumário para a view: budget_aed, actual_aed, %
        $summary = [];
        foreach ($budgets as $b) {
            $budgetAed = $this->projService->toAed((float)$b['amount'], $b['currency']);
            $actualAed = $actualByCategory[$b['category']] ?? 0.0;
            $pct       = $budgetAed > 0 ? min(100, (int)round(($actualAed / $budgetAed) * 100)) : 0;

            $summary[] = [
                'id'         => $b['id'],
                'category'   => $b['category'],
                'amount'     => $b['amount'],
                'currency'   => $b['currency'],
                'budget_aed' => round($budgetAed, 2),
                'actual_aed' => round($actualAed, 2),
                'pct'        => $pct,
            ];
        }

        $activePage = 'budgets';
        $pageTitle  = __t('budget.title');
        require ROOT_PATH . '/views/budgets/index.php';
    }

    public function form(?int $id = null): void
    {
        $userId           = auth_id();
        $budget           = null;
        $errors           = [];
        $categories       = Expense::categories();
        $unusedCategories = $this->model->unusedCategories($userId);

        if ($id !== null) {
            $budget = $this->model->find($id, $userId);
            if (!$budget) {
                flash('danger', __t('flash.budget.not_found'));
                redirect('/budgets.php');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = $this->extractPost($budget);
            $errors = $this->validate($data, $userId, $id);

            if (empty($errors)) {
                if ($id !== null) {
                    $before = $budget;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'budget', AuditService::ACTION_UPDATE,
                        $id, $this->entityLabel($after ?? $data),
                        $before, $after,
                    );
                    flash('success', __t('flash.budget.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'budget', AuditService::ACTION_CREATE,
                        $newId, $this->entityLabel($after ?? $data),
                        null, $after,
                    );
                    flash('success', __t('flash.budget.created'), $auditId ?: null);
                }
                redirect('/budgets.php');
            }

            $budget = array_merge($budget ?? [], $data);
        }

        $activePage = 'budgets';
        $pageTitle  = $id ? __t('budget.edit') : __t('budget.new');
        require ROOT_PATH . '/views/budgets/form.php';
    }

    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/budgets.php');
        }
        csrf_verify();

        $userId = auth_id();
        if ($id > 0) {
            $budget = $this->model->find($id, $userId);
            $this->model->delete($id, $userId);
            $auditId = $budget
                ? $this->audit->record(
                    $userId, 'budget', AuditService::ACTION_DELETE,
                    $id, $this->entityLabel($budget),
                    $budget, null,
                )
                : 0;
            flash('success', __t('flash.budget.deleted'), $auditId ?: null);
        }
        redirect('/budgets.php');
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    private function extractPost(?array $existing): array
    {
        return [
            // category só pode vir do POST ao criar; ao editar, mantém o existente
            'category' => $existing['category'] ?? trim($_POST['category'] ?? ''),
            'amount'   => $_POST['amount'] ?? '',
            'currency' => $_POST['currency'] ?? 'AED',
        ];
    }

    private function validate(array $data, int $userId, ?int $id): array
    {
        $errors = [];

        if (!array_key_exists($data['category'], Expense::categories())) {
            $errors[] = __t('err.budget.category_invalid');
        }

        if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0) {
            $errors[] = __t('err.budget.amount_invalid');
        }

        if (!in_array($data['currency'], ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'], true)) {
            $errors[] = __t('err.budget.currency_invalid');
        }

        // Unicidade: apenas ao criar
        if ($id === null && empty($errors)) {
            if ($this->model->findByCategory($userId, $data['category'])) {
                $errors[] = __t('err.budget.category_exists');
            }
        }

        return $errors;
    }

    private function entityLabel(array $row): string
    {
        $category = (string)($row['category'] ?? '');
        $amount   = number_format((float)($row['amount'] ?? 0), 2, ',', '.');
        $currency = (string)($row['currency'] ?? '');
        return mb_substr(trim("{$category} — {$amount} {$currency}"), 0, 255);
    }
}
