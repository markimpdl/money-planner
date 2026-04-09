<?php
// =============================================================
// Money Planner v2 — ReserveController
// Etapa 3: movimentações integradas (deposit, withdraw, pay)
// =============================================================

require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/ReserveMovement.php';
require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';

class ReserveController
{
    private Reserve             $model;
    private ReserveMovement     $movModel;
    private Income              $incomeModel;
    private Expense             $expenseModel;
    private ExchangeRateService $rateService;

    public function __construct()
    {
        $this->model        = new Reserve();
        $this->movModel     = new ReserveMovement();
        $this->incomeModel  = new Income();
        $this->expenseModel = new Expense();
        $this->rateService  = new ExchangeRateService();
    }

    // ----------------------------------------------------------
    // Listagem
    // ----------------------------------------------------------

    public function index(): void
    {
        $userId   = auth_id();
        $reserves = $this->model->all($userId);
        $types    = Reserve::types();
        $rate     = $this->rateService->getOrFetch();

        $totalAed = 0.0;
        foreach ($reserves as $r) {
            if ($r['active']) {
                $totalAed += $this->rateService->toAed((float)$r['balance'], $r['currency'], $rate);
            }
        }

        $rateService = $this->rateService;
        $activePage  = 'reserves';
        $pageTitle   = __t('reserve.title');
        require ROOT_PATH . '/views/reserves/index.php';
    }

    // ----------------------------------------------------------
    // Formulário criar / editar
    // ----------------------------------------------------------

    public function form(?int $id = null): void
    {
        $userId  = auth_id();
        $reserve = null;
        $errors  = [];
        $types   = Reserve::types();
        $isEdit  = $id !== null;

        if ($isEdit) {
            $reserve = $this->model->find($id, $userId);
            if (!$reserve) {
                flash('danger', __t('flash.reserve.not_found'));
                redirect('/reserves.php');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = $this->extractFormPost($isEdit);
            $errors = $this->validateForm($data, $isEdit);

            if (empty($errors)) {
                if ($isEdit) {
                    $this->model->update($id, $userId, $data);
                    flash('success', __t('flash.reserve.updated'));
                } else {
                    $this->model->create($userId, $data);
                    flash('success', __t('flash.reserve.created'));
                }
                redirect('/reserves.php');
            }

            $reserve = array_merge($reserve ?? [], $data);
        }

        $activePage = 'reserves';
        $pageTitle  = $isEdit ? __t('reserve.edit') : __t('reserve.new');
        require ROOT_PATH . '/views/reserves/form.php';
    }

    // ----------------------------------------------------------
    // Página de movimentações da reserva
    // ----------------------------------------------------------

    public function movements(int $id): void
    {
        $userId  = auth_id();
        $reserve = $this->model->find($id, $userId);
        if (!$reserve) {
            flash('danger', __t('flash.reserve.not_found'));
            redirect('/reserves.php');
        }

        $movements    = $this->movModel->allByReserve($id, $userId);
        $movTypes     = ReserveMovement::types();
        $activePage   = 'reserves';
        $pageTitle    = __t('movement.title', ['name' => $reserve['name']]);
        require ROOT_PATH . '/views/reserves/movements.php';
    }

    // ----------------------------------------------------------
    // Depósito (extra: sem despesa / from_balance: cria despesa auto_generated)
    // ----------------------------------------------------------

    public function deposit(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $this->model->find($id, $userId);
        if (!$reserve || !$reserve['active']) {
            flash('danger', __t('flash.reserve.inactive'));
            redirect('/reserves.php');
        }

        $amount        = (float)($_POST['amount'] ?? 0);
        $movementDate  = trim($_POST['movement_date'] ?? date('Y-m-d'));
        $notes         = trim($_POST['notes'] ?? '');
        $depositSource = trim($_POST['deposit_source'] ?? 'extra');

        if ($amount <= 0) {
            flash('danger', __t('flash.movement.amount_zero'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            $expenseId = null;
            if ($depositSource === 'from_balance') {
                $expenseId = $this->expenseModel->create($userId, [
                    'person_id'           => null,
                    'description'         => __t('movement.deposit.transfer_desc', ['name' => $reserve['name']]),
                    'amount'              => $amount,
                    'currency'            => $reserve['currency'],
                    'category'            => 'other',
                    'entry_type'          => 'unique',
                    'expense_nature'      => 'variable',
                    'recurrence_interval' => null,
                    'recurrence_unit'     => null,
                    'start_date'          => $movementDate,
                    'end_date'            => null,
                ]);
                db()->prepare('UPDATE expenses SET auto_generated = 1 WHERE id = ?')->execute([$expenseId]);
            }

            $movId = $this->movModel->create(
                $id, $userId, 'deposit', $amount, 0,
                $movementDate, $notes ?: null, null, $expenseId
            );

            if ($expenseId) {
                $this->expenseModel->updateReserveMovementId($expenseId, $movId);
            }

            $newBalance = (float)$reserve['balance'] + $amount;
            $this->model->updateBalance($id, $userId, $newBalance);

            $pdo->commit();
            flash('success', __t('flash.movement.deposit_ok'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.movement.error'));
        }

        redirect('/reserves.php?action=movements&id=' . $id);
    }

    // ----------------------------------------------------------
    // Retirada para saldo (cria receita auto_generated)
    // ----------------------------------------------------------

    public function withdrawToBalance(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $this->model->find($id, $userId);
        if (!$reserve || !$reserve['active']) {
            flash('danger', __t('flash.reserve.inactive'));
            redirect('/reserves.php');
        }

        $amount       = (float)($_POST['amount'] ?? 0);
        $movementDate = trim($_POST['movement_date'] ?? date('Y-m-d'));
        $notes        = trim($_POST['notes'] ?? '');

        if ($amount <= 0) {
            flash('danger', __t('flash.movement.amount_zero'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        if ($amount > (float)$reserve['balance']) {
            flash('danger', __t('flash.movement.insufficient'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            // 1. Cria receita auto_generated
            $incomeId = $this->incomeModel->create($userId, [
                'person_id'   => null,
                'description' => 'Retirada da reserva: ' . $reserve['name'],
                'amount'      => $amount,
                'currency'    => $reserve['currency'],
                'entry_type'  => 'unique',
                'start_date'  => $movementDate,
                'end_date'    => null,
            ]);
            // Marca como auto_generated
            db()->prepare('UPDATE incomes SET auto_generated = 1 WHERE id = ?')->execute([$incomeId]);

            // 2. Cria movimento
            $movId = $this->movModel->create(
                $id, $userId, 'withdraw_to_balance', $amount, 0,
                $movementDate, $notes ?: null, $incomeId, null
            );

            // 3. Vincula income ao movimento
            $this->incomeModel->updateReserveMovementId($incomeId, $movId);

            // 4. Atualiza saldo da reserva
            $newBalance = (float)$reserve['balance'] - $amount;
            $this->model->updateBalance($id, $userId, $newBalance);

            $pdo->commit();
            flash('success', __t('flash.movement.withdraw_ok'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.movement.error'));
        }

        redirect('/reserves.php?action=movements&id=' . $id);
    }

    // ----------------------------------------------------------
    // Pagamento com reserva (cria apenas despesa auto_generated, sem receita)
    // ----------------------------------------------------------

    public function payWithReserve(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $this->model->find($id, $userId);
        if (!$reserve || !$reserve['active']) {
            flash('danger', __t('flash.reserve.inactive'));
            redirect('/reserves.php');
        }

        $amount       = (float)($_POST['amount'] ?? 0);
        $description  = trim($_POST['description'] ?? '');
        $movementDate = trim($_POST['movement_date'] ?? date('Y-m-d'));
        $notes        = trim($_POST['notes'] ?? '');

        if ($amount <= 0) {
            flash('danger', __t('flash.movement.amount_zero'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        if ($amount > (float)$reserve['balance']) {
            flash('danger', __t('flash.movement.insufficient'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        if (empty($description)) {
            flash('danger', __t('flash.movement.desc_req'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            // 1. Cria despesa auto_generated
            $expenseId = $this->expenseModel->create($userId, [
                'person_id'           => null,
                'description'         => $description,
                'amount'              => $amount,
                'currency'            => $reserve['currency'],
                'category'            => 'other',
                'entry_type'          => 'unique',
                'expense_nature'      => 'variable',
                'recurrence_interval' => null,
                'recurrence_unit'     => null,
                'start_date'          => $movementDate,
                'end_date'            => null,
            ]);
            db()->prepare('UPDATE expenses SET auto_generated = 1 WHERE id = ?')->execute([$expenseId]);

            // 2. Cria movimento
            $movId = $this->movModel->create(
                $id, $userId, 'pay_with_reserve', $amount, 0,
                $movementDate, $notes ?: null, null, $expenseId
            );

            // 3. Vincula despesa ao movimento
            $this->expenseModel->updateReserveMovementId($expenseId, $movId);

            // 4. Atualiza saldo da reserva
            $newBalance = (float)$reserve['balance'] - $amount;
            $this->model->updateBalance($id, $userId, $newBalance);

            $pdo->commit();
            flash('success', __t('flash.movement.pay_ok'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.movement.error'));
        }

        redirect('/reserves.php?action=movements&id=' . $id);
    }

    // ----------------------------------------------------------
    // Inativar / Reativar
    // ----------------------------------------------------------

    public function deactivate(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId = auth_id();
        if ($id > 0 && $this->model->find($id, $userId)) {
            $this->model->deactivate($id, $userId);
            flash('success', __t('flash.reserve.deactivated'));
        }
        redirect('/reserves.php');
    }

    public function reactivate(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId = auth_id();
        if ($id > 0 && $this->model->find($id, $userId)) {
            $this->model->reactivate($id, $userId);
            flash('success', __t('flash.reserve.reactivated'));
        }
        redirect('/reserves.php');
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    private function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/reserves.php');
        }
    }

    private function extractFormPost(bool $isEdit): array
    {
        $data = [
            'name'         => trim($_POST['name']         ?? ''),
            'reserve_type' => $_POST['reserve_type']      ?? 'other',
            'currency'     => $_POST['currency']          ?? 'AED',
            'from_balance' => isset($_POST['from_balance']) && $_POST['from_balance'] === '1',
        ];

        // balance só é aceito na criação
        if (!$isEdit) {
            $data['balance'] = $_POST['balance'] ?? '';
        }

        return $data;
    }

    private function validateForm(array $data, bool $isEdit): array
    {
        $errors = [];

        if (empty($data['name'])) {
            $errors[] = __t('err.reserve.name_required');
        } elseif (mb_strlen($data['name']) > 100) {
            $errors[] = __t('err.reserve.name_max');
        }

        if (!array_key_exists($data['reserve_type'], Reserve::types())) {
            $errors[] = __t('err.reserve.type_invalid');
        }

        if (!in_array($data['currency'], ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'], true)) {
            $errors[] = __t('err.reserve.currency_invalid');
        }

        if (!$isEdit) {
            if (!is_numeric($data['balance']) || (float)$data['balance'] < 0) {
                $errors[] = __t('err.reserve.balance_invalid');
            }
        }

        return $errors;
    }
}
